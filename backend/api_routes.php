<?php
/**
 * API Routes for Scanner Management
 * 
 * This file defines the routing for scanner-related API endpoints.
 * Include this file in your main routing system.
 */

require_once 'controllers/ScannersController.php';
require_once 'controllers/ProductScannersController.php';

/**
 * Route scanner API requests
 */
function routeScannerAPI($method, $path, $pathParts) {
    try {
        // Global Scanner Management Routes (Tech role)
        if (preg_match('/^\/api\/scanners/', $path)) {
            $controller = new ScannersController();
            
            switch (true) {
                // GET /api/scanners/types
                case $method === 'GET' && $path === '/api/scanners/types':
                    $controller->types();
                    break;
                    
                // GET /api/scanners/limit
                case $method === 'GET' && $path === '/api/scanners/limit':
                    $controller->limit();
                    break;
                    
                // GET /api/scanners/statistics
                case $method === 'GET' && $path === '/api/scanners/statistics':
                    $controller->statistics();
                    break;
                    
                // GET /api/scanners
                case $method === 'GET' && $path === '/api/scanners':
                    $controller->index();
                    break;
                    
                // POST /api/scanners
                case $method === 'POST' && $path === '/api/scanners':
                    $controller->create();
                    break;
                    
                // GET /api/scanners/{id}
                case $method === 'GET' && preg_match('/^\/api\/scanners\/(\d+)$/', $path, $matches):
                    $controller->show($matches[1]);
                    break;
                    
                // PUT /api/scanners/{id}
                case $method === 'PUT' && preg_match('/^\/api\/scanners\/(\d+)$/', $path, $matches):
                    $controller->update($matches[1]);
                    break;
                    
                // DELETE /api/scanners/{id}
                case $method === 'DELETE' && preg_match('/^\/api\/scanners\/(\d+)$/', $path, $matches):
                    $controller->delete($matches[1]);
                    break;
                    
                default:
                    http_response_code(404);
                    echo json_encode(['error' => 'Scanner endpoint not found']);
                    break;
            }
            return true;
        }
        
        // Product Scanner Configuration Routes (Manager role)
        if (preg_match('/^\/api\/products\/\d+\/scanners/', $path)) {
            $controller = new ProductScannersController();
            
            switch (true) {
                // GET /api/products/{productId}/scanners/available
                case $method === 'GET' && preg_match('/^\/api\/products\/(\d+)\/scanners\/available$/', $path, $matches):
                    $controller->getAvailableScanners($matches[1]);
                    break;
                    
                // POST /api/products/{productId}/scanners/initialize
                case $method === 'POST' && preg_match('/^\/api\/products\/(\d+)\/scanners\/initialize$/', $path, $matches):
                    $controller->initializeProductScanners($matches[1]);
                    break;
                    
                // GET /api/products/{productId}/scanners
                case $method === 'GET' && preg_match('/^\/api\/products\/(\d+)\/scanners$/', $path, $matches):
                    $controller->getProductScanners($matches[1]);
                    break;
                    
                // POST /api/products/{productId}/scanners
                case $method === 'POST' && preg_match('/^\/api\/products\/(\d+)\/scanners$/', $path, $matches):
                    $controller->createOrUpdateProductScanner($matches[1]);
                    break;
                    
                // GET /api/products/{productId}/scanners/{scannerId}/effective-config
                case $method === 'GET' && preg_match('/^\/api\/products\/(\d+)\/scanners\/(\d+)\/effective-config$/', $path, $matches):
                    $controller->getEffectiveConfig($matches[1], $matches[2]);
                    break;
                    
                // POST /api/products/{productId}/scanners/{scannerId}/toggle
                case $method === 'POST' && preg_match('/^\/api\/products\/(\d+)\/scanners\/(\d+)\/toggle$/', $path, $matches):
                    $controller->toggleCustomConfig($matches[1], $matches[2]);
                    break;
                    
                // GET /api/products/{productId}/scanners/{scannerId}
                case $method === 'GET' && preg_match('/^\/api\/products\/(\d+)\/scanners\/(\d+)$/', $path, $matches):
                    $controller->getProductScanner($matches[1], $matches[2]);
                    break;
                    
                // PUT /api/products/{productId}/scanners/{scannerId}
                case $method === 'PUT' && preg_match('/^\/api\/products\/(\d+)\/scanners\/(\d+)$/', $path, $matches):
                    $controller->updateProductScanner($matches[1], $matches[2]);
                    break;
                    
                default:
                    http_response_code(404);
                    echo json_encode(['error' => 'Product scanner endpoint not found']);
                    break;
            }
            return true;
        }
        
        return false; // Route not handled by scanner API
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Internal server error',
            'message' => $e->getMessage()
        ]);
        return true;
    }
}

/**
 * Integration helper for existing routing system
 * Add this to your main index.php or routing file
 */
function integrateScannerRoutes() {
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Try to route scanner API requests
    if (routeScannerAPI($method, $path, $pathParts)) {
        return; // Route was handled
    }
    
    // If not a scanner route, continue with existing routing logic
    // ... your existing routing code here ...
}

// Example of how to integrate with existing index.php:
/*
// In your backend/index.php, add this before your existing routing:

require_once 'api_routes.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Try scanner routes first
if (routeScannerAPI($method, $path, $pathParts)) {
    exit; // Route was handled by scanner API
}

// Continue with your existing routing logic...
*/
?>