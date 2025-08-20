# Backend API - My Web App

This is the backend API component of the web application, built with PHP using MVC (Model-View-Controller) architecture.

## Structure

```
backend/
├── index.php               # Main entry point and router
├── .htaccess               # Apache configuration
├── config/
│   ├── config.php          # Application configuration
│   └── database.php        # Database connection
├── core/
│   └── BaseController.php  # Base controller class
├── models/
│   ├── BaseModel.php       # Base model class
│   ├── Item.php            # Item model
│   └── Category.php        # Category model
├── controllers/
│   ├── ItemsController.php # Items API controller
│   └── CategoriesController.php # Categories API controller
├── logs/                   # Application logs (auto-created)
└── README.md               # This file
```

## Features

- **MVC Architecture**: Clean separation of concerns
- **RESTful API**: Standard HTTP methods and status codes
- **Database Abstraction**: PDO with prepared statements
- **Input Validation**: Server-side validation and sanitization
- **Error Handling**: Comprehensive error logging and responses
- **CORS Support**: Cross-origin resource sharing enabled
- **Security**: SQL injection prevention, input sanitization

## API Endpoints

### Items
- `GET /api/items` - Get all items (with pagination)
- `GET /api/items/{id}` - Get specific item
- `POST /api/items` - Create new item
- `PUT /api/items/{id}` - Update item
- `DELETE /api/items/{id}` - Delete item

### Categories
- `GET /api/categories` - Get all categories
- `GET /api/categories/{id}` - Get specific category
- `POST /api/categories` - Create new category
- `PUT /api/categories/{id}` - Update category
- `DELETE /api/categories/{id}` - Delete category

## Configuration

1. **Database**: Update credentials in `config/database.php`
2. **Environment**: Set APP_ENV in `config/config.php`
3. **Logging**: Logs are stored in `logs/` directory

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled
- PDO MySQL extension

## Installation

1. **Database Setup**: Run the SQL schema from `../database/schema.sql`
2. **Configuration**: Update database credentials
3. **Permissions**: Ensure logs directory is writable
4. **Web Server**: Configure document root or virtual host

## Development

### Adding New Endpoints

1. **Model**: Create model class extending `BaseModel`
2. **Controller**: Create controller class extending `BaseController`
3. **Routes**: Add routing logic in `index.php` if needed

### Error Handling

- All errors are logged to `logs/error.log` and `logs/app.log`
- API returns consistent JSON error responses
- HTTP status codes follow REST conventions

### Security

- All database queries use prepared statements
- Input data is sanitized and validated
- CORS headers are properly configured
- Sensitive files are protected via .htaccess

## Testing

Use tools like Postman, curl, or the frontend application to test endpoints:

```bash
# Get all items
curl -X GET http://localhost:8000/api/items

# Create new item
curl -X POST http://localhost:8000/api/items \
  -H "Content-Type: application/json" \
  -d '{"title":"Test Item","description":"Test Description"}'
```