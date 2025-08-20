# Products Testing Plan - What Tests We Actually Need

## 🎯 **Testing Strategy Overview**

Based on our discussion about avoiding unnecessary mocks and focusing on meaningful tests, here's what we should actually test for Products:

## 1. Backend Unit Tests (No Database)

### Product Model - Business Logic Tests (`tests/unit/ProductTest.php`)

#### **Validation Tests** ✅
```php
class ProductTest extends PHPUnit\Framework\TestCase {
    
    public function testValidateValidProduct() {
        $product = new Product();
        $data = [
            'name' => 'Test Product',
            'description' => 'Valid description',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ];
        
        $errors = $product->validate($data);
        $this->assertEmpty($errors);
    }
    
    public function testValidateRequiredFields() {
        $product = new Product();
        
        // Test missing name
        $errors = $product->validate(['description' => 'test', 'product_type' => 'fixed_weight']);
        $this->assertContains('Product name is required', $errors);
        
        // Test missing description
        $errors = $product->validate(['name' => 'test', 'product_type' => 'fixed_weight']);
        $this->assertContains('Product description is required', $errors);
        
        // Test missing product_type
        $errors = $product->validate(['name' => 'test', 'description' => 'test']);
        $this->assertContains('Product type is required', $errors);
    }
    
    public function testValidatePriceRules() {
        $product = new Product();
        
        // Test negative price
        $errors = $product->validate(['price' => -10.00]);
        $this->assertContains('Price cannot be negative', $errors);
        
        // Test invalid price format
        $errors = $product->validate(['price' => 'invalid']);
        $this->assertContains('Price must be a valid number', $errors);
        
        // Test too many decimal places
        $errors = $product->validate(['price' => '29.999']);
        $this->assertContains('Price can have maximum 2 decimal places', $errors);
        
        // Test valid prices
        $this->assertEmpty($product->validate(['price' => 29.99]));
        $this->assertEmpty($product->validate(['price' => 0]));
        $this->assertEmpty($product->validate(['price' => null])); // Optional
    }
    
    public function testValidateProductType() {
        $product = new Product();
        
        // Test invalid product type
        $errors = $product->validate(['product_type' => 'invalid_type']);
        $this->assertContains('Product type must be either "fixed_weight" or "weighted"', $errors);
        
        // Test valid product types
        $this->assertEmpty($product->validate(['product_type' => 'fixed_weight']));
        $this->assertEmpty($product->validate(['product_type' => 'weighted']));
    }
    
    public function testValidateFieldLengths() {
        $product = new Product();
        
        // Test name too long
        $longName = str_repeat('a', 256);
        $errors = $product->validate(['name' => $longName]);
        $this->assertContains('Product name must be less than 255 characters', $errors);
        
        // Test description too long
        $longDesc = str_repeat('a', 1001);
        $errors = $product->validate(['description' => $longDesc]);
        $this->assertContains('Product description must be less than 1000 characters', $errors);
    }
}
```

#### **Formatting Tests** ✅
```php
public function testFormatPrice() {
    $product = new Product();
    
    // Test various price formats
    $this->assertEquals('$29.99', $product->formatPrice(29.99));
    $this->assertEquals('$30.00', $product->formatPrice(30));
    $this->assertEquals('$0.01', $product->formatPrice(0.01));
    $this->assertEquals('$0.00', $product->formatPrice(0));
    
    // Test null/empty values
    $this->assertEquals('N/A', $product->formatPrice(null));
    $this->assertEquals('N/A', $product->formatPrice(''));
    $this->assertEquals('N/A', $product->formatPrice('invalid'));
}

public function testFilterFillableFields() {
    $product = new Product();
    $input = [
        'name' => 'Test Product',
        'description' => 'Test description',
        'product_type' => 'fixed_weight',
        'price' => 29.99,
        'category_id' => 1,
        'id' => 999,           // Should be filtered out
        'created_at' => 'now', // Should be filtered out
        'hacker_field' => 'bad' // Should be filtered out
    ];
    
    $filtered = $product->filterFillable($input);
    
    // Should include fillable fields
    $this->assertArrayHasKey('name', $filtered);
    $this->assertArrayHasKey('description', $filtered);
    $this->assertArrayHasKey('product_type', $filtered);
    $this->assertArrayHasKey('price', $filtered);
    $this->assertArrayHasKey('category_id', $filtered);
    
    // Should exclude non-fillable fields
    $this->assertArrayNotHasKey('id', $filtered);
    $this->assertArrayNotHasKey('created_at', $filtered);
    $this->assertArrayNotHasKey('hacker_field', $filtered);
}
```

