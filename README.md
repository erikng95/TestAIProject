# My Web App

A modern web application built with JavaScript, PHP, and MySQL using separated frontend/backend architecture with MVC pattern.

## Features

- **Frontend**: Modern HTML5, CSS3, and vanilla JavaScript with SPA architecture
- **Backend**: PHP with RESTful API and MVC (Model-View-Controller) pattern
- **Database**: MySQL with prepared statements for security
- **Responsive Design**: Mobile-friendly interface
- **Security**: CORS headers, input sanitization, and comprehensive validation
- **Modular Architecture**: Separated concerns with clean code organization

## Project Structure

```
TestAIProject/
├── frontend/               # Frontend application
│   ├── index.html          # Main HTML file
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css   # Main stylesheet
│   │   └── js/
│   │       ├── config.js   # Frontend configuration
│   │       ├── api.js      # API service layer
│   │       └── app.js      # Main application logic
│   └── README.md           # Frontend documentation
├── backend/                # Backend API
│   ├── index.php           # Main entry point and router
│   ├── .htaccess           # Apache configuration
│   ├── config/
│   │   ├── config.php      # Application configuration
│   │   └── database.php    # Database connection
│   ├── core/
│   │   └── BaseController.php # Base controller class
│   ├── models/
│   │   ├── BaseModel.php   # Base model class
│   │   ├── Item.php        # Item model
│   │   └── Category.php    # Category model
│   ├── controllers/
│   │   ├── ItemsController.php # Items API controller
│   │   └── CategoriesController.php # Categories API controller
│   ├── logs/               # Application logs (auto-created)
│   └── README.md           # Backend documentation
├── database/
│   └── schema.sql          # Database schema and sample data
└── README.md               # This file
```

## Setup Instructions

### 1. Prerequisites

- **Web Server**: Apache or Nginx with PHP support
- **PHP**: Version 7.4 or higher with PDO MySQL extension
- **MySQL**: Version 5.7 or higher
- **Browser**: Modern web browser with JavaScript enabled

### 2. Database Setup

1. Create a MySQL database named `webapp_db`
2. Run the SQL script to create tables and sample data:

```sql
mysql -u root -p webapp_db < database/schema.sql
```

### 3. Backend Configuration

1. Update database credentials in `backend/config/database.php`:
   - Host: `localhost` (or your MySQL server)
   - Database: `webapp_db`
   - Username: Your MySQL username
   - Password: Your MySQL password

2. Set the environment in `backend/config/config.php` (development/production)

### 4. Frontend Configuration

Update the backend API URL in `frontend/assets/js/config.js`:

```javascript
const CONFIG = {
    API_BASE_URL: 'http://localhost:8000/backend', // Update this URL
    // ... other settings
};
```

### 5. Web Server Setup

#### Option A: Separate Servers (Recommended)
- **Frontend**: Serve from `http://localhost:3000` (any web server)
- **Backend**: Serve from `http://localhost:8000` (Apache/Nginx with PHP)

#### Option B: Single Server
Place both frontend and backend in your web server's document root:

```
/var/www/html/
├── frontend/
└── backend/
```

#### Apache Configuration:
Ensure mod_rewrite is enabled. The `.htaccess` files are already configured.

#### Nginx Configuration:
```nginx
# Frontend
location / {
    try_files $uri $uri/ /frontend/index.html;
}

# Backend API
location /backend/ {
    try_files $uri $uri/ /backend/index.php?$query_string;
}
```

### 6. Running the Application

1. **Start Backend**: Ensure your web server is running with PHP support
2. **Start Frontend**: Use a web server or development server
3. **Test**: Access the frontend and click "Load Items" to test API connection

## API Endpoints

### Items
- **GET /backend/items** - Get all items (with pagination, search, filtering)
- **GET /backend/items/{id}** - Get specific item
- **POST /backend/items** - Create new item
- **PUT /backend/items/{id}** - Update item
- **DELETE /backend/items/{id}** - Delete item

### Categories
- **GET /backend/categories** - Get all categories
- **GET /backend/categories/{id}** - Get specific category
- **POST /backend/categories** - Create new category
- **PUT /backend/categories/{id}** - Update category
- **DELETE /backend/categories/{id}** - Delete category

### Example Responses

**GET /backend/items**
```json
{
    "success": true,
    "message": "Items retrieved successfully",
    "data": {
        "items": [...],
        "pagination": {
            "current_page": 1,
            "page_size": 10,
            "total_count": 25,
            "total_pages": 3,
            "has_next": true,
            "has_previous": false
        }
    }
}
```

**POST /backend/items**
```json
{
    "title": "Item Title",
    "description": "Item Description",
    "category_id": 1
}
```

## Development

### Architecture Overview

This application follows a **separated frontend/backend architecture** with **MVC pattern**:

- **Frontend**: Single Page Application (SPA) with vanilla JavaScript
- **Backend**: RESTful API with PHP using MVC pattern
- **Database**: MySQL with proper normalization

### Adding New Features

#### Frontend
1. **UI Components**: Modify `frontend/assets/js/app.js` and `frontend/assets/css/style.css`
2. **API Integration**: Add new methods to `frontend/assets/js/api.js`
3. **Configuration**: Update `frontend/assets/js/config.js` as needed

#### Backend
1. **Models**: Create new model classes in `backend/models/` extending `BaseModel`
2. **Controllers**: Create new controller classes in `backend/controllers/` extending `BaseController`
3. **Routes**: Add routing logic in `backend/index.php` if needed

#### Database
1. **Schema**: Add new tables or modify existing ones in `database/schema.sql`
2. **Migrations**: Create migration scripts for production updates

### Security Considerations

- **SQL Injection Prevention**: All database queries use prepared statements
- **Input Validation**: Server-side validation and sanitization
- **CORS Configuration**: Properly configured cross-origin headers
- **Error Handling**: Comprehensive logging without exposing sensitive data
- **File Protection**: Sensitive files protected via .htaccess

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check database credentials in `api/config/database.php`
   - Ensure MySQL server is running
   - Verify database exists

2. **API Endpoints Not Working**
   - Check web server configuration
   - Ensure mod_rewrite is enabled (Apache)
   - Verify file permissions

3. **JavaScript Errors**
   - Check browser console for errors
   - Ensure all files are properly loaded
   - Verify API URLs are correct

## License

This project is open source and available under the [MIT License](LICENSE).