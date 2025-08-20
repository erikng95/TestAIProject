# Testing Strategy for Products System

## Overview: Multi-Layer Testing Architecture

Our Products system spans multiple layers and user roles, requiring comprehensive testing:

```
Frontend (Manager) ←→ Frontend (User) ←→ Backend API ←→ Database
     ↓                      ↓              ↓           ↓
  Unit Tests           Unit Tests      Unit Tests   Schema Tests
     ↓                      ↓              ↓           ↓
Integration Tests    Integration Tests  API Tests   Data Tests
     ↓                      ↓              ↓           ↓
         End-to-End Tests (Cross-Role) ←→ System Tests
```

## 1. Database Layer Tests

### Schema Tests
```sql
-- Test: products table structure
DESCRIBE products;
-- Verify: id, name, description, product_type, price, category_id, timestamps

-- Test: data constraints
INSERT INTO products (name, description, product_type, price) 
VALUES ('Test', 'Test desc', 'invalid_type', -10.00);
-- Should fail: invalid product_type and negative price

-- Test: foreign key constraints
INSERT INTO products (name, description, product_type, category_id) 
VALUES ('Test', 'Test desc', 'fixed_weight', 999);
-- Should fail: invalid category_id
```

### Data Integrity Tests
```sql
-- Test: price precision
INSERT INTO products (name, description, product_type, price) 
VALUES ('Test', 'Test desc', 'fixed_weight', 99.999);
-- Should round to 99.99

-- Test: ENUM constraints
INSERT INTO products (product_type) VALUES ('invalid');
-- Should fail

-- Test: NULL handling
INSERT INTO products (name, description, product_type, price) 
VALUES ('Test', 'Test desc', 'fixed_weight', NULL);
-- Should succeed (price is optional)
```

## 2. Backend Unit Tests (PHP)

### Model Tests (`tests/models/ProductTest.php`)
```php
<?php
class ProductTest extends PHPUnit\Framework\TestCase {
    
    public function testValidateValidProduct() {
        $product = new Product();
        $data = [
            'name' => 'Test Product',
            'description' => 'Test description',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ];
        
        $errors = $product->validate($data);
        $this->assertEmpty($errors);
    }
    
    public function testValidateInvalidPrice() {
        $product = new Product();
        $data = [
            'name' => 'Test Product',
            'description' => 'Test description',
            'product_type' => 'fixed_weight',
            'price' => -10.00
        ];
        
        $errors = $product->validate($data);
        $this->assertContains('Price cannot be negative', $errors);
    }
    
    public function testValidateInvalidProductType() {
        $product = new Product();
        $data = [
            'name' => 'Test Product',
            'description' => 'Test description',
            'product_type' => 'invalid_type',
            'price' => 29.99
        ];
        
        $errors = $product->validate($data);
        $this->assertContains('Product type must be either "fixed_weight" or "weighted"', $errors);
    }
    
    public function testFormatPrice() {
        $product = new Product();
        
        $this->assertEquals('$29.99', $product->formatPrice(29.99));
        $this->assertEquals('$0.00', $product->formatPrice(0));
        $this->assertEquals('N/A', $product->formatPrice(null));
    }
    
    public function testGetStatistics() {
        // Mock database with test data
        $product = new Product();
        $stats = $product->getStatistics();
        
        $this->assertArrayHasKey('total_products', $stats);
        $this->assertArrayHasKey('fixed_weight_products', $stats);
        $this->assertArrayHasKey('weighted_products', $stats);
        $this->assertIsInt($stats['total_products']);
    }
}
?>
```