### Controller Unit Tests - HTTP Logic (`tests/unit/ProductsControllerTest.php`)

#### **Request Validation Tests** ✅
```php
class ProductsControllerTest extends PHPUnit\Framework\TestCase {
    
    public function testCreateValidatesRequiredFields() {
        $controller = new ProductsController();
        
        // Mock empty request data
        $this->mockRequestData([]);
        
        ob_start();
        $controller->create();
        $output = ob_get_clean();
        
        $response = json_decode($output, true);
        
        $this->assertFalse($response['success']);
        $this->assertEquals('VALIDATION_ERROR', $response['error_code']);
        $this->assertStringContainsString('required', $response['message']);
    }
    
    public function testCreateSanitizesInput() {
        $controller = new ProductsController();
        
        // Mock request with potentially dangerous input
        $this->mockRequestData([
            'name' => '<script>alert("xss")</script>Product',
            'description' => 'Test & description',
            'product_type' => 'fixed_weight',
            'price' => '29.99'
        ]);
        
        // We'd need to verify the controller sanitizes this input
        // This test would check that sanitizeInput() is called
    }
    
    public function testIndexHandlesPaginationParams() {
        $controller = new ProductsController();
        
        // Mock pagination parameters
        $_GET['page'] = '2';
        $_GET['page_size'] = '5';
        
        // Test that controller processes these correctly
        list($page, $pageSize) = $controller->getPaginationParams();
        
        $this->assertEquals(2, $page);
        $this->assertEquals(5, $pageSize);
    }
    
    public function testIndexValidatesSortParameters() {
        $controller = new ProductsController();
        
        // Test valid sort parameters
        $_GET['sort_by'] = 'name';
        $_GET['sort_order'] = 'asc';
        
        // Test invalid sort parameters get defaulted
        $_GET['sort_by'] = 'invalid_field';
        $_GET['sort_order'] = 'invalid_order';
        
        // Controller should default to safe values
    }
}
```

## 2. Backend Integration Tests (Real Database)

### Database Operations Tests (`tests/integration/ProductsDatabaseTest.php`)

#### **CRUD Operations** ✅
```php
class ProductsDatabaseTest extends PHPUnit\Framework\TestCase {
    
    protected function setUp(): void {
        // Use real test database
        $this->setupTestDatabase();
        $this->cleanDatabase();
    }
    
    public function testCreateProduct() {
        $product = new Product();
        
        $data = [
            'name' => 'Integration Test Product',
            'description' => 'Test description',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ];
        
        $id = $product->create($data);
        
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
        
        // Verify it was actually saved
        $saved = $product->findById($id);
        $this->assertEquals('Integration Test Product', $saved['name']);
        $this->assertEquals(29.99, $saved['price']);
        $this->assertEquals('fixed_weight', $saved['product_type']);
    }
    
    public function testUpdateProduct() {
        $product = new Product();
        
        // Create a product first
        $id = $product->create([
            'name' => 'Original Name',
            'description' => 'Original description',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ]);
        
        // Update it
        $success = $product->update($id, [
            'name' => 'Updated Name',
            'price' => 39.99
        ]);
        
        $this->assertTrue($success);
        
        // Verify the update
        $updated = $product->findById($id);
        $this->assertEquals('Updated Name', $updated['name']);
        $this->assertEquals(39.99, $updated['price']);
        $this->assertEquals('Original description', $updated['description']); // Unchanged
    }
    
    public function testDeleteProduct() {
        $product = new Product();
        
        // Create a product
        $id = $product->create([
            'name' => 'To Be Deleted',
            'description' => 'Will be deleted',
            'product_type' => 'weighted'
        ]);
        
        // Delete it
        $success = $product->delete($id);
        $this->assertTrue($success);
        
        // Verify it's gone
        $deleted = $product->findById($id);
        $this->assertFalse($deleted);
    }
}
```

