<?php
/**
 * Product Business Object
 * 
 * Contains all business logic related to products
 */

require_once __DIR__ . '/BaseBusinessObject.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/ProductCategory.php';

class ProductBusinessObject extends BaseBusinessObject {
    private $productModel;
    private $categoryModel;
    
    public function __construct() {
        parent::__construct();
        $this->productModel = new Product();
        $this->categoryModel = new ProductCategory();
    }
    
    /**
     * Get all products with filtering, pagination and sorting
     */
    public function getAllProducts($filters = [], $page = 1, $pageSize = 25, $sortColumn = 'created_at', $sortOrder = 'desc') {
        $this->logOperation('getAllProducts', json_encode($filters));
        
        try {
            // Validate and sanitize sort parameters
            $sortColumn = $this->validateSortColumn($sortColumn);
            $sortOrder = $this->validateSortOrder($sortOrder);
            
            // Calculate offset
            $offset = ($page - 1) * $pageSize;
            $orderBy = "p.{$sortColumn} {$sortOrder}";
            
            // Get products and total count
            $products = $this->productModel->getAllWithFilters($filters, $pageSize, $offset, $orderBy);
            $totalCount = $this->productModel->countWithFilters($filters);
            
            // Generate pagination metadata
            $pagination = generate_pagination($totalCount, $page, $pageSize);
            
            return [
                'products' => $products,
                'pagination' => $pagination,
                'filters' => $filters,
                'sorting' => [
                    'column' => $sortColumn,
                    'order' => strtolower($sortOrder)
                ]
            ];
            
        } catch (Exception $e) {
            throw new BusinessException('Failed to retrieve products: ' . $e->getMessage());
        }
    }
    
    /**
     * Get a single product by ID
     */
    public function getProductById($id) {
        $this->logOperation('getProductById', "ID: {$id}");
        
        if (!is_numeric($id) || $id <= 0) {
            throw new ValidationException('Invalid product ID');
        }
        
        $product = $this->productModel->getByIdWithCategory($id);
        
        if (!$product) {
            throw new EntityNotFoundException('Product not found');
        }
        
        return $product;
    }
    
    /**
     * Create a new product
     */
    public function createProduct($data) {
        $this->logOperation('createProduct');
        
        return $this->executeWithTransaction(function() use ($data) {
            // Sanitize input
            $data = $this->sanitizeInput($data);
            
            // Validate required fields
            $this->validateRequiredFields($data, ['name', 'description', 'product_type']);
            
            // Validate business rules
            $this->validateProductData($data);
            
            // Check for duplicate names
            $this->checkDuplicateProductName($data['name']);
            
            // Validate category if provided
            if (isset($data['category_id']) && !empty($data['category_id'])) {
                $this->validateCategory($data['category_id']);
            }
            
            // Create the product
            $productId = $this->productModel->create($data);
            
            if (!$productId) {
                throw new BusinessException('Failed to create product');
            }
            
            // Update category statistics if category is assigned
            if (isset($data['category_id']) && !empty($data['category_id'])) {
                $this->updateCategoryProductCount($data['category_id']);
            }
            
            // Get the created product with category info
            $product = $this->productModel->getByIdWithCategory($productId);
            
            $this->logOperation('createProduct', "Created product ID: {$productId}");
            
            return [
                'id' => $productId,
                'product' => $product
            ];
        });
    }
    
    /**
     * Update an existing product
     */
    public function updateProduct($id, $data) {
        $this->logOperation('updateProduct', "ID: {$id}");
        
        if (!is_numeric($id) || $id <= 0) {
            throw new ValidationException('Invalid product ID');
        }
        
        return $this->executeWithTransaction(function() use ($id, $data) {
            // Check if product exists
            $existingProduct = $this->productModel->findById($id);
            if (!$existingProduct) {
                throw new EntityNotFoundException('Product not found');
            }
            
            // Sanitize input
            $data = $this->sanitizeInput($data);
            
            // Validate business rules for update
            $this->validateProductData($data, true);
            
            // Check for duplicate names (excluding current product)
            if (isset($data['name']) && $data['name'] !== $existingProduct['name']) {
                $this->checkDuplicateProductName($data['name'], $id);
            }
            
            // Validate category if being changed
            if (isset($data['category_id']) && $data['category_id'] !== $existingProduct['category_id']) {
                if (!empty($data['category_id'])) {
                    $this->validateCategory($data['category_id']);
                }
                
                // Update category statistics
                if (!empty($existingProduct['category_id'])) {
                    $this->updateCategoryProductCount($existingProduct['category_id']);
                }
                if (!empty($data['category_id'])) {
                    $this->updateCategoryProductCount($data['category_id']);
                }
            }
            
            // Update the product
            $success = $this->productModel->update($id, $data);
            
            if (!$success) {
                throw new BusinessException('Failed to update product');
            }
            
            // Get the updated product with category info
            $product = $this->productModel->getByIdWithCategory($id);
            
            $this->logOperation('updateProduct', "Updated product ID: {$id}");
            
            return $product;
        });
    }
    