### Controller Tests (`tests/controllers/ProductsControllerTest.php`)
```php
<?php
class ProductsControllerTest extends PHPUnit\Framework\TestCase {
    
    public function testIndexReturnsProducts() {
        $controller = new ProductsController();
        
        // Mock request
        $_GET['page'] = 1;
        $_GET['page_size'] = 10;
        
        ob_start();
        $controller->index();
        $output = ob_get_clean();
        
        $response = json_decode($output, true);
        
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('products', $response['data']);
        $this->assertArrayHasKey('pagination', $response['data']);
    }
    
    public function testCreateValidProduct() {
        $controller = new ProductsController();
        
        // Mock POST data
        $input = json_encode([
            'name' => 'Test Product',
            'description' => 'Test description',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ]);
        
        // Mock php://input
        $this->mockInput($input);
        
        ob_start();
        $controller->create();
        $output = ob_get_clean();
        
        $response = json_decode($output, true);
        
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('id', $response['data']);
    }
    
    public function testCreateInvalidProduct() {
        $controller = new ProductsController();
        
        // Mock invalid POST data
        $input = json_encode([
            'name' => '', // Invalid: empty name
            'description' => 'Test description',
            'product_type' => 'fixed_weight'
        ]);
        
        $this->mockInput($input);
        
        ob_start();
        $controller->create();
        $output = ob_get_clean();
        
        $response = json_decode($output, true);
        
        $this->assertFalse($response['success']);
        $this->assertEquals('VALIDATION_ERROR', $response['error_code']);
    }
}
?>
```

## 3. Backend Integration Tests

### API Integration Tests (`tests/integration/ProductsAPITest.php`)
```php
<?php
class ProductsAPITest extends PHPUnit\Framework\TestCase {
    
    public function testFullProductCRUDFlow() {
        // Test Create
        $createData = [
            'name' => 'Integration Test Product',
            'description' => 'Test description',
            'product_type' => 'fixed_weight',
            'price' => 49.99
        ];
        
        $response = $this->makeAPICall('POST', '/products', $createData);
        $this->assertTrue($response['success']);
        $productId = $response['data']['id'];
        
        // Test Read
        $response = $this->makeAPICall('GET', "/products/{$productId}");
        $this->assertTrue($response['success']);
        $this->assertEquals('Integration Test Product', $response['data']['name']);
        
        // Test Update
        $updateData = ['name' => 'Updated Product Name'];
        $response = $this->makeAPICall('PUT', "/products/{$productId}", $updateData);
        $this->assertTrue($response['success']);
        
        // Test Delete
        $response = $this->makeAPICall('DELETE', "/products/{$productId}");
        $this->assertTrue($response['success']);
        
        // Verify deletion
        $response = $this->makeAPICall('GET', "/products/{$productId}");
        $this->assertFalse($response['success']);
        $this->assertEquals('PRODUCT_NOT_FOUND', $response['error_code']);
    }
    
    public function testProductsWithFiltering() {
        // Test search
        $response = $this->makeAPICall('GET', '/products?search=widget');
        $this->assertTrue($response['success']);
        
        // Test type filtering
        $response = $this->makeAPICall('GET', '/products?product_type=fixed_weight');
        $this->assertTrue($response['success']);
        
        // Test pagination
        $response = $this->makeAPICall('GET', '/products?page=1&page_size=5');
        $this->assertTrue($response['success']);
        $this->assertLessThanOrEqual(5, count($response['data']['products']));
    }
    
    private function makeAPICall($method, $endpoint, $data = null) {
        // Implementation to make actual HTTP calls to API
        // Returns decoded JSON response
    }
}
?>
```

## 4. Frontend Unit Tests (JavaScript)