#### **Complex Query Tests** ✅
```php
public function testGetAllWithFilters() {
    $product = new Product();
    
    // Create test products
    $product->create(['name' => 'Widget A', 'product_type' => 'fixed_weight', 'price' => 29.99]);
    $product->create(['name' => 'Tool B', 'product_type' => 'weighted', 'price' => 39.99]);
    $product->create(['name' => 'Widget C', 'product_type' => 'fixed_weight', 'price' => 19.99]);
    
    // Test search filter
    $results = $product->getAllWithFilters(['search' => 'Widget']);
    $this->assertCount(2, $results);
    
    // Test type filter
    $results = $product->getAllWithFilters(['product_type' => 'fixed_weight']);
    $this->assertCount(2, $results);
    
    // Test combined filters
    $results = $product->getAllWithFilters([
        'search' => 'Widget',
        'product_type' => 'fixed_weight'
    ]);
    $this->assertCount(2, $results);
}

public function testGetStatistics() {
    $product = new Product();
    
    // Create test data
    $product->create(['name' => 'Product 1', 'product_type' => 'fixed_weight', 'price' => 29.99]);
    $product->create(['name' => 'Product 2', 'product_type' => 'weighted', 'price' => 39.99]);
    $product->create(['name' => 'Product 3', 'product_type' => 'fixed_weight', 'price' => 19.99]);
    
    $stats = $product->getStatistics();
    
    $this->assertEquals(3, $stats['total_products']);
    $this->assertEquals(2, $stats['fixed_weight_products']);
    $this->assertEquals(1, $stats['weighted_products']);
    $this->assertEquals(29.99, $stats['average_price']);
    $this->assertEquals(19.99, $stats['min_price']);
    $this->assertEquals(39.99, $stats['max_price']);
}

public function testDatabaseConstraints() {
    $product = new Product();
    
    // Test ENUM constraint
    $this->expectException(PDOException::class);
    $product->create([
        'name' => 'Test',
        'description' => 'Test',
        'product_type' => 'invalid_type' // Should fail
    ]);
    
    // Test price precision (DECIMAL(10,2))
    $id = $product->create([
        'name' => 'Precision Test',
        'description' => 'Test',
        'product_type' => 'fixed_weight',
        'price' => 29.999 // Should round to 29.99
    ]);
    
    $saved = $product->findById($id);
    $this->assertEquals(29.99, $saved['price']);
}
```

### API Integration Tests (`tests/integration/ProductsAPITest.php`)

