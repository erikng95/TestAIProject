<?php
/**
 * Item Model
 * 
 * Handles database operations for items
 */

class Item extends BaseModel {
    protected $table = 'items';
    protected $fillable = ['title', 'description', 'category_id'];
    
    /**
     * Get all items with category information
     */
    public function getAllWithCategories($limit = null, $offset = null) {
        $sql = "SELECT i.*, c.name as category_name 
                FROM {$this->table} i 
                LEFT JOIN categories c ON i.category_id = c.id 
                ORDER BY i.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
            if ($offset) {
                $sql .= " OFFSET {$offset}";
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get item by ID with category information
     */
    public function getByIdWithCategory($id) {
        $sql = "SELECT i.*, c.name as category_name 
                FROM {$this->table} i 
                LEFT JOIN categories c ON i.category_id = c.id 
                WHERE i.id = :id 
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get items by category
     */
    public function getByCategory($categoryId, $limit = null, $offset = null) {
        $sql = "SELECT i.*, c.name as category_name 
                FROM {$this->table} i 
                LEFT JOIN categories c ON i.category_id = c.id 
                WHERE i.category_id = :category_id 
                ORDER BY i.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
            if ($offset) {
                $sql .= " OFFSET {$offset}";
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':category_id', $categoryId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search items by title or description
     */
    public function search($searchTerm, $limit = null, $offset = null) {
        $sql = "SELECT i.*, c.name as category_name 
                FROM {$this->table} i 
                LEFT JOIN categories c ON i.category_id = c.id 
                WHERE i.title LIKE :search OR i.description LIKE :search 
                ORDER BY i.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
            if ($offset) {
                $sql .= " OFFSET {$offset}";
            }
        }
        
        $searchParam = '%' . $searchTerm . '%';
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':search', $searchParam);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Validate item data
     */
    public function validate($data, $isUpdate = false) {
        $errors = [];
        
        // Title validation
        if (!$isUpdate || isset($data['title'])) {
            if (empty($data['title']) || strlen(trim($data['title'])) === 0) {
                $errors[] = 'Title is required';
            } elseif (strlen($data['title']) > 255) {
                $errors[] = 'Title must be less than 255 characters';
            }
        }
        
        // Description validation
        if (!$isUpdate || isset($data['description'])) {
            if (empty($data['description']) || strlen(trim($data['description'])) === 0) {
                $errors[] = 'Description is required';
            } elseif (strlen($data['description']) > 1000) {
                $errors[] = 'Description must be less than 1000 characters';
            }
        }
        
        // Category validation (optional)
        if (isset($data['category_id']) && !empty($data['category_id'])) {
            $categoryModel = new Category();
            $category = $categoryModel->findById($data['category_id']);
            if (!$category) {
                $errors[] = 'Invalid category selected';
            }
        }
        
        return $errors;
    }
}
?>