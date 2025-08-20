# Adding Price Field - Complete Guide

## Overview: Adding a "Price" Field to Products

We want to add a price field that:
- Stores monetary values with 2 decimal places
- Validates that it's a proper price format
- Shows in the frontend table and forms
- Handles currency formatting

## Step 1: Database Layer (MySQL)

### File: `database/add_price_field.sql`
```sql
-- Add price column to products table
ALTER TABLE products 
ADD COLUMN price DECIMAL(10,2) DEFAULT NULL 
AFTER product_type;

-- Add index for price-based queries (optional but recommended)
CREATE INDEX idx_products_price ON products(price);

-- Update existing products with sample prices (optional)
UPDATE products SET price = 
    CASE 
        WHEN id % 5 = 0 THEN 99.99
        WHEN id % 4 = 0 THEN 149.50
        WHEN id % 3 = 0 THEN 79.95
        WHEN id % 2 = 0 THEN 199.00
        ELSE 49.99
    END;
```

**Why DECIMAL(10,2)?**
- `10` = Total digits (allows up to $99,999,999.99)
- `2` = Decimal places (always 2 for currency)
- `DECIMAL` = Exact precision (no floating point errors)

## Step 2: Backend Model Layer

### File: `backend/models/Product.php`

#### 2.1 Update Fillable Fields
```php
class Product extends BaseModel {
    protected $table = 'products';
    // ADD price to fillable fields
    protected $fillable = ['name', 'description', 'product_type', 'price', 'category_id'];
```

#### 2.2 Add Price Validation
```php
public function validate($data, $isUpdate = false) {
    $errors = [];
    
    // ... existing validations (name, description, product_type)
    
    // NEW: Price validation
    if (!$isUpdate || isset($data['price'])) {
        if (isset($data['price']) && $data['price'] !== null && $data['price'] !== '') {
            // Check if price is numeric
            if (!is_numeric($data['price'])) {
                $errors[] = 'Price must be a valid number';
            } else {
                $price = floatval($data['price']);
                
                // Check if price is positive
                if ($price < 0) {
                    $errors[] = 'Price cannot be negative';
                }
                
                // Check if price is reasonable (optional business rule)
                if ($price > 999999.99) {
                    $errors[] = 'Price cannot exceed $999,999.99';
                }
                
                // Check decimal places
                if (strpos($data['price'], '.') !== false) {
                    $decimals = strlen(substr(strrchr($data['price'], "."), 1));
                    if ($decimals > 2) {
                        $errors[] = 'Price can have maximum 2 decimal places';
                    }
                }
            }
        }
        // Note: Price is optional (can be NULL), so no required validation
    }
    
    // ... rest of existing validations
    
    return $errors;
}
```

#### 2.3 Add Price Formatting Helper
```php
/**
 * Format price for display
 */
public function formatPrice($price) {
    if ($price === null || $price === '') {
        return 'N/A';
    }
    return '$' . number_format($price, 2);
}

/**
 * Get products with formatted prices
 */
public function getAllWithFormattedPrices($filters = [], $limit = null, $offset = null, $orderBy = null) {
    $products = $this->getAllWithFilters($filters, $limit, $offset, $orderBy);
    
    // Add formatted price to each product
    foreach ($products as &$product) {
        $product['formatted_price'] = $this->formatPrice($product['price']);
    }
    
    return $products;
}
```

#### 2.4 Update Statistics Method
```php
public function getStatistics() {
    $stats = [];
    
    // ... existing statistics
    
    // NEW: Price statistics
    $sql = "SELECT 
                AVG(price) as avg_price,
                MIN(price) as min_price, 
                MAX(price) as max_price,
                COUNT(price) as priced_products
            FROM {$this->table} 
            WHERE price IS NOT NULL";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    $priceStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats['average_price'] = $priceStats['avg_price'] ? round($priceStats['avg_price'], 2) : 0;
    $stats['min_price'] = $priceStats['min_price'] ? round($priceStats['min_price'], 2) : 0;
    $stats['max_price'] = $priceStats['max_price'] ? round($priceStats['max_price'], 2) : 0;
    $stats['priced_products'] = (int)$priceStats['priced_products'];
    
    return $stats;
}
```

## Step 3: Backend Controller Layer

### File: `backend/controllers/ProductsController.php`