### Manager App Tests (`tests/frontend/manager-app.test.js`)
```javascript
describe('ManagerApp', () => {
    let managerApp;
    
    beforeEach(() => {
        // Mock DOM elements
        document.body.innerHTML = `
            <div id="productsTableBody"></div>
            <div id="totalProducts"></div>
            <form id="addProductForm">
                <input name="name" value="Test Product">
                <input name="description" value="Test Description">
                <select name="product_type"><option value="fixed_weight" selected></select>
                <input name="price" value="29.99">
            </form>
        `;
        
        // Mock API service
        global.apiService = {
            getProducts: jest.fn(),
            createProduct: jest.fn(),
            deleteProduct: jest.fn(),
            getProductStats: jest.fn()
        };
        
        managerApp = new ManagerApp();
    });
    
    test('should display products in table format', async () => {
        const mockProducts = [
            { id: 1, name: 'Product 1', description: 'Desc 1', product_type: 'fixed_weight', price: 29.99 },
            { id: 2, name: 'Product 2', description: 'Desc 2', product_type: 'weighted', price: 39.99 }
        ];
        
        managerApp.products = mockProducts;
        managerApp.displayProducts();
        
        const tableBody = document.getElementById('productsTableBody');
        expect(tableBody.children.length).toBe(2);
        expect(tableBody.innerHTML).toContain('Product 1');
        expect(tableBody.innerHTML).toContain('$29.99');
    });
    
    test('should handle add product form submission', async () => {
        apiService.createProduct.mockResolvedValue({
            success: true,
            data: { id: 123 }
        });
        
        const form = document.getElementById('addProductForm');
        const event = new Event('submit');
        
        await managerApp.handleAddProduct(event);
        
        expect(apiService.createProduct).toHaveBeenCalledWith({
            name: 'Test Product',
            description: 'Test Description',
            product_type: 'fixed_weight',
            price: '29.99'
        });
    });
    
    test('should update statistics display', () => {
        managerApp.stats = {
            totalProducts: 42,
            fixedWeightProducts: 25,
            weightedProducts: 17,
            recentProducts: 8
        };
        
        managerApp.updateStatsDisplay();
        
        expect(document.getElementById('totalProducts').textContent).toBe('42');
    });
    
    test('should format price correctly', () => {
        expect(managerApp.formatPrice(29.99)).toBe('$29.99');
        expect(managerApp.formatPrice(null)).toBe('N/A');
        expect(managerApp.formatPrice('')).toBe('N/A');
    });
});
```

### User App Tests (`tests/frontend/user-app.test.js`)
```javascript
describe('UserApp Products', () => {
    let userApp;
    
    beforeEach(() => {
        document.body.innerHTML = `
            <div id="productsGrid"></div>
            <input id="productSearchInput">
            <select id="productTypeFilterUser"></select>
            <div id="detailProductName"></div>
            <div id="detailProductPrice"></div>
        `;
        
        global.apiService = {
            getProducts: jest.fn(),
            getProduct: jest.fn()
        };
        
        userApp = new WebApp(); // User uses WebApp class
    });
    
    test('should display products in card format', () => {
        const mockProducts = [
            { id: 1, name: 'Product 1', description: 'Desc 1', product_type: 'fixed_weight', price: 29.99 },
            { id: 2, name: 'Product 2', description: 'Desc 2', product_type: 'weighted', price: 39.99 }
        ];
        
        userApp.products = mockProducts;
        userApp.displayProducts();
        
        const grid = document.getElementById('productsGrid');
        expect(grid.children.length).toBe(2);
        expect(grid.innerHTML).toContain('product-card');
        expect(grid.innerHTML).toContain('Product 1');
        expect(grid.innerHTML).toContain('$29.99');
    });
    
    test('should search products', async () => {
        apiService.getProducts.mockResolvedValue({
            success: true,
            data: {
                products: [{ id: 1, name: 'Widget', description: 'Test widget' }],
                pagination: { total_count: 1 }
            }
        });
        
        document.getElementById('productSearchInput').value = 'widget';
        
        await userApp.searchProducts();
        
        expect(apiService.getProducts).toHaveBeenCalledWith({
            page: 1,
            page_size: 12,
            search: 'widget'
        });
    });
    
    test('should load product details', async () => {
        const mockProduct = {
            id: 1,
            name: 'Test Product',
            description: 'Test Description',
            product_type: 'fixed_weight',
            price: 29.99,
            category_name: 'Electronics',
            created_at: '2024-01-01T00:00:00Z',
            updated_at: '2024-01-01T00:00:00Z'
        };
        
        apiService.getProduct.mockResolvedValue({
            success: true,
            data: mockProduct
        });
        
        await userApp.loadProductDetail(1);
        
        expect(document.getElementById('detailProductName').textContent).toBe('Test Product');
        expect(document.getElementById('detailProductPrice').textContent).toBe('$29.99');
    });
});
```

