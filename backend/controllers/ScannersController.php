<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../business/ScannerBusinessObject.php';

/**
 * Scanners Controller
 * 
 * Handles HTTP requests for global scanner management.
 * This controller is primarily used by Tech role users.
 */
class ScannersController extends BaseController {
    private $scannerBO;
    
    public function __construct() {
        parent::__construct();
        $this->scannerBO = new ScannerBusinessObject();
    }
    
    /**
     * GET /api/scanners
     * Get all active scanners with usage statistics
     */
    public function index() {
        return $this->handleAction(function() {
            $this->requireRole('tech');
            $scanners = $this->scannerBO->getAllScanners();
            $this->sendSuccessResponse($scanners, 'Scanners retrieved successfully');
        });
    }
    
    /**
     * GET /api/scanners/{id}
     * Get specific scanner by ID
     */
    public function show($id) {
        return $this->handleAction(function() use ($id) {
            $this->requireRole('tech');
            $id = $this->validateId($id, 'scanner_id');
            $scanner = $this->scannerBO->getScannerById($id);
            $this->sendSuccessResponse($scanner, 'Scanner retrieved successfully');
        });
    }
    
    /**
     * POST /api/scanners
     * Create a new scanner
     */
    public function create() {
        return $this->handleAction(function() {
            $this->requireRole('tech');
            $this->requireJson();
            $data = $this->getJsonBody(['name','scanner_type','default_config']);
            $scanner = $this->scannerBO->createScanner($data);
            $this->sendSuccessResponse(
                $scanner,
                'Scanner created successfully',
                201,
                ['Location' => '/api/scanners/' . ($scanner['id'] ?? '')]
            );
        });
    }
    
    /**
     * PUT /api/scanners/{id}
     * Update an existing scanner
     */
    public function update($id) {
        return $this->handleAction(function() use ($id) {
            $this->requireRole('tech');
            $this->requireJson();
            $id = $this->validateId($id, 'scanner_id');
            $data = $this->getJsonBody();
            $scanner = $this->scannerBO->updateScanner($id, $data);
            $this->sendSuccessResponse($scanner, 'Scanner updated successfully');
        });
    }
    
    /**
     * DELETE /api/scanners/{id}
     * Delete a scanner (soft delete)
     */
    public function delete($id) {
        return $this->handleAction(function() use ($id) {
            $this->requireRole('tech');
            $id = $this->validateId($id, 'scanner_id');
            $result = $this->scannerBO->deleteScanner($id);
            $this->sendSuccessResponse($result, 'Scanner deleted successfully');
        });
    }
    
    /**
     * GET /api/scanners/types
     * Get available scanner types and their default configurations
     */
    public function types() {
        return $this->handleAction(function() {
            $this->requireRole('tech');
            $types = $this->scannerBO->getScannerTypes();
            $this->sendSuccessResponse($types, 'Scanner types retrieved successfully');
        });
    }
    
    /**
     * GET /api/scanners/limit
     * Check scanner limit and current count
     */
    public function limit() {
        return $this->handleAction(function() {
            $this->requireRole('tech');
            $limitInfo = $this->scannerBO->canAddScanner();
            $this->sendSuccessResponse($limitInfo, 'Scanner limit information retrieved successfully');
        });
    }
    
    /**
     * GET /api/scanners/statistics
     * Get scanner statistics
     */
    public function statistics() {
        return $this->handleAction(function() {
            $this->requireRole('tech');
            $stats = $this->scannerBO->getScannerStatistics();
            $this->sendSuccessResponse($stats, 'Scanner statistics retrieved successfully');
        });
    }
    
    /**
     * Check if user has required role
     */
    private function requireRole($requiredRole) {
        // This should integrate with your existing authentication system
        // For now, we'll use a simple check - you should replace this with your actual auth logic
        
        $userRole = $this->getCurrentUserRole();
        
        if ($userRole !== $requiredRole && $userRole !== 'admin') {
            throw new Exception('Insufficient permissions. Tech role required for scanner management.');
        }
    }
    
    /**
     * Get current user role (placeholder - integrate with your auth system)
     */
    private function getCurrentUserRole() {
        // This is a placeholder - replace with your actual authentication logic
        // You might get this from session, JWT token, etc.
        
        // For testing purposes, you can return 'tech' to allow access
        // In production, this should check actual user authentication
        return 'tech'; // Temporary for testing
        
        // Example of how this might work with session:
        // return $_SESSION['user_role'] ?? 'user';
        
        // Example of how this might work with JWT:
        // $token = $this->getBearerToken();
        // $decoded = JWT::decode($token, $key, ['HS256']);
        // return $decoded->role ?? 'user';
    }
}
?>