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
            $this->halt();
        }
    }

    /**
     * Stop further execution in web context (safe no-op in CLI)
     */
    protected function halt() {
        if (php_sapi_name() !== 'cli') {
            exit;
        }
    }
    
    /**
     * Send JSON success response (optionally with custom headers)
     */
    protected function sendSuccessResponse($data = null, $message = 'Success', $status_code = 200, array $headers = []) {
        foreach ($headers as $k => $v) {
            header("{$k}: {$v}");
        }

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
     * Get request data (legacy helper)
     */
    protected function getRequestData() {
        return get_request_data();
    }

    /**
     * Parse JSON body strictly and validate required keys
     */
    protected function getJsonBody(array $required = []) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->sendErrorResponse('Invalid JSON body: ' . json_last_error_msg(), 400, 'INVALID_JSON');
            $this->halt();
        }

        if (!empty($required)) {
            $missing = array_diff($required, array_keys($data ?? []));
            if (!empty($missing)) {
                $this->sendErrorResponse('Missing required fields: ' . implode(', ', $missing), 400, 'VALIDATION_ERROR');
                $this->halt();
            }
        }

        return $this->sanitizeInput($data);
    }

    /**
     * Enforce JSON content-type
     */
    protected function requireJson() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') === false) {
            $this->sendErrorResponse('Content-Type must be application/json', 415, 'UNSUPPORTED_MEDIA_TYPE');
            $this->halt();
        }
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
            $this->halt();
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
            $this->halt();
        }
    }

    /**
     * Validate numeric id
     */
    protected function validateId($id, $name = 'id') {
        if (!is_numeric($id) || (int)$id <= 0) {
            $this->sendErrorResponse("Invalid {$name}", 400, 'VALIDATION_ERROR');
            $this->halt();
        }
        return (int)$id;
    }

    /**
     * Require a role (or any of roles). Admin bypasses.
     */
    protected function requireRole($requiredRoleOrRoles) {
        $roles = is_array($requiredRoleOrRoles) ? $requiredRoleOrRoles : [$requiredRoleOrRoles];
        $userRole = $this->getCurrentUserRole();
        if (!in_array($userRole, array_merge($roles, ['admin']), true)) {
            $this->sendErrorResponse('Insufficient permissions', 403, 'FORBIDDEN');
            $this->halt();
        }
    }

    /**
     * Placeholder for user role (integrate with session/JWT)
     */
    protected function getCurrentUserRole() {
        return 'tech';
    }
    
    /**
     * Sanitize input data
     */
    protected function sanitizeInput($data) {
        return sanitize_input($data);
    }

    /**
     * Uniform exception handling wrapper for actions
     */
    protected function handleAction(callable $fn) {
        try {
            return $fn();
        } catch (ValidationException $e) {
            $this->sendErrorResponse($e->getMessage(), 400, 'VALIDATION_ERROR'); $this->halt();
        } catch (EntityNotFoundException $e) {
            $this->sendErrorResponse($e->getMessage(), 404, 'NOT_FOUND'); $this->halt();
        } catch (BusinessRuleException $e) {
            $this->sendErrorResponse($e->getMessage(), 422, 'BUSINESS_RULE_ERROR'); $this->halt();
        } catch (BusinessException $e) {
            $this->sendErrorResponse($e->getMessage(), 500, 'BUSINESS_ERROR'); $this->halt();
        } catch (Exception $e) {
            $this->sendErrorResponse('Internal server error', 500, 'INTERNAL_ERROR'); $this->halt();
        }
    }
}
?>