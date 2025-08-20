<?php
/**
 * Product Model Unit Tests
 * 
 * Tests business logic without database dependencies
 */

use PHPUnit\Framework\TestCase;

// Include the Product model
require_once __DIR__ . '/../../backend/models/Product.php';
require_once __DIR__ . '/../../backend/models/BaseModel.php';
require_once __DIR__ . '/../../backend/config/config.php';

class ProductTest extends TestCase
{
    private $product;

    protected function setUp(): void
    {
        $this->product = new Product();
    }

    // ===== VALIDATION TESTS =====

    public function testValidateValidProduct()
    {
        $data = [
            'name' => 'Test Product',
            'description' => 'Valid product description',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ];

        $errors = $this->product->validate($data);
        $this->assertEmpty($errors, 'Valid product should have no validation errors');
    }

    public function testValidateRequiredName()
    {
        $data = [
            'description' => 'Test description',
            'product_type' => 'fixed_weight'
        ];

        $errors = $this->product->validate($data);
        $this->assertContains('Product name is required', $errors);

        // Test empty name
        $data['name'] = '';
        $errors = $this->product->validate($data);
        $this->assertContains('Product name is required', $errors);

        // Test whitespace-only name
        $data['name'] = '   ';
        $errors = $this->product->validate($data);
        $this->assertContains('Product name is required', $errors);
    }

    public function testValidateRequiredDescription()
    {
        $data = [
            'name' => 'Test Product',
            'product_type' => 'fixed_weight'
        ];

        $errors = $this->product->validate($data);
        $this->assertContains('Product description is required', $errors);

        // Test empty description
        $data['description'] = '';
        $errors = $this->product->validate($data);
        $this->assertContains('Product description is required', $errors);
    }

    public function testValidateRequiredProductType()
    {
        $data = [
            'name' => 'Test Product',
            'description' => 'Test description'
        ];

        $errors = $this->product->validate($data);
        $this->assertContains('Product type is required', $errors);

        // Test empty product type
        $data['product_type'] = '';
        $errors = $this->product->validate($data);
        $this->assertContains('Product type is required', $errors);
    }

    public function testValidateProductTypeValues()
    {
        $data = [
            'name' => 'Test Product',
            'description' => 'Test description',
            'product_type' => 'invalid_type'
        ];

        $errors = $this->product->validate($data);
        $this->assertContains('Product type must be either "fixed_weight" or "weighted"', $errors);

        // Test valid types
        $data['product_type'] = 'fixed_weight';
        $errors = $this->product->validate($data);
        $this->assertNotContains('Product type must be either "fixed_weight" or "weighted"', $errors);

        $data['product_type'] = 'weighted';
        $errors = $this->product->validate($data);
        $this->assertNotContains('Product type must be either "fixed_weight" or "weighted"', $errors);
    }

    public function testValidatePriceRules()
    {
        $baseData = [
            'name' => 'Test Product',
            'description' => 'Test description',
            'product_type' => 'fixed_weight'
        ];

        // Test negative price
        $data = array_merge($baseData, ['price' => -10.00]);
        $errors = $this->product->validate($data);
        $this->assertContains('Price cannot be negative', $errors);

        // Test invalid price format
        $data = array_merge($baseData, ['price' => 'invalid']);
        $errors = $this->product->validate($data);
        $this->assertContains('Price must be a valid number', $errors);

        // Test too many decimal places
        $data = array_merge($baseData, ['price' => '29.999']);
        $errors = $this->product->validate($data);
        $this->assertContains('Price can have maximum 2 decimal places', $errors);

        // Test extremely high price
        $data = array_merge($baseData, ['price' => 1000000.00]);
        $errors = $this->product->validate($data);
        $this->assertContains('Price cannot exceed $999,999.99', $errors);

        // Test valid prices
        $validPrices = [29.99, 0, 0.01, 999999.99, null, ''];
        foreach ($validPrices as $price) {
            $data = array_merge($baseData, ['price' => $price]);
            $errors = $this->product->validate($data);
            $priceErrors = array_filter($errors, function($error) {
                return strpos($error, 'Price') !== false;
            });
            $this->assertEmpty($priceErrors, "Price {$price} should be valid");
        }
    }

