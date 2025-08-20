# Debug Steps for "Failed to load products" Error

## Step 1: Test Backend API Directly

**Open your browser and try these URLs one by one:**

1. **Test basic backend access**:
   ```
   http://localhost/TestAIProject/backend/
   ```
   - Should show some JSON response or error message
   - If you get 404, the path is wrong

2. **Test products endpoint**:
   ```
   http://localhost/TestAIProject/backend/products
   ```
   - Should show JSON with products data
   - If error, there's a backend issue

3. **Test products stats**:
   ```
   http://localhost/TestAIProject/backend/products/stats
   ```
   - Should show statistics JSON

## Step 2: Check Browser Console

1. **Open your frontend**: `http://localhost/TestAIProject/frontend/login.html`
2. **Login as manager** (`manager` / `manager`)
3. **Open browser Developer Tools** (F12)
4. **Click "Console" tab**
5. **Click "Products" tab in your app**
6. **Look for error messages** - they'll tell us exactly what's wrong

Common errors you might see:
- `CORS error` - Backend not allowing frontend access
- `404 error` - Wrong API URL
- `500 error` - Backend PHP error
- `Network error` - Backend not running

## Step 3: Check XAMPP Status

1. **XAMPP Control Panel** should show:
   - ✅ Apache: Running (green)
   - ✅ MySQL: Running (green)

2. **If Apache is not running**:
   - Click "Start" next to Apache
   - Check for port conflicts (usually port 80)

## Step 4: Verify Database Connection

1. **Go to phpMyAdmin**: `http://localhost/phpmyadmin`
2. **Check if `webapp_db` exists** in left sidebar
3. **Click on `webapp_db`**
4. **Check if `products` table exists** and has data
5. **Click on `products` table** → "Browse" to see the 15 sample products

## Step 5: Test Backend PHP Files

**Create a simple test file to check if PHP is working:**

1. **Create file**: `TestAIProject/backend/test.php`
2. **Add this content**:
```php
<?php
echo "PHP is working!<br>";
echo "Current time: " . date('Y-m-d H:i:s') . "<br>";

// Test database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=webapp_db', 'root', '');
    echo "Database connection: SUCCESS<br>";
    
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM products');
    $result = $stmt->fetch();
    echo "Products in database: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "Database connection: FAILED<br>";
    echo "Error: " . $e->getMessage() . "<br>";
}
?>
```

3. **Access**: `http://localhost/TestAIProject/backend/test.php`
4. **Should show**:
   ```
   PHP is working!
   Current time: 2024-01-XX XX:XX:XX
   Database connection: SUCCESS
   Products in database: 15
   ```

## Step 6: Check .htaccess File

**Make sure this file exists**: `TestAIProject/backend/.htaccess`

If it doesn't exist or is empty, create it with this content:
```apache
# Backend API .htaccess Configuration
RewriteEngine On

# CORS Headers for API
Header always set Access-Control-Allow-Origin "*"
Header always set Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS"
Header always set Access-Control-Allow-Headers "Content-Type, Authorization, X-Requested-With"

# Handle preflight OPTIONS requests
RewriteCond %{REQUEST_METHOD} OPTIONS
RewriteRule ^(.*)$ index.php [R=200,L]

# Route all requests to index.php
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L,QSA]
```

## Step 7: Check File Permissions

**Make sure these directories are readable by Apache:**
- `TestAIProject/backend/` (and all subdirectories)
- `TestAIProject/frontend/` (and all subdirectories)

## Common Solutions

### Solution 1: Wrong API URL
**If backend test URLs don't work, try different paths:**

```javascript
// In frontend/assets/js/config.js, try these one by one:

// Option 1 (if your project is directly in htdocs)
API_BASE_URL: 'http://localhost/TestAIProject/backend',

// Option 2 (if you have a different folder structure)
API_BASE_URL: 'http://localhost/backend',

// Option 3 (if XAMPP uses different port)
API_BASE_URL: 'http://localhost:8080/TestAIProject/backend',
```

### Solution 2: CORS Issues
**Add this to the top of** `TestAIProject/backend/index.php`:

```php
<?php
// Add CORS headers at the very top
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ... rest of your existing code
```

### Solution 3: Database Issues
**If database connection fails:**

1. **Check database name** in `backend/config/database.php`:
   ```php
   private $db_name = "webapp_db";  // Make sure this matches exactly
   ```

2. **Check MySQL is running** in XAMPP Control Panel

3. **Try different database credentials**:
   ```php
   private $username = "root";
   private $password = "";  // Try empty string first
   // If that doesn't work, try:
   // private $password = "root";
   ```

## Quick Diagnostic Commands

**Run these in your browser to diagnose:**

1. `http://localhost/` - Should show XAMPP dashboard
2. `http://localhost/phpmyadmin` - Should show phpMyAdmin
3. `http://localhost/TestAIProject/backend/test.php` - Should show PHP test results
4. `http://localhost/TestAIProject/backend/products` - Should show products JSON

**Tell me what each of these shows and I can pinpoint the exact issue!**