## 5. Cross-Role Integration Tests

### Role-Based Access Tests (`tests/integration/role-access.test.js`)
```javascript
describe('Role-Based Product Access', () => {
    
    test('Manager can perform CRUD operations', async () => {
        // Login as manager
        await authService.login('manager', 'manager');
        
        // Should be able to create products
        const createResponse = await apiService.createProduct({
            name: 'Manager Product',
            description: 'Created by manager',
            product_type: 'fixed_weight',
            price: 99.99
        });
        expect(createResponse.success).toBe(true);
        
        // Should be able to delete products
        const deleteResponse = await apiService.deleteProduct(createResponse.data.id);
        expect(deleteResponse.success).toBe(true);
    });
    
    test('User can only view products', async () => {
        // Login as user
        await authService.login('user', 'user');
        
        // Should be able to view products
        const viewResponse = await apiService.getProducts();
        expect(viewResponse.success).toBe(true);
        
        // Should NOT be able to create products (if we had role-based API protection)
        // This would require backend role validation
    });
    
    test('Different UI experiences for different roles', () => {
        // Manager UI should have table with edit/delete buttons
        const managerApp = new ManagerApp();
        managerApp.products = [{ id: 1, name: 'Test', product_type: 'fixed_weight' }];
        managerApp.displayProducts();
        
        const managerTable = document.querySelector('.products-table');
        expect(managerTable.innerHTML).toContain('Edit');
        expect(managerTable.innerHTML).toContain('Delete');
        
        // User UI should have cards with view-only
        const userApp = new WebApp();
        userApp.products = [{ id: 1, name: 'Test', product_type: 'fixed_weight' }];
        userApp.displayProducts();
        
        const userGrid = document.querySelector('.products-grid');
        expect(userGrid.innerHTML).toContain('product-card');
        expect(userGrid.innerHTML).not.toContain('Edit');
        expect(userGrid.innerHTML).not.toContain('Delete');
    });
});
```

## 6. End-to-End Tests (E2E)

### Full User Journey Tests (`tests/e2e/product-workflows.test.js`)
```javascript
// Using Playwright or Cypress
describe('Product Management E2E Tests', () => {
    
    test('Manager complete product lifecycle', async () => {
        // 1. Login as manager
        await page.goto('http://localhost/testAI/frontend/login.html');
        await page.fill('#username', 'manager');
        await page.fill('#password', 'manager');
        await page.click('button[type="submit"]');
        
        // 2. Navigate to products
        await page.click('a[href="#products"]');
        await page.waitForSelector('#productsTable');
        
        // 3. Add new product
        await page.click('a[href="#add-product"]');
        await page.fill('#productName', 'E2E Test Product');
        await page.fill('#productDescription', 'Created during E2E test');
        await page.selectOption('#productType', 'fixed_weight');
        await page.fill('#productPrice', '99.99');
        await page.click('button[type="submit"]');
        
        // 4. Verify product appears in table
        await page.click('a[href="#products"]');
        await page.click('#loadProductsBtn');
        await expect(page.locator('text=E2E Test Product')).toBeVisible();
        
        // 5. Edit product
        await page.click('button:has-text("Edit"):near(text="E2E Test Product")');
        // ... edit workflow
        
        // 6. Delete product
        await page.click('button:has-text("Delete"):near(text="E2E Test Product")');
        await page.click('button:has-text("OK")'); // Confirm dialog
        
        // 7. Verify product is gone
        await expect(page.locator('text=E2E Test Product')).not.toBeVisible();
    });
    
    test('User product search and view workflow', async () => {
        // 1. Login as user
        await page.goto('http://localhost/testAI/frontend/login.html');
        await page.fill('#username', 'user');
        await page.fill('#password', 'user');
        await page.click('button[type="submit"]');
        
        // 2. Navigate to products
        await page.click('a[href="#products"]');
        
        // 3. Search for products
        await page.fill('#productSearchInput', 'widget');
        await page.click('#searchProductsBtn');
        await page.waitForSelector('.product-card');
        
        // 4. Click on a product card
        await page.click('.product-card:first-child');
        
        // 5. Verify product detail screen
        await expect(page.locator('#detailProductName')).toBeVisible();
        await expect(page.locator('#detailProductPrice')).toBeVisible();
        await expect(page.locator('#detailProductDescription')).toBeVisible();
        
        // 6. Go back to products
        await page.click('button:has-text("Back to Products")');
        await expect(page.locator('.products-grid')).toBeVisible();
    });
    
    test('Cross-role data consistency', async () => {
        // 1. Manager adds product
        await loginAsManager();
        const productName = `Consistency Test ${Date.now()}`;
        await addProduct(productName, 'Test description', 'fixed_weight', 49.99);
        
        // 2. User should see the same product
        await loginAsUser();
        await searchProducts(productName);
        await expect(page.locator(`text=${productName}`)).toBeVisible();
        
        // 3. Manager deletes product
        await loginAsManager();
        await deleteProduct(productName);
        
        // 4. User should no longer see the product
        await loginAsUser();
        await searchProducts(productName);
        await expect(page.locator(`text=${productName}`)).not.toBeVisible();
    });
});
```

