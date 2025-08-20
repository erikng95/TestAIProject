<?php
/**
 * Product Model
 * 
 * Handles database operations for products
 */

class Product extends BaseModel {
    protected $table = 'products';
    protected $fillable = ['name', 'description', 'product_type', 'category_id'];
    
    /**
     * Get all products with optional filtering and sorting
     */
    public function getAllWithFilters($filters = [], $limit = null, $offset = null, $orderBy = null) {
        $sql = "SELECT p.*, pc.name as category_name 
                FROM {$this->table} p 
                LEFT JOIN product_categories pc ON p.category_id = pc.id";
        
        $params = [];
        $whereConditions = [];
        
        // Apply filters
        if (!empty($filters['search'])) {
            $whereConditions[] = "(p.name LIKE :search OR p.description LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
        
        if (!empty($filters['product_type'])) {
            $whereConditions[] = "p.product_type = :product_type";
            $params['product_type'] = $filters['product_type'];
        }
        
        if (!empty($filters['category_id'])) {
            $whereConditions[] = "p.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }
        
        // Add WHERE clause if there are conditions
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        // Add ORDER BY
        if ($orderBy) {
            $sql .= " ORDER BY " . $orderBy;
        } else {
            $sql .= " ORDER BY p.created_at DESC";
        }
        
        // Add LIMIT and OFFSET
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Count products with filters
     */
    public function countWithFilters($filters = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} p";
        
        $params = [];
        $whereConditions = [];
        
        // Apply same filters as getAllWithFilters
        if (!empty($filters['search'])) {
            $whereConditions[] = "(p.name LIKE :search OR p.description LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
        
        if (!empty($filters['product_type'])) {
            $whereConditions[] = "p.product_type = :product_type";
            $params['product_type'] = $filters['product_type'];
        }
        
        if (!empty($filters['category_id'])) {
            $whereConditions[] = "p.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }
        
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['count'];
    }
    
    /**
     * Get product by ID with category information
     */
    public function getByIdWithCategory($id) {
        $sql = "SELECT p.*, pc.name as category_name 
                FROM {$this->table} p 
                LEFT JOIN product_categories pc ON p.category_id = pc.id 
                WHERE p.id = :id 
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get products by type
     */
    public function getByType($productType, $limit = null, $offset = null) {
        $sql = "SELECT p.*, pc.name as category_name 
                FROM {$this->table} p 
                LEFT JOIN product_categories pc ON p.category_id = pc.id 
                WHERE p.product_type = :product_type 
                ORDER BY p.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_type', $productType);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get product statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total products
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_products'] = (int)$result['total'];
        
        // Products by type
        $sql = "SELECT product_type, COUNT(*) as count FROM {$this->table} GROUP BY product_type";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $typeStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stats['fixed_weight_products'] = 0;
        $stats['weighted_products'] = 0;
        
        foreach ($typeStats as $typeStat) {
            if ($typeStat['product_type'] === 'fixed_weight') {
                $stats['fixed_weight_products'] = (int)$typeStat['count'];
            } elseif ($typeStat['product_type'] === 'weighted') {
                $stats['weighted_products'] = (int)$typeStat['count'];
            }
        }
        
        // Recent products (last 7 days)
        $sql = "SELECT COUNT(*) as recent FROM {$this->table} WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['recent_products'] = (int)$result['recent'];
        
        return $stats;
    }
    
    /**
     * Search products by name or description
     */
    public function search($searchTerm, $limit = null, $offset = null) {
        $sql = "SELECT p.*, pc.name as category_name 
                FROM {$this->table} p 
                LEFT JOIN product_categories pc ON p.category_id = pc.id 
                WHERE p.name LIKE :search OR p.description LIKE :search 
                ORDER BY p.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        $searchParam = '%' . $searchTerm . '%';
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':search', $searchParam);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Validate product data
     */
    public function validate($data, $isUpdate = false) {
        $errors = [];
        
        // Name validation
        if (!$isUpdate || isset($data['name'])) {
            if (empty($data['name']) || strlen(trim($data['name'])) === 0) {
                $errors[] = 'Product name is required';
            } elseif (strlen($data['name']) > 255) {
                $errors[] = 'Product name must be less than 255 characters';
            }
        }
        
        // Description validation
        if (!$isUpdate || isset($data['description'])) {
            if (empty($data['description']) || strlen(trim($data['description'])) === 0) {
                $errors[] = 'Product description is required';
            } elseif (strlen($data['description']) > 1000) {
                $errors[] = 'Product description must be less than 1000 characters';
            }
        }
        
        // Product type validation
        if (!$isUpdate || isset($data['product_type'])) {
            $validTypes = ['fixed_weight', 'weighted'];
            if (empty($data['product_type'])) {
                $errors[] = 'Product type is required';
            } elseif (!in_array($data['product_type'], $validTypes)) {
                $errors[] = 'Product type must be either "fixed_weight" or "weighted"';
            }
        }
        
        // Category validation (optional)
        if (isset($data['category_id']) && !empty($data['category_id'])) {
            $categoryModel = new ProductCategory();
            $category = $categoryModel->findById($data['category_id']);
            if (!$category) {
                $errors[] = 'Invalid product category selected';
            }
        }
        
        return $errors;
    }
    
    /**
     * Get recent activity (for reports)
     */
    public function getRecentActivity($limit = 10) {
        $sql = "SELECT p.id, p.name, p.created_at, p.updated_at,
                CASE 
                    WHEN p.created_at = p.updated_at THEN 'created'
                    ELSE 'updated'
                END as action
                FROM {$this->table} p 
                ORDER BY p.updated_at DESC 
                LIMIT " . (int)$limit;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>