    /**
     * Delete a product
     */
    public function deleteProduct($id) {
        $this->logOperation('deleteProduct', "ID: {$id}");
        
        if (!is_numeric($id) || $id <= 0) {
            throw new ValidationException('Invalid product ID');
        }
        
        return $this->executeWithTransaction(function() use ($id) {
            // Check if product exists
            $existingProduct = $this->productModel->findById($id);
            if (!$existingProduct) {
                throw new EntityNotFoundException('Product not found');
            }
            
            // Check business rules for deletion
            $this->validateProductDeletion($id);
            
            // Delete the product
            $success = $this->productModel->delete($id);
            
            if (!$success) {
                throw new BusinessException('Failed to delete product');
            }
            
            // Update category statistics if product had a category
            if (!empty($existingProduct['category_id'])) {
                $this->updateCategoryProductCount($existingProduct['category_id']);
            }
            
            $this->logOperation('deleteProduct', "Deleted product ID: {$id}");
            
            return true;
        });
    }
    
    /**
     * Get product statistics
     */
    public function getProductStatistics() {
        $this->logOperation('getProductStatistics');
        
        try {
            return $this->productModel->getStatistics();
        } catch (Exception $e) {
            throw new BusinessException('Failed to retrieve product statistics: ' . $e->getMessage());
        }
    }
    
    /**
     * Search products
     */
    public function searchProducts($searchTerm, $page = 1, $pageSize = 25) {
        $this->logOperation('searchProducts', "Term: {$searchTerm}");
        
        if (empty(trim($searchTerm))) {
            throw new ValidationException('Search term is required');
        }
        
        if (strlen($searchTerm) < 2) {
            throw new ValidationException('Search term must be at least 2 characters long');
        }
        
        try {
            $offset = ($page - 1) * $pageSize;
            $products = $this->productModel->search($searchTerm, $pageSize, $offset);
            
            // For simplicity, using count of returned results
            // In production, you might want a separate count query
            $totalCount = count($products);
            $pagination = generate_pagination($totalCount, $page, $pageSize);
            
            return [
                'products' => $products,
                'pagination' => $pagination,
                'search_term' => $searchTerm
            ];
            
        } catch (Exception $e) {
            throw new BusinessException('Search failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Get recent product activity
     */
    public function getRecentActivity($limit = 10) {
        $this->logOperation('getRecentActivity', "Limit: {$limit}");
        
        if ($limit <= 0 || $limit > 50) {
            $limit = 10;
        }
        
        try {
            return $this->productModel->getRecentActivity($limit);
        } catch (Exception $e) {
            throw new BusinessException('Failed to retrieve recent activity: ' . $e->getMessage());
        }
    }
    
    // Private helper methods for business logic
    
    /**
     * Validate product data according to business rules
     */
    private function validateProductData($data, $isUpdate = false) {
        $errors = $this->productModel->validate($data, $isUpdate);
        
        if (!empty($errors)) {
            throw new ValidationException(implode(', ', $errors));
        }
        
        // Additional business rules
        if (isset($data['name'])) {
            if (strlen(trim($data['name'])) < 3) {
                throw new BusinessRuleException('Product name must be at least 3 characters long');
            }
        }
        
        if (isset($data['description'])) {
            if (strlen(trim($data['description'])) < 10) {
                throw new BusinessRuleException('Product description must be at least 10 characters long');
            }
        }
    }
    
    /**
     * Check for duplicate product names
     */
    private function checkDuplicateProductName($name, $excludeId = null) {
        $conditions = ['name' => $name];
        $existingProduct = $this->productModel->findOne($conditions);
        
        if ($existingProduct && (!$excludeId || $existingProduct['id'] != $excludeId)) {
            throw new BusinessRuleException('A product with this name already exists');
        }
    }
    
    /**
     * Validate category exists
     */
    private function validateCategory($categoryId) {
        $category = $this->categoryModel->findById($categoryId);
        if (!$category) {
            throw new ValidationException('Invalid product category selected');
        }
    }
    
    /**
     * Validate if product can be deleted
     */
    private function validateProductDeletion($productId) {
        // Add business rules for deletion
        // For example: check if product is referenced in orders, etc.
        
        // Placeholder for future business rules
        return true;
    }
    
    /**
     * Update category product count (placeholder)
     */
    private function updateCategoryProductCount($categoryId) {
        // This would update category statistics
        // Implementation depends on your business requirements
        $this->logOperation('updateCategoryProductCount', "Category ID: {$categoryId}");
    }
    
    /**
     * Validate sort column
     */
    private function validateSortColumn($column) {
        $allowedColumns = ['id', 'name', 'product_type', 'created_at', 'updated_at'];
        return in_array($column, $allowedColumns) ? $column : 'created_at';
    }
    
    /**
     * Validate sort order
     */
    private function validateSortOrder($order) {
        return strtolower($order) === 'asc' ? 'ASC' : 'DESC';
    }
}
?>