#### **Full API Workflow Tests** ✅
```php
class ProductsAPITest extends PHPUnit\Framework\TestCase {
    
    public function testCompleteProductCRUDWorkflow() {
        // CREATE
        $createResponse = $this->makeAPICall('POST', '/products', [
            'name' => 'API Test Product',
            'description' => 'Created via API test',
            'product_type' => 'fixed_weight',
            'price' => 49.99
        ]);
        
        $this->assertTrue($createResponse['success']);
        $this->assertArrayHasKey('id', $createResponse['data']);
        $productId = $createResponse['data']['id'];
        
        // READ
        $readResponse = $this->makeAPICall('GET', "/products/{$productId}");
        $this->assertTrue($readResponse['success']);
        $this->assertEquals('API Test Product', $readResponse['data']['name']);
        
        // UPDATE
        $updateResponse = $this->makeAPICall('PUT', "/products/{$productId}", [
            'name' => 'Updated API Product',
            'price' => 59.99
        ]);
        $this->assertTrue($updateResponse['success']);
        
        // Verify update
        $verifyResponse = $this->makeAPICall('GET', "/products/{$productId}");
        $this->assertEquals('Updated API Product', $verifyResponse['data']['name']);
        $this->assertEquals(59.99, $verifyResponse['data']['price']);
        
        // DELETE
        $deleteResponse = $this->makeAPICall('DELETE', "/products/{$productId}");
        $this->assertTrue($deleteResponse['success']);
        
        // Verify deletion
        $notFoundResponse = $this->makeAPICall('GET', "/products/{$productId}");
        $this->assertFalse($notFoundResponse['success']);
        $this->assertEquals('PRODUCT_NOT_FOUND', $notFoundResponse['error_code']);
    }
    
    public function testAPIValidationErrors() {
        // Test missing required fields
        $response = $this->makeAPICall('POST', '/products', [
            'description' => 'Missing name and type'
        ]);
        
        $this->assertFalse($response['success']);
        $this->assertEquals('VALIDATION_ERROR', $response['error_code']);
        
        // Test invalid data
        $response = $this->makeAPICall('POST', '/products', [
            'name' => 'Test',
            'description' => 'Test',
            'product_type' => 'invalid',
            'price' => -10
        ]);
        
        $this->assertFalse($response['success']);
        $this->assertEquals('VALIDATION_ERROR', $response['error_code']);
    }
    
    public function testAPIFilteringAndPagination() {
        // Create test data
        $this->createTestProducts();
        
        // Test search
        $response = $this->makeAPICall('GET', '/products?search=Widget');
        $this->assertTrue($response['success']);
        $this->assertGreaterThan(0, count($response['data']['products']));
        
        // Test type filtering
        $response = $this->makeAPICall('GET', '/products?product_type=fixed_weight');
        $this->assertTrue($response['success']);
        
        // Test pagination
        $response = $this->makeAPICall('GET', '/products?page=1&page_size=2');
        $this->assertTrue($response['success']);
        $this->assertLessThanOrEqual(2, count($response['data']['products']));
        $this->assertArrayHasKey('pagination', $response['data']);
    }
}
```

## 3. Frontend Unit Tests (JavaScript)

### Manager App Tests (`tests/frontend/manager-app.test.js`)

#### **UI Logic Tests** ✅
```javascript
describe('ManagerApp Products', () => {
    let managerApp;
    
    beforeEach(() => {
        // Setup DOM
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
        
        // Mock API
        global.apiService = {
            getProducts: jest.fn(),
            createProduct: jest.fn(),
            getProductStats: jest.fn()
        };
        
        managerApp = new ManagerApp();
    });
    
    test('should display products in table format', () => {
        const mockProducts = [
            { id: 1, name: 'Product 1', product_type: 'fixed_weight', price: 29.99 },
            { id: 2, name: 'Product 2', product_type: 'weighted', price: 39.99 }
        ];
        
        managerApp.products = mockProducts;
        managerApp.displayProducts();
        
        const tableBody = document.getElementById('productsTableBody');
        expect(tableBody.children.length).toBe(2);
        expect(tableBody.innerHTML).toContain('Product 1');
        expect(tableBody.innerHTML).toContain('$29.99');
        expect(tableBody.innerHTML).toContain('fixed weight');
    });
    
    test('should handle form submission correctly', async () => {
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
            weightedProducts: 17
        };
        
        managerApp.updateStatsDisplay();
        
        expect(document.getElementById('totalProducts').textContent).toBe('42');
    });
    
    test('should format prices correctly', () => {
        expect(managerApp.formatPrice(29.99)).toBe('$29.99');
        expect(managerApp.formatPrice(null)).toBe('N/A');
        expect(managerApp.formatPrice('')).toBe('N/A');
    });
});
```

