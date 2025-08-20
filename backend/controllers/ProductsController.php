<?php
/**
 * Products Controller (Refactored)
 * 
 * Thin controller that delegates business logic to ProductBusinessObject
 * Following Controller → BO → Model pattern
 */

require_once __DIR__ . '/../business/ProductBusinessObject.php';

class ProductsController extends BaseController {
    private $productBO;
    
    public function __construct() {
        parent::__construct();
        $this->productBO = new ProductBusinessObject();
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
            list($page, $pageSize) = $this->getPaginationParams();
            
            // Get filter parameters
            $filters = [
                'search' => isset($_GET['search']) ? trim($_GET['search']) : '',
                'product_type' => isset($_GET['product_type']) ? $_GET['product_type'] : '',
                'category_id' => isset($_GET['category_id']) ? (int)$_GET['category_id'] : null
            ];
            
            // Get sorting parameters
            $sortColumn = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'created_at';
            $sortOrder = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'desc';
            
            // Delegate to business object
            $result = $this->productBO->getAllProducts($filters, $page, $pageSize, $sortColumn, $sortOrder);
            
            $this->sendSuccessResponse($result, 'Products retrieved successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            $product = $this->productBO->getProductById($id);
            $this->sendSuccessResponse($product, 'Product retrieved successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'PRODUCT_NOT_FOUND');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            $result = $this->productBO->createProduct($data);
            
            $this->sendSuccessResponse($result, 'Product created successfully', 201);
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            $data = $this->getRequestData();
            $product = $this->productBO->updateProduct($id, $data);
            
            $this->sendSuccessResponse($product, 'Product updated successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'PRODUCT_NOT_FOUND');
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            $this->productBO->deleteProduct($id);
            $this->sendSuccessResponse(null, 'Product deleted successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'PRODUCT_NOT_FOUND');
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            $statistics = $this->productBO->getProductStatistics();
            $this->sendSuccessResponse($statistics, 'Product statistics retrieved successfully');
            
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            
            // Get pagination parameters
            list($page, $pageSize) = $this->getPaginationParams();
            
            $result = $this->productBO->searchProducts($searchTerm, $page, $pageSize);
            
            $this->sendSuccessResponse($result, 'Search completed successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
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
            
            $recentActivity = $this->productBO->getRecentActivity($limit);
            
            $this->sendSuccessResponse($recentActivity, 'Recent activity retrieved successfully');
            
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            log_event("Error in ProductsController::recent - " . $e->getMessage(), 'ERROR');
            $this->sendErrorResponse('Failed to retrieve recent activity', 500);
        }
    }
}
?>