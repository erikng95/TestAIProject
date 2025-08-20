# Setup Instructions for Products Backend

## Database Setup

1. **Create the database tables** by running the updated schema:

```sql
-- Run this in your MySQL database
source TestAIProject/database/schema.sql
```

2. **Verify the tables were created**:

```sql
SHOW TABLES;
-- Should show: categories, items, products, product_categories, users

DESCRIBE products;
-- Should show the products table structure
```

## Backend Configuration

1. **Update database credentials** in `backend/config/database.php`:

```php
private $host = "localhost";
private $db_name = "webapp_db";  // Make sure this matches your database name
private $username = "root";      // Your MySQL username
private $password = "";          // Your MySQL password
```

2. **Test the backend API** by accessing:

```
GET http://localhost:8000/backend/products
GET http://localhost:8000/backend/products/stats
```

## Frontend Configuration

1. **Update API URL** in `frontend/assets/js/config.js`:

```javascript
const CONFIG = {
    API_BASE_URL: 'http://localhost:8000/backend', // Update to your backend URL
    // ... other settings
};
```

## Testing the Complete Flow

1. **Start your web server** (Apache/Nginx with PHP)
2. **Access the frontend**: `http://localhost:3000/frontend/login.html`
3. **Login as Manager**: Use `manager` / `manager`
4. **Click Products tab**: Should automatically load real data from MySQL
5. **Test CRUD operations**:
   - Add a new product
   - Edit existing products
   - Delete products
   - Use search and filters

## API Endpoints Available

### Products
- `GET /backend/products` - Get all products (with pagination, search, filters)
- `GET /backend/products/{id}` - Get specific product
- `POST /backend/products` - Create new product
- `PUT /backend/products/{id}` - Update product
- `DELETE /backend/products/{id}` - Delete product
- `GET /backend/products/stats` - Get product statistics

### Sample API Calls

```bash
# Get all products
curl -X GET "http://localhost:8000/backend/products"

# Get products with filters
curl -X GET "http://localhost:8000/backend/products?search=widget&product_type=fixed_weight&page=1&page_size=10"

# Create new product
curl -X POST "http://localhost:8000/backend/products" \
  -H "Content-Type: application/json" \
  -d '{"name":"Test Product","description":"Test Description","product_type":"fixed_weight"}'

# Get statistics
curl -X GET "http://localhost:8000/backend/products/stats"
```

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check credentials in `backend/config/database.php`
   - Ensure MySQL is running
   - Verify database exists

2. **API Returns 404**
   - Check web server configuration
   - Ensure mod_rewrite is enabled (Apache)
   - Verify `.htaccess` file is in backend directory

3. **CORS Errors**
   - Check that backend is running on correct port
   - Verify API_BASE_URL in frontend config
   - Ensure CORS headers are set in backend

4. **No Products Showing**
   - Check browser console for JavaScript errors
   - Verify API calls are reaching backend
   - Check database has sample data

### Debug Steps

1. **Check backend logs**: `backend/logs/app.log` and `backend/logs/error.log`
2. **Test API directly**: Use curl or Postman to test endpoints
3. **Check browser console**: Look for JavaScript errors or failed API calls
4. **Verify database**: Check that tables exist and contain data

## Sample Data

The schema includes 15 sample products with different types and categories. You can add more or modify existing ones through the Manager dashboard or directly in the database.