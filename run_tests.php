<?php
/**
 * Simple Test Runner
 * 
 * Run this file to execute our Product unit tests
 * Usage: php run_tests.php
 */

// Include our bootstrap
require_once 'tests/bootstrap.php';

echo "🚀 Running Product Unit Tests\n";
echo "================================\n\n";

// Simple test runner class
class SimpleTestRunner {
    private $tests = [];
    private $passed = 0;
    private $failed = 0;
    
    public function addTest($testClass) {
        $this->tests[] = $testClass;
    }
    
    public function run() {
        foreach ($this->tests as $testClass) {
            $this->runTestClass($testClass);
        }
        
        $this->printSummary();
    }
    
    private function runTestClass($testClass) {
        echo "📋 Running {$testClass}\n";
        echo str_repeat('-', 50) . "\n";
        
        $reflection = new ReflectionClass($testClass);
        $instance = $reflection->newInstance();
        
        // Run setUp if it exists
        if ($reflection->hasMethod('setUp')) {
            $instance->setUp();
        }
        
        // Get all test methods
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
        
        foreach ($methods as $method) {
            if (strpos($method->getName(), 'test') === 0) {
                $this->runTest($instance, $method->getName());
            }
        }
        
        echo "\n";
    }
    
    private function runTest($instance, $methodName) {
        try {
            $instance->$methodName();
            echo "✅ {$methodName}\n";
            $this->passed++;
        } catch (Exception $e) {
            echo "❌ {$methodName}: " . $e->getMessage() . "\n";
            $this->failed++;
        } catch (AssertionError $e) {
            echo "❌ {$methodName}: " . $e->getMessage() . "\n";
            $this->failed++;
        }
    }
    
    private function printSummary() {
        echo "📊 Test Results Summary\n";
        echo "======================\n";
        echo "✅ Passed: {$this->passed}\n";
        echo "❌ Failed: {$this->failed}\n";
        echo "📈 Total:  " . ($this->passed + $this->failed) . "\n\n";
        
        if ($this->failed === 0) {
            echo "🎉 All tests passed!\n";
        } else {
            echo "⚠️  Some tests failed. Check the output above.\n";
        }
    }
}

// Simple assertion functions
function assertEquals($expected, $actual, $message = '') {
    if ($expected !== $actual) {
        throw new AssertionError($message ?: "Expected '{$expected}', got '{$actual}'");
    }
}

function assertEmpty($value, $message = '') {
    if (!empty($value)) {
        throw new AssertionError($message ?: "Expected empty value, got: " . print_r($value, true));
    }
}

function assertContains($needle, $haystack, $message = '') {
    if (is_array($haystack)) {
        if (!in_array($needle, $haystack)) {
            throw new AssertionError($message ?: "Array does not contain '{$needle}'");
        }
    } else {
        if (strpos($haystack, $needle) === false) {
            throw new AssertionError($message ?: "String does not contain '{$needle}'");
        }
    }
}

function assertNotContains($needle, $haystack, $message = '') {
    if (is_array($haystack)) {
        if (in_array($needle, $haystack)) {
            throw new AssertionError($message ?: "Array should not contain '{$needle}'");
        }
    } else {
        if (strpos($haystack, $needle) !== false) {
            throw new AssertionError($message ?: "String should not contain '{$needle}'");
        }
    }
}

function assertArrayHasKey($key, $array, $message = '') {
    if (!array_key_exists($key, $array)) {
        throw new AssertionError($message ?: "Array does not have key '{$key}'");
    }
}

function assertArrayNotHasKey($key, $array, $message = '') {
    if (array_key_exists($key, $array)) {
        throw new AssertionError($message ?: "Array should not have key '{$key}'");
    }
}

// Add assertion methods to our test class
class TestCase {
    protected function assertEquals($expected, $actual, $message = '') {
        assertEquals($expected, $actual, $message);
    }
    
    protected function assertEmpty($value, $message = '') {
        assertEmpty($value, $message);
    }
    
    protected function assertContains($needle, $haystack, $message = '') {
        assertContains($needle, $haystack, $message);
    }
    
    protected function assertNotContains($needle, $haystack, $message = '') {
        assertNotContains($needle, $haystack, $message);
    }
    
    protected function assertArrayHasKey($key, $array, $message = '') {
        assertArrayHasKey($key, $array, $message);
    }
    
    protected function assertArrayNotHasKey($key, $array, $message = '') {
        assertArrayNotHasKey($key, $array, $message);
    }
}

// Run the tests
$runner = new SimpleTestRunner();
$runner->addTest('ProductTest');
$runner->run();
?>