### Performance Tests (`tests/e2e/performance.test.js`)
```javascript
describe('Product Performance Tests', () => {
    
    test('Products page loads within acceptable time', async () => {
        const startTime = Date.now();
        
        await page.goto('http://localhost/testAI/frontend/login.html');
        await loginAsManager();
        await page.click('a[href="#products"]');
        await page.waitForSelector('#productsTable');
        
        const loadTime = Date.now() - startTime;
        expect(loadTime).toBeLessThan(3000); // Should load within 3 seconds
    });
    
    test('Large dataset pagination performance', async () => {
        await loginAsManager();
        await page.goto('http://localhost/testAI/frontend/manager-dashboard.html#products');
        
        // Test pagination with large dataset
        const startTime = Date.now();
        await page.click('#loadProductsBtn');
        await page.waitForSelector('.products-table tbody tr');
        
        const loadTime = Date.now() - startTime;
        expect(loadTime).toBeLessThan(2000); // Pagination should be fast
    });
    
    test('Search performance with various queries', async () => {
        await loginAsUser();
        await page.goto('http://localhost/testAI/frontend/user-dashboard.html#products');
        
        const searchQueries = ['widget', 'tool', 'component', 'system'];
        
        for (const query of searchQueries) {
            const startTime = Date.now();
            
            await page.fill('#productSearchInput', query);
            await page.click('#searchProductsBtn');
            await page.waitForSelector('.product-card, .search-prompt');
            
            const searchTime = Date.now() - startTime;
            expect(searchTime).toBeLessThan(1500); // Search should be fast
        }
    });
});
```

## 7. Testing Setup and Configuration

### PHP Testing Setup (`phpunit.xml`)
```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="tests/bootstrap.php"
         colors="true"
         convertErrorsToExceptions="true"
         convertNoticesToExceptions="true"
         convertWarningsToExceptions="true"
         processIsolation="false"
         stopOnFailure="false">
    
    <testsuites>
        <testsuite name="Unit Tests">
            <directory>tests/unit</directory>
        </testsuite>
        <testsuite name="Integration Tests">
            <directory>tests/integration</directory>
        </testsuite>
    </testsuites>
    
    <filter>
        <whitelist>
            <directory suffix=".php">backend/</directory>
            <exclude>
                <directory>backend/logs</directory>
                <directory>backend/config</directory>
            </exclude>
        </whitelist>
    </filter>
</phpunit>
```

### JavaScript Testing Setup (`jest.config.js`)
```javascript
module.exports = {
    testEnvironment: 'jsdom',
    setupFilesAfterEnv: ['<rootDir>/tests/setup.js'],
    testMatch: [
        '<rootDir>/tests/frontend/**/*.test.js'
    ],
    collectCoverageFrom: [
        'frontend/assets/js/**/*.js',
        '!frontend/assets/js/config.js'
    ],
    coverageDirectory: 'coverage',
    coverageReporters: ['text', 'lcov', 'html']
};
```