### User App Tests (`tests/frontend/user-app.test.js`)

#### **Search and Display Tests** ✅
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
        
        userApp = new WebApp();
    });
    
    test('should display products in card format', () => {
        const mockProducts = [
            { id: 1, name: 'Product 1', product_type: 'fixed_weight', price: 29.99 },
            { id: 2, name: 'Product 2', product_type: 'weighted', price: 39.99 }
        ];
        
        userApp.products = mockProducts;
        userApp.displayProducts();
        
        const grid = document.getElementById('productsGrid');
        expect(grid.children.length).toBe(2);
        expect(grid.innerHTML).toContain('product-card');
        expect(grid.innerHTML).toContain('Product 1');
        expect(grid.innerHTML).toContain('$29.99');
    });
    
    test('should handle search functionality', async () => {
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
            price: 29.99,
            product_type: 'fixed_weight',
            description: 'Test Description'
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

## 4. End-to-End Tests (Critical User Journeys)

### Manager Workflow (`tests/e2e/manager-products.test.js`)

#### **Complete Manager Journey** ✅
```javascript
describe('Manager Product Management E2E', () => {
    
    test('Manager can manage products end-to-end', async () => {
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
        await expect(page.locator('text=E2E Test Product')).toBeVisible();
        await expect(page.locator('text=$99.99')).toBeVisible();
        
        // 5. Delete product
        await page.click('button:has-text("Delete"):near(text="E2E Test Product")');
        await page.click('button:has-text("OK")');
        
        // 6. Verify product is gone
        await expect(page.locator('text=E2E Test Product')).not.toBeVisible();
    });
});
```

### User Workflow (`tests/e2e/user-products.test.js`)

#### **Complete User Journey** ✅
```javascript
describe('User Product Search E2E', () => {
    
    test('User can search and view products', async () => {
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
        
        // 4. Click on a product
        await page.click('.product-card:first-child');
        
        // 5. Verify product detail screen
        await expect(page.locator('#detailProductName')).toBeVisible();
        await expect(page.locator('#detailProductPrice')).toBeVisible();
        await expect(page.locator('#detailProductDescription')).toBeVisible();
        
        // 6. Go back to products
        await page.click('button:has-text("Back to Products")');
        await expect(page.locator('.products-grid')).toBeVisible();
    });
});
```

## 5. What We DON'T Need to Test

### ❌ **Avoid These Tests:**
- **Mocking PDO/Database** in unit tests - doesn't provide value
- **Testing framework code** - like testing that PDO works
- **Over-testing getters/setters** - simple property access
- **Testing external libraries** - like testing that MySQL works
- **Redundant integration tests** - if unit tests already cover the logic

### ❌ **Example of Bad Test:**
```php
// DON'T do this - testing PDO instead of our logic
public function testCreateCallsPDO() {
    $mockPdo = $this->createMock(PDO::class);
    $mockPdo->expects($this->once())->method('prepare');
    // This tests PDO, not our business logic!
}
```

## 6. Testing Priority Order

### **High Priority** 🔥
1. **Product validation** - Core business rules
2. **API CRUD operations** - Essential functionality  
3. **Manager table display** - Primary user interface
4. **User search functionality** - Core user feature

### **Medium Priority** 📋
5. **Statistics calculations** - Dashboard features
6. **Filtering and pagination** - User experience
7. **Error handling** - Edge cases
8. **Form validation** - Input safety

### **Low Priority** 📝
9. **Price formatting** - Display helpers
10. **Responsive design** - UI polish
11. **Performance tests** - Optimization
12. **Cross-browser compatibility** - Broad support

This focused testing plan gives us **meaningful coverage** without wasting time on unnecessary mocks or framework testing! 🎯