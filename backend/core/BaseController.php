<?php
/**
 * Base Controller Class
 * 
 * This class provides common functionality for all controllers
 * following the MVC pattern.
 */

class BaseController {
    protected $db;
    
    public function __construct() {
        $this->initializeDatabase();
    }
    
    /**
     * Initialize database connection
     */
    protected function initializeDatabase() {
        try {
            $database = new Database();
            $this->db = $database->getConnection();
        } catch (Exception $e) {
            $this->sendErrorResponse('Database connection failed', 500);
        }
    }
    
    /**
     * Send JSON success response
     */
    protected function sendSuccessResponse($data = null, $message = 'Success', $status_code = 200) {
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        send_json_response($response, $status_code);
    }
    
    /**
     * Send JSON error response
     */
    protected function sendErrorResponse($message = 'Error occurred', $status_code = 400, $error_code = null) {
        $response = [
            'success' => false,
            'message' => $message
        ];
        
        if ($error_code) {
            $response['error_code'] = $error_code;
        }
        
        send_json_response($response, $status_code);
    }
    
    /**
     * Get request data
     */
    protected function getRequestData() {
        return get_request_data();
    }
    
    /**
     * Validate required fields
     */
    protected function validateRequiredFields($data, $required_fields) {
        $missing_fields = validate_required_fields($data, $required_fields);
        
        if (!empty($missing_fields)) {
            $this->sendErrorResponse(
                'Missing required fields: ' . implode(', ', $missing_fields),
                400,
                'VALIDATION_ERROR'
            );
        }
    }
    
    /**
     * Get pagination parameters
     */
    protected function getPaginationParams() {
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $page_size = isset($_GET['page_size']) ? 
            min(MAX_PAGE_SIZE, max(1, (int)$_GET['page_size'])) : 
            DEFAULT_PAGE_SIZE;
        
        return [$page, $page_size];
    }
    
    /**
     * Get offset for SQL queries
     */
    protected function getOffset($page, $page_size) {
        return ($page - 1) * $page_size;
    }
    
    /**
     * Log controller action
     */
    protected function logAction($action, $details = '') {
        $controller = get_class($this);
        $message = "Controller: {$controller}, Action: {$action}";
        if ($details) {
            $message .= ", Details: {$details}";
        }
        log_event($message);
    }
    
    /**
     * Validate HTTP method
     */
    protected function validateHttpMethod($allowed_methods) {
        $current_method = $_SERVER['REQUEST_METHOD'];
        
        if (!in_array($current_method, $allowed_methods)) {
            $this->sendErrorResponse(
                "Method {$current_method} not allowed. Allowed methods: " . implode(', ', $allowed_methods),
                405,
                'METHOD_NOT_ALLOWED'
            );
        }
    }
    
    /**
     * Sanitize input data
     */
    protected function sanitizeInput($data) {
        return sanitize_input($data);
    }
}
?>