### E2E Testing Setup (`playwright.config.js`)
```javascript
module.exports = {
    testDir: './tests/e2e',
    timeout: 30000,
    retries: 2,
    use: {
        baseURL: 'http://localhost/testAI/frontend',
        headless: true,
        screenshot: 'only-on-failure',
        video: 'retain-on-failure'
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] }
        },
        {
            name: 'firefox',
            use: { ...devices['Desktop Firefox'] }
        },
        {
            name: 'webkit',
            use: { ...devices['Desktop Safari'] }
        }
    ]
};
```

## 8. Test Data Management

### Test Database Setup (`tests/database/test_data.sql`)
```sql
-- Create test database
CREATE DATABASE IF NOT EXISTS webapp_test_db;
USE webapp_test_db;

-- Copy production schema
SOURCE ../database/schema.sql;

-- Insert test data
INSERT INTO product_categories (name, description) VALUES
('Test Electronics', 'Test electronic devices'),
('Test Tools', 'Test tools and equipment');

INSERT INTO products (name, description, product_type, price, category_id) VALUES
('Test Widget A', 'Test widget for automated testing', 'fixed_weight', 29.99, 1),
('Test Tool B', 'Test tool for integration testing', 'weighted', 49.99, 2),
('Test Component C', 'Test component for unit testing', 'fixed_weight', 19.99, 1);
```

### Test Data Factory (`tests/factories/ProductFactory.php`)
```php
<?php
class ProductFactory {
    
    public static function create($overrides = []) {
        $defaults = [
            'name' => 'Test Product ' . uniqid(),
            'description' => 'Test product description',
            'product_type' => 'fixed_weight',
            'price' => 29.99,
            'category_id' => 1
        ];
        
        $data = array_merge($defaults, $overrides);
        
        $product = new Product();
        $id = $product->create($data);
        
        return $product->findById($id);
    }
    
    public static function createMany($count, $overrides = []) {
        $products = [];
        for ($i = 0; $i < $count; $i++) {
            $products[] = self::create($overrides);
        }
        return $products;
    }
}
?>
```

## 9. Continuous Integration Pipeline

### GitHub Actions Workflow (`.github/workflows/test.yml`)
```yaml
name: Product System Tests

on: [push, pull_request]

jobs:
  backend-tests:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: webapp_test_db
        options: --health-cmd="mysqladmin ping" --health-interval=10s
    
    steps:
      - uses: actions/checkout@v2
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.0'
          extensions: pdo, pdo_mysql
      
      - name: Install dependencies
        run: composer install
      
      - name: Setup test database
        run: mysql -h127.0.0.1 -uroot -proot webapp_test_db < tests/database/test_data.sql
      
      - name: Run PHPUnit tests
        run: vendor/bin/phpunit
  
  frontend-tests:
    runs-on: ubuntu-latest
    
    steps:
      - uses: actions/checkout@v2
      
      - name: Setup Node.js
        uses: actions/setup-node@v2
        with:
          node-version: '16'
      
      - name: Install dependencies
        run: npm install
      
      - name: Run Jest tests
        run: npm test
      
      - name: Run E2E tests
        run: npx playwright test
```

## 10. Testing Commands and Scripts

### Package.json Scripts
```json
{
  "scripts": {
    "test": "jest",
    "test:watch": "jest --watch",
    "test:coverage": "jest --coverage",
    "test:e2e": "playwright test",
    "test:e2e:headed": "playwright test --headed",
    "test:all": "npm test && npm run test:e2e"
  }
}
```

### Composer Scripts (`composer.json`)
```json
{
  "scripts": {
    "test": "phpunit",
    "test:unit": "phpunit tests/unit",
    "test:integration": "phpunit tests/integration",
    "test:coverage": "phpunit --coverage-html coverage"
  }
}
```

This comprehensive testing strategy ensures quality across all layers and user roles of the Products system!