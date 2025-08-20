<?php
/**
 * PHPUnit Bootstrap File
 * 
 * Sets up the testing environment
 */

// Define constants for testing
define('APP_ACCESS', true);
define('APP_ENV', 'testing');

// Set error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone
date_default_timezone_set('UTC');

// Autoloader for test dependencies
spl_autoload_register(function ($class) {
    $directories = [
        __DIR__ . '/../backend/models/',
        __DIR__ . '/../backend/controllers/',
        __DIR__ . '/../backend/core/',
        __DIR__ . '/helpers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Mock functions for testing environment
if (!function_exists('log_event')) {
    function log_event($message, $level = 'INFO') {
        // Mock logging for tests
        return true;
    }
}

if (!function_exists('send_json_response')) {
    function send_json_response($data, $status_code = 200) {
        // Mock JSON response for tests
        echo json_encode($data);
    }
}

if (!function_exists('get_request_data')) {
    function get_request_data() {
        // Mock request data for tests
        return [];
    }
}

if (!function_exists('validate_required_fields')) {
    function validate_required_fields($data, $required_fields) {
        $missing_fields = [];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $missing_fields[] = $field;
            }
        }
        return $missing_fields;
    }
}

if (!function_exists('generate_pagination')) {
    function generate_pagination($total_count, $page, $page_size) {
        $total_pages = ceil($total_count / $page_size);
        return [
            'current_page' => $page,
            'page_size' => $page_size,
            'total_count' => $total_count,
            'total_pages' => $total_pages,
            'has_next' => $page < $total_pages,
            'has_previous' => $page > 1
        ];
    }
}

// Mock Database class for unit tests
class MockDatabase {
    public function getConnection() {
        // Return null for unit tests (no real database)
        return null;
    }
}

// Override Database class for unit tests
if (!class_exists('Database')) {
    class Database extends MockDatabase {}
}

echo "PHPUnit Bootstrap: Testing environment initialized\n";
?>