    public function testValidateFieldLengths()
    {
        $baseData = [
            'description' => 'Test description',
            'product_type' => 'fixed_weight'
        ];

        // Test name too long (over 255 characters)
        $longName = str_repeat('a', 256);
        $data = array_merge($baseData, ['name' => $longName]);
        $errors = $this->product->validate($data);
        $this->assertContains('Product name must be less than 255 characters', $errors);

        // Test valid name length
        $validName = str_repeat('a', 255);
        $data = array_merge($baseData, ['name' => $validName]);
        $errors = $this->product->validate($data);
        $this->assertNotContains('Product name must be less than 255 characters', $errors);

        // Test description too long (over 1000 characters)
        $longDescription = str_repeat('a', 1001);
        $data = [
            'name' => 'Test Product',
            'description' => $longDescription,
            'product_type' => 'fixed_weight'
        ];
        $errors = $this->product->validate($data);
        $this->assertContains('Product description must be less than 1000 characters', $errors);

        // Test valid description length
        $validDescription = str_repeat('a', 1000);
        $data['description'] = $validDescription;
        $errors = $this->product->validate($data);
        $this->assertNotContains('Product description must be less than 1000 characters', $errors);
    }

    public function testValidateUpdateMode()
    {
        // In update mode, fields are optional
        $data = ['name' => 'Updated Name'];
        $errors = $this->product->validate($data, true); // isUpdate = true
        $this->assertEmpty($errors, 'Update with partial data should be valid');

        // But validation rules still apply to provided fields
        $data = ['price' => -10];
        $errors = $this->product->validate($data, true);
        $this->assertContains('Price cannot be negative', $errors);
    }

    // ===== FORMATTING TESTS =====

    public function testFormatPrice()
    {
        // Test valid prices
        $this->assertEquals('$29.99', $this->product->formatPrice(29.99));
        $this->assertEquals('$30.00', $this->product->formatPrice(30));
        $this->assertEquals('$0.01', $this->product->formatPrice(0.01));
        $this->assertEquals('$0.00', $this->product->formatPrice(0));
        $this->assertEquals('$1,234.56', $this->product->formatPrice(1234.56));

        // Test null/empty values
        $this->assertEquals('N/A', $this->product->formatPrice(null));
        $this->assertEquals('N/A', $this->product->formatPrice(''));
        $this->assertEquals('N/A', $this->product->formatPrice('invalid'));
    }

    // ===== HELPER METHOD TESTS =====

    public function testFilterFillableFields()
    {
        // Use reflection to test protected method
        $reflection = new ReflectionClass($this->product);
        $method = $reflection->getMethod('filterFillable');
        $method->setAccessible(true);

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

        $filtered = $method->invoke($this->product, $input);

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

    // ===== EDGE CASES =====

    public function testValidateEmptyData()
    {
        $errors = $this->product->validate([]);
        
        // Should have errors for all required fields
        $this->assertContains('Product name is required', $errors);
        $this->assertContains('Product description is required', $errors);
        $this->assertContains('Product type is required', $errors);
    }

    public function testValidateSpecialCharacters()
    {
        $data = [
            'name' => 'Product with "quotes" & <tags>',
            'description' => 'Description with special chars: !@#$%^&*()',
            'product_type' => 'fixed_weight',
            'price' => 29.99
        ];

        $errors = $this->product->validate($data);
        $this->assertEmpty($errors, 'Special characters in text fields should be allowed');
    }

    public function testValidateUnicodeCharacters()
    {
        $data = [
            'name' => 'Produit français 中文产品 العربية',
            'description' => 'Unicode description with émojis 🚀 and symbols ©',
            'product_type' => 'weighted',
            'price' => 99.99
        ];

        $errors = $this->product->validate($data);
        $this->assertEmpty($errors, 'Unicode characters should be allowed');
    }
}
?>