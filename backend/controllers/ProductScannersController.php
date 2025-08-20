<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../business/ProductScannerBusinessObject.php';

/**
 * Product Scanners Controller
 * 
 * Handles HTTP requests for product-specific scanner configurations.
 * This controller is primarily used by Manager role users.
 */
class ProductScannersController extends BaseController {
    private $productScannerBO;
    
    public function __construct() {
        parent::__construct();
        $this->productScannerBO = new ProductScannerBusinessObject();
    }
    
    /**
     * GET /api/products/{productId}/scanners
     * Get all scanner configurations for a specific product
     */
    public function getProductScanners($productId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $configs = $this->productScannerBO->getProductScannerConfigs($productId);
            
            $this->sendSuccessResponse($configs, 'Product scanner configurations retrieved successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * GET /api/products/{productId}/scanners/{scannerId}
     * Get specific scanner configuration for a product
     */
    public function getProductScanner($productId, $scannerId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $config = $this->productScannerBO->getEffectiveConfig($productId, $scannerId);
            
            $this->sendSuccessResponse($config, 'Product scanner configuration retrieved successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * PUT /api/products/{productId}/scanners/{scannerId}
     * Update scanner configuration for a product
     */
    public function updateProductScanner($productId, $scannerId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $data = $this->getRequestData();
            
            $config = $this->productScannerBO->updateProductScannerConfig($productId, $scannerId, $data['custom_config']);
            
            $this->sendSuccessResponse($config, 'Product scanner configuration updated successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * POST /api/products/{productId}/scanners/{scannerId}/toggle
     * Toggle custom configuration usage for a product-scanner
     */
    public function toggleCustomConfig($productId, $scannerId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $data = $this->getRequestData();
            
            if (!isset($data['use_custom_config'])) {
                throw new ValidationException('use_custom_config field is required');
            }
            
            $config = $this->productScannerBO->toggleCustomConfig($productId, $scannerId, $data['use_custom_config']);
            
            $this->sendSuccessResponse($config, 'Custom configuration toggled successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * POST /api/products/{productId}/scanners
     * Create or update product scanner configuration
     */
    public function createOrUpdateProductScanner($productId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $data = $this->getRequestData();
            
            if (!isset($data['scanner_id'])) {
                throw new ValidationException('scanner_id field is required');
            }
            
            $scannerId = $data['scanner_id'];
            unset($data['scanner_id']); // Remove from data array
            
            $config = $this->productScannerBO->createOrUpdateProductScannerConfig($productId, $scannerId, $data);
            
            $this->sendSuccessResponse($config, 'Product scanner configuration created/updated successfully', 201);
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * POST /api/products/{productId}/scanners/initialize
     * Initialize scanner configurations for a product
     */
    public function initializeProductScanners($productId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $result = $this->productScannerBO->initializeProductScannerConfigs($productId);
            
            $this->sendSuccessResponse($result, 'Product scanner configurations initialized successfully', 201);
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * GET /api/products/{productId}/scanners/available
     * Get all available scanners for a product
     */
    public function getAvailableScanners($productId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $scanners = $this->productScannerBO->getAvailableScannersForProduct($productId);
            
            $this->sendSuccessResponse($scanners, 'Available scanners retrieved successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * GET /api/products/{productId}/scanners/{scannerId}/effective-config
     * Get the effective configuration (merged default + custom) for a product-scanner
     */
    public function getEffectiveConfig($productId, $scannerId) {
        try {
            // Check authorization (Manager role required)
            $this->requireRole('manager');
            
            $config = $this->productScannerBO->getEffectiveConfig($productId, $scannerId);
            
            $this->sendSuccessResponse($config, 'Effective configuration retrieved successfully');
            
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR');
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND');
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR');
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR');
        }
    }
    
    /**
     * Check if user has required role
     */
    private function requireRole($requiredRole) {
        // This should integrate with your existing authentication system
        // For now, we'll use a simple check - you should replace this with your actual auth logic
        
        $userRole = $this->getCurrentUserRole();
        
        $allowedRoles = [$requiredRole, 'admin'];
        
        // Manager can also access tech features for scanner configuration
        if ($requiredRole === 'manager') {
            $allowedRoles[] = 'tech';
        }
        
        if (!in_array($userRole, $allowedRoles)) {
            throw new Exception('Insufficient permissions. Manager role required for product scanner configuration.');
        }
    }
    
    /**
     * Get current user role (placeholder - integrate with your auth system)
     */
    private function getCurrentUserRole() {
        // This is a placeholder - replace with your actual authentication logic
        // You might get this from session, JWT token, etc.
        
        // For testing purposes, you can return 'manager' to allow access
        // In production, this should check actual user authentication
        return 'manager'; // Temporary for testing
        
        // Example of how this might work with session:
        // return $_SESSION['user_role'] ?? 'user';
        
        // Example of how this might work with JWT:
        // $token = $this->getBearerToken();
        // $decoded = JWT::decode($token, $key, ['HS256']);
        // return $decoded->role ?? 'user';
    }
}
?>