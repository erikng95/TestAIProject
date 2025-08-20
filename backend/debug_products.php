<?php
// Debug script to test products API step by step

echo "<h2>Products API Debug</h2>";

// Test 1: Basic PHP
echo "<h3>1. PHP Test</h3>";
echo "✅ PHP is working<br>";
echo "Current time: " . date('Y-m-d H:i:s') . "<br><br>";

// Test 2: Database connection
echo "<h3>2. Database Connection Test</h3>";
try {
    $pdo = new PDO('mysql:host=localhost;dbname=webapp_db', 'root', '');
    echo "✅ Database connection successful<br>";
    
    // Test 3: Check if products table exists
    echo "<h3>3. Products Table Test</h3>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'products'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Products table exists<br>";
        
        // Test 4: Count products
        echo "<h3>4. Products Count Test</h3>";
        $stmt = $pdo->query('SELECT COUNT(*) as count FROM products');
        $result = $stmt->fetch();
        echo "✅ Products in database: " . $result['count'] . "<br>";
        
        // Test 5: Sample products
        echo "<h3>5. Sample Products</h3>";
        $stmt = $pdo->query('SELECT id, name, product_type FROM products LIMIT 3');
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>";
        print_r($products);
        echo "</pre>";
        
    } else {
        echo "❌ Products table does not exist<br>";
        echo "Available tables:<br>";
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch()) {
            echo "- " . $row[0] . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Database connection failed<br>";
    echo "Error: " . $e->getMessage() . "<br>";
}

// Test 6: Include backend files
echo "<h3>6. Backend Files Test</h3>";
try {
    if (file_exists('config/config.php')) {
        echo "✅ config.php exists<br>";
    } else {
        echo "❌ config.php missing<br>";
    }
    
    if (file_exists('models/Product.php')) {
        echo "✅ Product.php exists<br>";
    } else {
        echo "❌ Product.php missing<br>";
    }
    
    if (file_exists('controllers/ProductsController.php')) {
        echo "✅ ProductsController.php exists<br>";
    } else {
        echo "❌ ProductsController.php missing<br>";
    }
    
} catch (Exception $e) {
    echo "❌ File check failed: " . $e->getMessage() . "<br>";
}

// Test 7: Try to load backend classes
echo "<h3>7. Backend Classes Test</h3>";
try {
    define('APP_ACCESS', true);
    require_once 'config/config.php';
    echo "✅ Config loaded<br>";
    
    require_once 'config/database.php';
    echo "✅ Database class loaded<br>";
    
    $database = new Database();
    $db = $database->getConnection();
    echo "✅ Database connection via class successful<br>";
    
} catch (Exception $e) {
    echo "❌ Backend class loading failed<br>";
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "<h3>8. Direct API Test</h3>";
echo "Try these URLs:<br>";
echo "- <a href='products'>products</a><br>";
echo "- <a href='products/stats'>products/stats</a><br>";
?>