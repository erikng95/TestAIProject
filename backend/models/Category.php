<?php
/**
 * Category Model
 * 
 * Handles database operations for categories
 */

class Category extends BaseModel {
    protected $table = 'categories';
    protected $fillable = ['name', 'description'];
    
    /**
     * Get all categories with item count
     */
    public function getAllWithItemCount() {
        $sql = "SELECT c.*, COUNT(i.id) as item_count 
                FROM {$this->table} c 
                LEFT JOIN items i ON c.id = i.category_id 
                GROUP BY c.id 
                ORDER BY c.name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get category by name
     */
    public function getByName($name) {
        return $this->findOne(['name' => $name]);
    }
    
    /**
     * Check if category name exists (for unique validation)
     */
    public function nameExists($name, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE name = :name";
        $params = ['name' => $name];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['count'] > 0;
    }
    
    /**
     * Validate category data
     */
    public function validate($data, $isUpdate = false, $id = null) {
        $errors = [];
        
        // Name validation
        if (!$isUpdate || isset($data['name'])) {
            if (empty($data['name']) || strlen(trim($data['name'])) === 0) {
                $errors[] = 'Category name is required';
            } elseif (strlen($data['name']) > 100) {
                $errors[] = 'Category name must be less than 100 characters';
            } elseif ($this->nameExists($data['name'], $id)) {
                $errors[] = 'Category name already exists';
            }
        }
        
        // Description validation (optional)
        if (isset($data['description']) && strlen($data['description']) > 500) {
            $errors[] = 'Description must be less than 500 characters';
        }
        
        return $errors;
    }
    
    /**
     * Delete category and handle items
     */
    public function deleteWithItems($id, $moveToCategory = null) {
        $this->beginTransaction();
        
        try {
            // If moveToCategory is specified, update items to new category
            if ($moveToCategory) {
                $sql = "UPDATE items SET category_id = :new_category WHERE category_id = :old_category";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    'new_category' => $moveToCategory,
                    'old_category' => $id
                ]);
            } else {
                // Set category_id to NULL for all items in this category
                $sql = "UPDATE items SET category_id = NULL WHERE category_id = :category_id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute(['category_id' => $id]);
            }
            
            // Delete the category
            $result = $this->delete($id);
            
            $this->commit();
            return $result;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
}
?>