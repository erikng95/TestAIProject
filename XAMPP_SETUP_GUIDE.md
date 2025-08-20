# XAMPP Setup Guide for Products Backend

## Step 1: Start XAMPP Services

1. **Open XAMPP Control Panel**
2. **Start these services**:
   - ✅ **Apache** (for web server)
   - ✅ **MySQL** (for database)
   
   ![XAMPP Control Panel should show both as "Running"]

## Step 2: Access phpMyAdmin

1. **Open your browser** and go to: `http://localhost/phpmyadmin`
2. **Login** (usually no password required for local XAMPP)

## Step 3: Create the Database

1. **In phpMyAdmin**, click **"New"** on the left sidebar
2. **Database name**: Enter `webapp_db`
3. **Collation**: Select `utf8mb4_unicode_ci`
4. **Click "Create"**

## Step 4: Import the Database Schema

### Option A: Using phpMyAdmin (Recommended)

1. **Select your `webapp_db` database** from the left sidebar
2. **Click the "SQL" tab** at the top
3. **Copy and paste** the following SQL code:

```sql
-- Items table (existing)
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories table (existing)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key for items
ALTER TABLE items ADD FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('General', 'General items and content'),
('Technology', 'Technology-related items'),
('Business', 'Business and professional items');

-- Insert sample items
INSERT INTO items (title, description, category_id) VALUES
('Welcome Item', 'This is a sample item to demonstrate the web app functionality.', 1),
('Second Item', 'Another example item with some description text.', 1),
('Third Item', 'Yet another item to show how the data is displayed.', 2),
('JavaScript Integration', 'This item shows how JavaScript fetches data from PHP API.', 2),
('MySQL Database', 'Data is stored and retrieved from MySQL database.', 3);

-- Products table (NEW)
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    product_type ENUM('fixed_weight', 'weighted') NOT NULL,
    category_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_product_type (product_type),
    INDEX idx_created_at (created_at),
    INDEX idx_name (name),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product categories table (NEW)
CREATE TABLE IF NOT EXISTS product_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key for products
ALTER TABLE products ADD FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL;

-- Insert sample product categories
INSERT INTO product_categories (name, description) VALUES
('Electronics', 'Electronic devices and components'),
('Tools', 'Hand tools and power tools'),
('Components', 'Individual parts and components'),
('Systems', 'Complete systems and assemblies'),
('Accessories', 'Additional accessories and add-ons');

-- Insert sample products
INSERT INTO products (name, description, product_type, category_id) VALUES
('Premium Widget A', 'High-quality widget with advanced features for professional use.', 'fixed_weight', 1),
('Standard Tool B', 'Reliable tool for everyday tasks and general applications.', 'weighted', 2),
('Deluxe Component C', 'Premium component with enhanced durability and performance.', 'fixed_weight', 3),
('Basic Device D', 'Entry-level device suitable for basic operations.', 'weighted', 1),
('Professional Kit E', 'Complete professional kit with all necessary components.', 'fixed_weight', 2),
('Economy Pack F', 'Cost-effective solution for budget-conscious customers.', 'weighted', 5),
('Advanced System G', 'State-of-the-art system with cutting-edge technology.', 'fixed_weight', 4),
('Standard Module H', 'Versatile module compatible with various configurations.', 'weighted', 3),
('Premium Assembly I', 'High-end assembly with superior build quality.', 'fixed_weight', 4),
('Basic Unit J', 'Simple and reliable unit for standard applications.', 'weighted', 1),
('Professional Grade K', 'Industrial-grade product designed for heavy-duty use.', 'fixed_weight', 2),
('Consumer Model L', 'User-friendly model perfect for home and office use.', 'weighted', 1),
('Enterprise Solution M', 'Comprehensive solution for large-scale operations.', 'fixed_weight', 4),
('Compact Version N', 'Space-saving design without compromising functionality.', 'weighted', 3),
('Luxury Edition O', 'Premium luxury edition with exclusive features.', 'fixed_weight', 5);

-- Users table (for future authentication)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

4. **Click "Go"** to execute the SQL
5. **You should see**: "Query executed successfully" messages

### Option B: Using SQL File Import

1. **Save the SQL code above** as `setup_database.sql` in your project
2. **In phpMyAdmin**, select your `webapp_db` database
3. **Click "Import" tab**
4. **Choose file** → Select your `setup_database.sql`
5. **Click "Go"**

## Step 5: Verify Database Setup

1. **In phpMyAdmin**, click on `webapp_db` in the left sidebar
2. **You should see these tables**:
   - ✅ `categories` (3 rows)
   - ✅ `items` (5 rows)
   - ✅ `products` (15 rows)
   - ✅ `product_categories` (5 rows)
   - ✅ `users` (0 rows)

3. **Click on `products` table** and then **"Browse"** to see your sample products

## Step 6: Configure Your Project

### Update Database Configuration

1. **Open**: `TestAIProject/backend/config/database.php`
2. **Make sure it has these settings**:

```php
<?php
class Database {
    private $host = "localhost";
    private $db_name = "webapp_db";
    private $username = "root";
    private $password = "";  // Usually empty for XAMPP
    private $charset = "utf8mb4";
    // ... rest of the file
}
?>
```

### Update Frontend Configuration

1. **Open**: `TestAIProject/frontend/assets/js/config.js`
2. **Update the API URL**:

```javascript
const CONFIG = {
    API_BASE_URL: 'http://localhost/TestAIProject/backend',
    // ... rest of config
};
```

## Step 7: Test Your Setup

### Test Backend API

1. **Open browser** and go to: 
   ```
   http://localhost/TestAIProject/backend/products
   ```

2. **You should see JSON response** with your products:
   ```json
   {
       "success": true,
       "message": "Products retrieved successfully",
       "data": {
           "products": [...],
           "pagination": {...}
       }
   }
   ```

### Test Statistics API

1. **Go to**: 
   ```
   http://localhost/TestAIProject/backend/products/stats
   ```

2. **You should see**:
   ```json
   {
       "success": true,
       "message": "Product statistics retrieved successfully",
       "data": {
           "total_products": 15,
           "fixed_weight_products": 8,
           "weighted_products": 7,
           "recent_products": 15
       }
   }
   ```

### Test Frontend

1. **Go to**: 
   ```
   http://localhost/TestAIProject/frontend/login.html
   ```

2. **Login as Manager**: `manager` / `manager`
3. **Click "Products" tab**
4. **You should see**: Real products loaded from your MySQL database!

## Troubleshooting

### Common Issues

1. **"Access denied for user 'root'"**
   - In XAMPP, root usually has no password
   - Try setting password to empty string `""`

2. **"Database 'webapp_db' doesn't exist"**
   - Make sure you created the database in phpMyAdmin
   - Check the database name is exactly `webapp_db`

3. **"Table 'products' doesn't exist"**
   - Make sure you ran the SQL script completely
   - Check that all tables were created in phpMyAdmin

4. **API returns 404 or 500 error**
   - Make sure Apache is running in XAMPP
   - Check that mod_rewrite is enabled
   - Verify the `.htaccess` file is in the backend directory

5. **CORS errors in browser**
   - Make sure the API_BASE_URL in frontend config matches your setup
   - Check that both frontend and backend are accessible

### Debug Steps

1. **Check XAMPP logs**: Look in `xampp/apache/logs/error.log`
2. **Check PHP errors**: Look in `TestAIProject/backend/logs/error.log`
3. **Test database connection**: Try accessing phpMyAdmin
4. **Test API directly**: Use browser to access API URLs

## Success Indicators

✅ **XAMPP Control Panel**: Apache and MySQL both show "Running"  
✅ **phpMyAdmin**: Can access and see `webapp_db` with 5 tables  
✅ **Backend API**: Returns JSON when accessing product endpoints  
✅ **Frontend**: Manager dashboard loads real products from database  
✅ **CRUD Operations**: Can add, edit, delete products and see changes persist  

Once you see all these working, your MySQL backend is fully operational! 🎉