#### 3.1 Update Create Method (already handles validation)
```php
public function create() {
    // ... existing code
    
    // The validation happens automatically in $this->productModel->validate($data)
    // No changes needed here - the model validation will catch price errors
    
    // ... rest of method
}
```

#### 3.2 Update Response Formatting (optional)
```php
public function index() {
    // ... existing code to get products
    
    // Optional: Add formatted prices to response
    foreach ($products as &$product) {
        if (isset($product['price'])) {
            $product['formatted_price'] = $product['price'] ? '$' . number_format($product['price'], 2) : 'N/A';
        }
    }
    
    $this->sendSuccessResponse([
        'products' => $products,
        'pagination' => $pagination,
        // ... rest of response
    ], 'Products retrieved successfully');
}
```

## Step 4: Frontend Form Layer

### File: `frontend/manager-dashboard.html`

#### 4.1 Add Price Field to Form
```html
<!-- In the Add Product form section -->
<form id="addProductForm" class="product-form">
    <div class="form-row">
        <div class="form-group">
            <label for="productName">Product Name:</label>
            <input type="text" id="productName" name="name" required>
        </div>
        <div class="form-group">
            <label for="productType">Product Type:</label>
            <select id="productType" name="product_type" required>
                <option value="">Select Type</option>
                <option value="fixed_weight">Fixed Weight</option>
                <option value="weighted">Weighted</option>
            </select>
        </div>
    </div>
    
    <!-- NEW: Price field -->
    <div class="form-row">
        <div class="form-group">
            <label for="productPrice">Price:</label>
            <div class="price-input-container">
                <span class="currency-symbol">$</span>
                <input type="number" 
                       id="productPrice" 
                       name="price" 
                       step="0.01" 
                       min="0" 
                       max="999999.99"
                       placeholder="0.00">
            </div>
            <small class="field-help">Enter price with up to 2 decimal places (optional)</small>
        </div>
        <div class="form-group">
            <!-- Keep existing category field here -->
        </div>
    </div>
    
    <!-- Rest of form stays the same -->
</form>
```

## Step 5: Frontend CSS Styling

### File: `frontend/assets/css/manager.css`

#### 5.1 Add Price Input Styling
```css
/* Price input styling */
.price-input-container {
    position: relative;
    display: flex;
    align-items: center;
}

.currency-symbol {
    position: absolute;
    left: 10px;
    color: #666;
    font-weight: bold;
    z-index: 1;
}

.price-input-container input {
    padding-left: 25px;
}

.field-help {
    color: #666;
    font-size: 0.8rem;
    margin-top: 5px;
    display: block;
}

/* Price display in table */
.price-cell {
    text-align: right;
    font-weight: 600;
    color: #27ae60;
}

.price-cell.no-price {
    color: #999;
    font-style: italic;
}
```

## Step 6: Frontend Table Display

### File: `frontend/manager-dashboard.html`

#### 6.1 Add Price Column to Table
```html
<table id="productsTable" class="products-table">
    <thead>
        <tr>
            <th class="sortable" data-column="id">Product ID</th>
            <th class="sortable" data-column="name">Name</th>
            <th class="sortable" data-column="description">Description</th>
            <th class="sortable" data-column="product_type">Product Type</th>
            <!-- NEW: Price column -->
            <th class="sortable" data-column="price">Price</th>
            <th class="sortable" data-column="created_at">Created</th>
            <th>Actions</th>
        </tr>
    </thead>
    <!-- Table body will be populated by JavaScript -->
</table>
```

## Step 7: Frontend JavaScript Logic

### File: `frontend/assets/js/manager-app.js`

#### 7.1 Update Form Handling
```javascript
async handleAddProduct(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    const productData = {
        name: formData.get('name'),
        description: formData.get('description'),
        product_type: formData.get('product_type'),
        // NEW: Add price field
        price: formData.get('price') || null  // Convert empty string to null
    };

    // Optional: Client-side price validation
    if (productData.price !== null) {
        const price = parseFloat(productData.price);
        if (isNaN(price) || price < 0) {
            this.showNotification('Please enter a valid price', 'error');
            return;
        }
    }

    // ... rest of method stays the same
}
```

