<?php
/**
 * Backend API Entry Point
 * 
 * This file serves as the main entry point for the backend API
 * and routes requests to appropriate controllers using MVC pattern.
 */

// Define application access constant
define('APP_ACCESS', true);

// Include configuration and autoloader
require_once 'config/config.php';
require_once 'config/database.php';

// Set CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Parse the request URI
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Remove script name from URI to get the path
$path = str_replace(dirname($script_name), '', $request_uri);
$path = trim($path, '/');

// Remove query string
$path = strtok($path, '?');

// Split path into segments
$segments = explode('/', $path);

// Remove empty segments
$segments = array_filter($segments);
$segments = array_values($segments);

// Include scanner API routes
require_once 'api_routes.php';

// Try scanner routes first
$method = $_SERVER['REQUEST_METHOD'];
$fullPath = '/' . $path;

if (routeScannerAPI($method, $fullPath, $segments)) {
    exit; // Route was handled by scanner API
}

// Default routing
$controller = 'items';
$action = 'index';
$id = null;

// Parse routing
if (!empty($segments)) {
    // Skip 'api' if it's the first segment
    if ($segments[0] === 'api' || $segments[0] === 'index.php') {
        array_shift($segments);
    }
    
    if (!empty($segments)) {
        $controller = $segments[0];
        
        if (isset($segments[1])) {
            // Check for special actions first
            if ($segments[1] === 'stats' || $segments[1] === 'search' || $segments[1] === 'recent') {
                $action = $segments[1];
            }
            // If second segment is numeric, it's an ID
            elseif (is_numeric($segments[1])) {
                $id = (int)$segments[1];
                $action = $_SERVER['REQUEST_METHOD'] === 'GET' ? 'show' : 
                         ($_SERVER['REQUEST_METHOD'] === 'PUT' ? 'update' : 
                         ($_SERVER['REQUEST_METHOD'] === 'DELETE' ? 'delete' : 'index'));
            } else {
                $action = $segments[1];
                if (isset($segments[2]) && is_numeric($segments[2])) {
                    $id = (int)$segments[2];
                }
            }
        } else {
            // No second segment, determine action by HTTP method
            $action = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'create' : 'index';
        }
    }
}

try {
    // Load the appropriate controller
    $controller_name = ucfirst($controller) . 'Controller';
    $controller_file = __DIR__ . '/controllers/' . $controller_name . '.php';
    
    if (!file_exists($controller_file)) {
        throw new Exception("Controller not found: {$controller_name}");
    }
    
    require_once $controller_file;
    
    if (!class_exists($controller_name)) {
        throw new Exception("Controller class not found: {$controller_name}");
    }
    
    // Instantiate controller
    $controller_instance = new $controller_name();
    
    // Check if action method exists
    if (!method_exists($controller_instance, $action)) {
        throw new Exception("Action not found: {$action}");
    }
    
    // Call the action
    if ($id !== null) {
        $controller_instance->$action($id);
    } else {
        $controller_instance->$action();
    }
    
} catch (Exception $e) {
    // Handle errors
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_code' => 'ROUTE_ERROR'
    ], JSON_PRETTY_PRINT);
    
    // Log the error
    error_log("Routing Error: " . $e->getMessage());
}
?>