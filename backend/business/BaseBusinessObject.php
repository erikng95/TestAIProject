<?php
/**
 * Base Business Object Class
 * 
 * This class provides common functionality for all business objects
 * following the Controller → BO → Model pattern.
 */

abstract class BaseBusinessObject {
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
            throw new BusinessException('Database connection failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Begin database transaction
     */
    protected function beginTransaction() {
        return $this->db->beginTransaction();
    }
    
    /**
     * Commit database transaction
     */
    protected function commit() {
        return $this->db->commit();
    }
    
    /**
     * Rollback database transaction
     */
    protected function rollback() {
        return $this->db->rollback();
    }
    
    /**
     * Execute business operation with transaction
     */
    protected function executeWithTransaction(callable $operation) {
        $this->beginTransaction();
        
        try {
            $result = $operation();
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Log business operation
     */
    protected function logOperation($operation, $details = '') {
        $class = get_class($this);
        $message = "Business Object: {$class}, Operation: {$operation}";
        if ($details) {
            $message .= ", Details: {$details}";
        }
        log_event($message);
    }
    
    /**
     * Validate required fields
     */
    protected function validateRequiredFields($data, $requiredFields) {
        $missingFields = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            throw new ValidationException('Missing required fields: ' . implode(', ', $missingFields));
        }
    }
    
    /**
     * Sanitize input data
     */
    protected function sanitizeInput($data) {
        return sanitize_input($data);
    }
}

/**
 * Custom exception classes for business logic
 */
class BusinessException extends Exception {
    public function __construct($message = "", $code = 0, Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
        log_event("Business Exception: " . $message, 'ERROR');
    }
}

class ValidationException extends BusinessException {
    public function __construct($message = "", $code = 400, Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
    }
}

class EntityNotFoundException extends BusinessException {
    public function __construct($message = "", $code = 404, Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
    }
}

class BusinessRuleException extends BusinessException {
    public function __construct($message = "", $code = 422, Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
    }
}
?>