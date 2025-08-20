<?php
/**
 * Products Controller
 * 
 * Handles HTTP requests for products using MVC pattern
 */

class ProductsController extends BaseController {
    private $productModel;
    
    public function __construct() {
        parent::__construct();
        $this->productModel = new Product();
    }
    
    /**
     * GET /api/products
     * Get all products with pagination, filtering, and sorting
     */
    public function index() {
        $this->validateHttpMethod(['GET']);
        $this->logAction('index');
        
        try {
            // Get pagination parameters
            list($page, $page_size) = $this->getPaginationParams();
            $offset = $this->getOffset($page, $page_size);
            
            // Get filter parameters
            $filters = [
                'search' => isset($_GET['search']) ? trim($_GET['search']) : '',
                'product_type' => isset($_GET['product_type']) ? $_GET['product_type'] : '',
                'category_id' => isset($_GET['category_id']) ? (int)$_GET['category_id'] : null
            ];
            
            // Get sorting parameters
            $sort_column = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'created_at';
            $sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'desc';
            
            // Validate sort column
            $allowed_sort_columns = ['id', 'name', 'product_type', 'created_at', 'updated_at'];
            if (!in_array($sort_column, $allowed_sort_columns)) {
                $sort_column = 'created_at';
            }
            
            // Validate sort order
            $sort_order = strtolower($sort_order) === 'asc' ? 'ASC' : 'DESC';
            
            $order_by = "p.{$sort_column} {$sort_order}";
            
            // Get products with filters
            $products = $this->productModel->getAllWithFilters($filters, $page_size, $offset, $order_by);
            $total_count = $this->productModel->countWithFilters($filters);
            
            // Generate pagination metadata
            $pagination = generate_pagination($total_count, $page, $page_size);
            
            $this->sendSuccessResponse([
                'products' => $products,
                'pagination' => $pagination,
                'filters' => $filters,
                'sorting' => [
                    'column' => $sort_column,
                    'order' => strtolower($sort_order)
                ]
            ], 'Products retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::index - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve products', 500);
        }
    }
    
    /**
     * GET /api/products/{id}
     * Get a specific product by ID
     */
    public function show($id) {
        $this->validateHttpMethod(['GET']);
        $this->logAction('show', "ID: {$id}");
        
        try {
            $product = $this->productModel->getByIdWithCategory($id);
            
            if (!$product) {
                $this->sendErrorResponse('Product not found', 404, 'PRODUCT_NOT_FOUND');
            }
            
            $this->sendSuccessResponse($product, 'Product retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::show - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve product', 500);
        }
    }
    
    /**
     * POST /api/products
     * Create a new product
     */
    public function create() {
        $this->validateHttpMethod(['POST']);
        $this->logAction('create');
        
        try {
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Validate required fields
            $this->validateRequiredFields($data, ['name', 'description', 'product_type']);
            
            // Validate product data
            $errors = $this->productModel->validate($data);
            if (!empty($errors)) {
                $this->sendErrorResponse(implode(', ', $errors), 400, 'VALIDATION_ERROR');
            }
            
            // Create the product
            $productId = $this->productModel->create($data);
            
            if ($productId) {
                // Get the created product with category info
                $product = $this->productModel->getByIdWithCategory($productId);
                
                $this->sendSuccessResponse([
                    'id' => $productId,
                    'product' => $product
                ], 'Product created successfully', 201);
            } else {
                $this->sendErrorResponse('Failed to create product', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::create - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to create product', 500);
        }
    }
    
    /**
     * PUT /api/products/{id}
     * Update an existing product
     */
    public function update($id) {
        $this->validateHttpMethod(['PUT']);
        $this->logAction('update', "ID: {$id}");
        
        try {
            // Check if product exists
            $existingProduct = $this->productModel->findById($id);
            if (!$existingProduct) {
                $this->sendErrorResponse('Product not found', 404, 'PRODUCT_NOT_FOUND');
            }
            
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Validate product data
            $errors = $this->productModel->validate($data, true);
            if (!empty($errors)) {
                $this->sendErrorResponse(implode(', ', $errors), 400, 'VALIDATION_ERROR');
            }
            
            // Update the product
            $success = $this->productModel->update($id, $data);
            
            if ($success) {
                // Get the updated product with category info
                $product = $this->productModel->getByIdWithCategory($id);
                
                $this->sendSuccessResponse($product, 'Product updated successfully');
            } else {
                $this->sendErrorResponse('Failed to update product', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::update - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to update product', 500);
        }
    }
    
    /**
     * DELETE /api/products/{id}
     * Delete a product
     */
    public function delete($id) {
        $this->validateHttpMethod(['DELETE']);
        $this->logAction('delete', "ID: {$id}");
        
        try {
            // Check if product exists
            $existingProduct = $this->productModel->findById($id);
            if (!$existingProduct) {
                $this->sendErrorResponse('Product not found', 404, 'PRODUCT_NOT_FOUND');
            }
            
            // Delete the product
            $success = $this->productModel->delete($id);
            
            if ($success) {
                $this->sendSuccessResponse(null, 'Product deleted successfully');
            } else {
                $this->sendErrorResponse('Failed to delete product', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::delete - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to delete product', 500);
        }
    }
    
    /**
     * GET /api/products/stats
     * Get product statistics
     */
    public function stats() {
        $this->validateHttpMethod(['GET']);
        $this->logAction('stats');
        
        try {
            $statistics = $this->productModel->getStatistics();
            
            $this->sendSuccessResponse($statistics, 'Product statistics retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::stats - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve product statistics', 500);
        }
    }
    
    /**
     * GET /api/products/search
     * Search products
     */
    public function search() {
        $this->validateHttpMethod(['GET']);
        $this->logAction('search');
        
        try {
            $searchTerm = isset($_GET['q']) ? trim($_GET['q']) : '';
            
            if (empty($searchTerm)) {
                $this->sendErrorResponse('Search term is required', 400, 'SEARCH_TERM_REQUIRED');
            }
            
            // Get pagination parameters
            list($page, $page_size) = $this->getPaginationParams();
            $offset = $this->getOffset($page, $page_size);
            
            // Search products
            $products = $this->productModel->search($searchTerm, $page_size, $offset);
            
            // Get total count for pagination (simplified)
            $total_count = count($products);
            $pagination = generate_pagination($total_count, $page, $page_size);
            
            $this->sendSuccessResponse([
                'products' => $products,
                'pagination' => $pagination,
                'search_term' => $searchTerm
            ], 'Search completed successfully');
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::search - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Search failed', 500);
        }
    }
    
    /**
     * GET /api/products/recent
     * Get recent product activity
     */
    public function recent() {
        $this->validateHttpMethod(['GET']);
        $this->logAction('recent');
        
        try {
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;
            
            $recentActivity = $this->productModel->getRecentActivity($limit);
            
            $this->sendSuccessResponse($recentActivity, 'Recent activity retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in ProductsController::recent - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve recent activity', 500);
        }
    }
}
?>