#### 7.2 Update Table Display
```javascript
displayProducts() {
    const tbody = document.getElementById('productsTableBody');
    if (!tbody) return;

    if (!this.products || this.products.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="loading-row">No products found</td></tr>`;
        return;
    }

    const html = this.products.map(product => `
        <tr data-product-id="${product.id}">
            <td><strong>#${product.id}</strong></td>
            <td>${this.escapeHtml(product.name)}</td>
            <td>${this.escapeHtml(product.description)}</td>
            <td>
                <span class="product-type-badge ${product.product_type.replace('_', '-')}">
                    ${product.product_type.replace('_', ' ')}
                </span>
            </td>
            <!-- NEW: Price column -->
            <td class="price-cell ${product.price ? '' : 'no-price'}">
                ${this.formatPrice(product.price)}
            </td>
            <td>${this.formatDate(product.created_at)}</td>
            <td>
                <div class="table-actions">
                    <button class="btn btn-sm btn-primary" onclick="managerApp.editProduct(${product.id})">Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="managerApp.deleteProduct(${product.id})">Delete</button>
                </div>
            </td>
        </tr>
    `).join('');

    tbody.innerHTML = html;
}
```

#### 7.3 Add Price Formatting Helper
```javascript
formatPrice(price) {
    if (price === null || price === undefined || price === '') {
        return 'N/A';
    }
    
    const numPrice = parseFloat(price);
    if (isNaN(numPrice)) {
        return 'N/A';
    }
    
    return '$' + numPrice.toFixed(2);
}
```

#### 7.4 Update Statistics Display
```javascript
updateStatsDisplay() {
    const elements = {
        totalProducts: document.getElementById('totalProducts'),
        fixedWeightProducts: document.getElementById('fixedWeightProducts'),
        weightedProducts: document.getElementById('weightedProducts'),
        recentProducts: document.getElementById('recentProducts'),
        // NEW: Add price statistics elements if you add them to HTML
        averagePrice: document.getElementById('averagePrice'),
        summaryTotal: document.getElementById('summaryTotal'),
        summaryFixed: document.getElementById('summaryFixed'),
        summaryWeighted: document.getElementById('summaryWeighted')
    };

    Object.keys(elements).forEach(key => {
        if (elements[key] && this.stats[key] !== undefined) {
            // Format price statistics
            if (key.includes('Price') || key.includes('price')) {
                elements[key].textContent = this.formatPrice(this.stats[key]);
            } else {
                elements[key].textContent = this.stats[key];
            }
        }
    });
}
```

## Step 8: Testing the Implementation

### 8.1 Database Test
```sql
-- Run this to test the database change
SELECT id, name, price, product_type FROM products LIMIT 5;
```

### 8.2 Backend API Test
```bash
# Test creating product with price
curl -X POST "http://localhost/testAI/backend/products" \
  -H "Content-Type: application/json" \
  -d '{"name":"Test Product","description":"Test","product_type":"fixed_weight","price":"29.99"}'

# Test invalid price
curl -X POST "http://localhost/testAI/backend/products" \
  -H "Content-Type: application/json" \
  -d '{"name":"Test Product","description":"Test","product_type":"fixed_weight","price":"invalid"}'
```

### 8.3 Frontend Test
1. **Add Product**: Try adding product with price `29.99`
2. **Validation Test**: Try adding product with price `29.999` (should fail)
3. **Negative Price**: Try adding product with price `-10` (should fail)
4. **Table Display**: Check that prices show correctly in the table
5. **Sorting**: Test sorting by price column

## Summary: Files Modified

### Database
- ✅ `database/add_price_field.sql` - Add price column

### Backend
- ✅ `backend/models/Product.php` - Add price to fillable, validation, formatting
- ✅ `backend/controllers/ProductsController.php` - Optional response formatting

### Frontend
- ✅ `frontend/manager-dashboard.html` - Add price field to form and table
- ✅ `frontend/assets/css/manager.css` - Price input and display styling  
- ✅ `frontend/assets/js/manager-app.js` - Form handling, display, formatting

## Validation Flow

```
User Input → Frontend Validation → API Call → Backend Validation → Database Storage
     ↓              ↓                  ↓              ↓                    ↓
  "29.99"    Client checks      JSON sent     Server validates    DECIMAL(10,2)
             number format      to backend    format & business   stored in MySQL
                                              rules
```

**Key Validation Points:**
1. **HTML5**: `type="number" step="0.01"` - Browser validation
2. **JavaScript**: Client-side format checking
3. **PHP Model**: Server-side business rule validation  
4. **MySQL**: Database type constraint (DECIMAL)

This multi-layer validation ensures data integrity at every level! 🚀