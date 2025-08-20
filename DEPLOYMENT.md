# Deployment Guide

This guide covers deploying the separated frontend/backend web application to production.

## Production Architecture

```
Production Server
├── Frontend (Static Files)
│   ├── Served by: Nginx/Apache
│   ├── Domain: https://myapp.com
│   └── Files: HTML, CSS, JS
└── Backend (API)
    ├── Served by: Apache/Nginx + PHP-FPM
    ├── Domain: https://api.myapp.com
    └── Files: PHP API endpoints
```

## Deployment Options

### Option 1: Separate Domains (Recommended)

**Frontend**: `https://myapp.com`
**Backend**: `https://api.myapp.com`

### Option 2: Subdirectory

**Frontend**: `https://myapp.com/`
**Backend**: `https://myapp.com/api/`

### Option 3: Separate Servers

**Frontend**: CDN or static hosting (Netlify, Vercel)
**Backend**: VPS or cloud hosting (DigitalOcean, AWS)

## Step-by-Step Deployment

### 1. Prepare Production Environment

#### Server Requirements
- **OS**: Ubuntu 20.04+ or CentOS 8+
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: 7.4+ with extensions: pdo, pdo_mysql, json
- **MySQL**: 5.7+ or MariaDB 10.3+
- **SSL Certificate**: Let's Encrypt or commercial

#### Install Dependencies
```bash
# Ubuntu/Debian
sudo apt update
sudo apt install apache2 php php-mysql php-json mysql-server

# CentOS/RHEL
sudo yum install httpd php php-mysqlnd php-json mariadb-server
```

### 2. Database Setup

```bash
# Create database and user
mysql -u root -p
```

```sql
CREATE DATABASE webapp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'webapp_user'@'localhost' IDENTIFIED BY 'secure_password_here';
GRANT ALL PRIVILEGES ON webapp_db.* TO 'webapp_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import schema
mysql -u webapp_user -p webapp_db < database/schema.sql
```

### 3. Backend Deployment

#### Upload Files
```bash
# Upload backend files to server
scp -r backend/ user@server:/var/www/api/
```

#### Configure Database
```php
// backend/config/database.php
private $host = "localhost";
private $db_name = "webapp_db";
private $username = "webapp_user";
private $password = "secure_password_here";
```

#### Set Environment
```php
// backend/config/config.php
define('APP_ENV', 'production');
```

#### Set Permissions
```bash
sudo chown -R www-data:www-data /var/www/api/
sudo chmod -R 755 /var/www/api/
sudo chmod -R 777 /var/www/api/logs/
```

#### Apache Virtual Host
```apache
<VirtualHost *:443>
    ServerName api.myapp.com
    DocumentRoot /var/www/api
    
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    
    <Directory /var/www/api>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/api_error.log
    CustomLog ${APACHE_LOG_DIR}/api_access.log combined
</VirtualHost>
```

#### Nginx Configuration
```nginx
server {
    listen 443 ssl;
    server_name api.myapp.com;
    root /var/www/api;
    index index.php;
    
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    access_log /var/log/nginx/api_access.log;
    error_log /var/log/nginx/api_error.log;
}
```

### 4. Frontend Deployment

#### Update Configuration
```javascript
// frontend/assets/js/config.js
const CONFIG = {
    API_BASE_URL: 'https://api.myapp.com', // Production API URL
    APP: {
        DEBUG: false // Disable debug in production
    }
};
```

#### Optimize Assets (Optional)
```bash
# Minify CSS and JavaScript
npm install -g clean-css-cli uglify-js

# Minify CSS
cleancss -o frontend/assets/css/style.min.css frontend/assets/css/style.css

# Minify JavaScript
uglifyjs frontend/assets/js/*.js -o frontend/assets/js/app.min.js
```

#### Upload Frontend
```bash
# Upload frontend files
scp -r frontend/ user@server:/var/www/html/
```

#### Apache Virtual Host
```apache
<VirtualHost *:443>
    ServerName myapp.com
    DocumentRoot /var/www/html/frontend
    
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    
    <Directory /var/www/html/frontend>
        AllowOverride All
        Require all granted
        
        # SPA routing
        RewriteEngine On
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule . /index.html [L]
    </Directory>
    
    # Security headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    
    ErrorLog ${APACHE_LOG_DIR}/frontend_error.log
    CustomLog ${APACHE_LOG_DIR}/frontend_access.log combined
</VirtualHost>
```

### 5. Security Hardening

#### SSL/TLS Configuration
```bash
# Install Let's Encrypt
sudo apt install certbot python3-certbot-apache

# Get SSL certificate
sudo certbot --apache -d myapp.com -d api.myapp.com
```

#### Firewall Configuration
```bash
# Configure UFW
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

#### Database Security
```sql
# Remove test database and anonymous users
mysql_secure_installation
```

### 6. Monitoring and Maintenance

#### Log Monitoring
```bash
# Monitor application logs
tail -f /var/www/api/logs/app.log
tail -f /var/www/api/logs/error.log

# Monitor web server logs
tail -f /var/log/apache2/api_error.log
tail -f /var/log/nginx/api_error.log
```

#### Backup Strategy
```bash
# Database backup script
#!/bin/bash
mysqldump -u webapp_user -p webapp_db > backup_$(date +%Y%m%d_%H%M%S).sql

# File backup
tar -czf app_backup_$(date +%Y%m%d_%H%M%S).tar.gz /var/www/
```

#### Performance Optimization
```apache
# Enable compression
LoadModule deflate_module modules/mod_deflate.so
<Location />
    SetOutputFilter DEFLATE
</Location>

# Enable caching
LoadModule expires_module modules/mod_expires.so
<Directory "/var/www/html/frontend/assets">
    ExpiresActive On
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
</Directory>
```

## Troubleshooting

### Common Issues

1. **CORS Errors**: Check API CORS headers and frontend URL configuration
2. **Database Connection**: Verify credentials and MySQL service status
3. **File Permissions**: Ensure proper ownership and permissions
4. **SSL Issues**: Verify certificate installation and configuration

### Health Checks

```bash
# Test API endpoint
curl -X GET https://api.myapp.com/items

# Check database connection
mysql -u webapp_user -p webapp_db -e "SELECT 1"

# Verify web server status
sudo systemctl status apache2
sudo systemctl status nginx
```