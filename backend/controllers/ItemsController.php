<?php
/**
 * Items Controller
 * 
 * Handles HTTP requests for items using MVC pattern
 */

class ItemsController extends BaseController {
    private $itemModel;
    
    public function __construct() {
        parent::__construct();
        $this->itemModel = new Item();
    }
    
    /**
     * GET /api/items
     * Get all items with pagination
     */
    public function index() {
        $this->validateHttpMethod(['GET']);
        $this->logAction('index');
        
        try {
            // Get pagination parameters
            list($page, $page_size) = $this->getPaginationParams();
            $offset = $this->getOffset($page, $page_size);
            
            // Get search parameter
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            
            // Get category filter
            $category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
            
            // Get items based on filters
            if (!empty($search)) {
                $items = $this->itemModel->search($search, $page_size, $offset);
                $total_count = $this->itemModel->count(); // Simplified for demo
            } elseif ($category_id) {
                $items = $this->itemModel->getByCategory($category_id, $page_size, $offset);
                $total_count = $this->itemModel->count(['category_id' => $category_id]);
            } else {
                $items = $this->itemModel->getAllWithCategories($page_size, $offset);
                $total_count = $this->itemModel->count();
            }
            
            // Generate pagination metadata
            $pagination = generate_pagination($total_count, $page, $page_size);
            
            $this->sendSuccessResponse([
                'items' => $items,
                'pagination' => $pagination
            ], 'Items retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in ItemsController::index - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve items', 500);
        }
    }
    
    /**
     * GET /api/items/{id}
     * Get a specific item by ID
     */
    public function show($id) {
        $this->validateHttpMethod(['GET']);
        $this->logAction('show', "ID: {$id}");
        
        try {
            $item = $this->itemModel->getByIdWithCategory($id);
            
            if (!$item) {
                $this->sendErrorResponse('Item not found', 404, 'ITEM_NOT_FOUND');
            }
            
            $this->sendSuccessResponse($item, 'Item retrieved successfully');
            
        } catch (Exception $e) {
            log_event("Error in ItemsController::show - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve item', 500);
        }
    }
    
    /**
     * POST /api/items
     * Create a new item
     */
    public function create() {
        $this->validateHttpMethod(['POST']);
        $this->logAction('create');
        
        try {
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Validate required fields
            $this->validateRequiredFields($data, ['title', 'description']);
            
            // Validate item data
            $errors = $this->itemModel->validate($data);
            if (!empty($errors)) {
                $this->sendErrorResponse(implode(', ', $errors), 400, 'VALIDATION_ERROR');
            }
            
            // Create the item
            $itemId = $this->itemModel->create($data);
            
            if ($itemId) {
                // Get the created item with category info
                $item = $this->itemModel->getByIdWithCategory($itemId);
                
                $this->sendSuccessResponse([
                    'id' => $itemId,
                    'item' => $item
                ], 'Item created successfully', 201);
            } else {
                $this->sendErrorResponse('Failed to create item', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in ItemsController::create - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to create item', 500);
        }
    }
    
    /**
     * PUT /api/items/{id}
     * Update an existing item
     */
    public function update($id) {
        $this->validateHttpMethod(['PUT']);
        $this->logAction('update', "ID: {$id}");
        
        try {
            // Check if item exists
            $existingItem = $this->itemModel->findById($id);
            if (!$existingItem) {
                $this->sendErrorResponse('Item not found', 404, 'ITEM_NOT_FOUND');
            }
            
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Validate item data
            $errors = $this->itemModel->validate($data, true);
            if (!empty($errors)) {
                $this->sendErrorResponse(implode(', ', $errors), 400, 'VALIDATION_ERROR');
            }
            
            // Update the item
            $success = $this->itemModel->update($id, $data);
            
            if ($success) {
                // Get the updated item with category info
                $item = $this->itemModel->getByIdWithCategory($id);
                
                $this->sendSuccessResponse($item, 'Item updated successfully');
            } else {
                $this->sendErrorResponse('Failed to update item', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in ItemsController::update - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to update item', 500);
        }
    }
    
    /**
     * DELETE /api/items/{id}
     * Delete an item
     */
    public function delete($id) {
        $this->validateHttpMethod(['DELETE']);
        $this->logAction('delete', "ID: {$id}");
        
        try {
            // Check if item exists
            $existingItem = $this->itemModel->findById($id);
            if (!$existingItem) {
                $this->sendErrorResponse('Item not found', 404, 'ITEM_NOT_FOUND');
            }
            
            // Delete the item
            $success = $this->itemModel->delete($id);
            
            if ($success) {
                $this->sendSuccessResponse(null, 'Item deleted successfully');
            } else {
                $this->sendErrorResponse('Failed to delete item', 500);
            }
            
        } catch (Exception $e) {
            log_event("Error in ItemsController::delete - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to delete item', 500);
        }
    }
}
?>