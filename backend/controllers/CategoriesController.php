<?php
/**
 * Categories Controller
 * 
 * Handles HTTP requests for categories using MVC pattern
 */

class CategoriesController extends BaseController {
    private $categoryModel;
    
    public function __construct() {
        parent::__construct();
        $this->categoryModel = new Category();
    }
    
    /**
     * GET /api/categories
     * Get all categories
     */
    public function index() {
        $this->validateHttpMethod(['GET']);
        $this->logAction('index');
        
        try {
            // Check if we should include item counts
            $include_counts = isset($_GET['include_counts']) && $_GET['include_counts'] === 'true';
            
            if ($include_counts) {
                $categories = $this->categoryModel->getAllWithItemCount();
            } else {
                $categories = $this->categoryModel->findAll([], null, null, 'name ASC');
            }
            
            $this->sendSuccessResponse($categories, 'Categories retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in CategoriesController::index - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve categories', 500);
        }
    }
    
    /**
     * GET /api/categories/{id}
     * Get a specific category by ID
     */
    public function show($id) {
        $this->validateHttpMethod(['GET']);
        $this->logAction('show', "ID: {$id}");
        
        try {
            $category = $this->categoryModel->findById($id);
            
            if (!$category) {
                $this->sendErrorResponse('Category not found', 404, 'CATEGORY_NOT_FOUND');
            }
            
            $this->sendSuccessResponse($category, 'Category retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in CategoriesController::show - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve category', 500);
        }
    }
    
    /**
     * POST /api/categories
     * Create a new category
     */
    public function create() {
        $this->validateHttpMethod(['POST']);
        $this->logAction('create');
        
        try {
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Validate required fields
            $this->validateRequiredFields($data, ['name']);
            
            // Validate category data
            $errors = $this->categoryModel->validate($data);
            if (!empty($errors)) {
                $this->sendErrorResponse(implode(', ', $errors), 400, 'VALIDATION_ERROR');
            }
            
            // Create the category
            $categoryId = $this->categoryModel->create($data);
            
            if ($categoryId) {
                // Get the created category
                $category = $this->categoryModel->findById($categoryId);
                
                $this->sendSuccessResponse([
                    'id' => $categoryId,
                    'category' => $category
                ], 'Category created successfully', 201);
            } else {
                $this->sendErrorResponse('Failed to create category', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in CategoriesController::create - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to create category', 500);
        }
    }
    
    /**
     * PUT /api/categories/{id}
     * Update an existing category
     */
    public function update($id) {
        $this->validateHttpMethod(['PUT']);
        $this->logAction('update', "ID: {$id}");
        
        try {
            // Check if category exists
            $existingCategory = $this->categoryModel->findById($id);
            if (!$existingCategory) {
                $this->sendErrorResponse('Category not found', 404, 'CATEGORY_NOT_FOUND');
            }
            
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Validate category data
            $errors = $this->categoryModel->validate($data, true, $id);
            if (!empty($errors)) {
                $this->sendErrorResponse(implode(', ', $errors), 400, 'VALIDATION_ERROR');
            }
            
            // Update the category
            $success = $this->categoryModel->update($id, $data);
            
            if ($success) {
                // Get the updated category
                $category = $this->categoryModel->findById($id);
                
                $this->sendSuccessResponse($category, 'Category updated successfully');
            } else {
                $this->sendErrorResponse('Failed to update category', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in CategoriesController::update - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to update category', 500);
        }
    }
    
    /**
     * DELETE /api/categories/{id}
     * Delete a category
     */
    public function delete($id) {
        $this->validateHttpMethod(['DELETE']);
        $this->logAction('delete', "ID: {$id}");
        
        try {
            // Check if category exists
            $existingCategory = $this->categoryModel->findById($id);
            if (!$existingCategory) {
                $this->sendErrorResponse('Category not found', 404, 'CATEGORY_NOT_FOUND');
            }
            
            // Get optional move_to parameter for handling items
            $data = $this->getRequestData();
            $moveToCategory = isset($data['move_to_category']) ? (int)$data['move_to_category'] : null;
            
            // Delete the category
            $success = $this->categoryModel->deleteWithItems($id, $moveToCategory);
            
            if ($success) {
                $this->sendSuccessResponse(null, 'Category deleted successfully');
            } else {
                $this->sendErrorResponse('Failed to delete category', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in CategoriesController::delete - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to delete category', 500);
        }
    }
}
?>