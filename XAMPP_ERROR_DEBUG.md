# XAMPP Error Debugging Guide

## Step 1: Check XAMPP Error Logs

The Internal Server Error means Apache can't execute PHP properly. Let's find out why:

### Check Apache Error Log

1. **Open XAMPP Control Panel**
2. **Click "Logs" button** next to Apache
3. **Look for recent errors** (they'll be timestamped)
4. **Look for lines mentioning your file** or PHP errors

**Common error messages you might see:**
- `PHP Fatal error: ...`
- `Module not found: ...`
- `Permission denied: ...`
- `Syntax error: ...`

### Alternative: Check Error Log File Directly

**Navigate to your XAMPP installation folder** (usually `C:\xampp\`) and check:
- `C:\xampp\apache\logs\error.log`
- `C:\xampp\php\logs\php_error_log`

## Step 2: Test PHP Installation

### Create Ultra-Simple PHP Test

Create this file: `TestAIProject/ultra_simple.php`

```php
<?php
phpinfo();
?>
```

**Try accessing**: `http://localhost/TestAIProject/ultra_simple.php`

**What should happen:**
- ✅ Shows PHP configuration page = PHP works
- ❌ Downloads the file = PHP not enabled in Apache
- ❌ Internal Server Error = PHP configuration issue

## Step 3: Check XAMPP PHP Module

1. **In XAMPP Control Panel**, click **"Config"** next to Apache
2. **Select "httpd.conf"**
3. **Search for "php"** (Ctrl+F)
4. **Make sure these lines exist and are NOT commented out** (no # at start):

```apache
LoadModule php_module "C:/xampp/php/php8apache2_4.dll"
AddHandler application/x-httpd-php .php
PHPIniDir "C:/xampp/php"
```

## Step 4: Restart Apache

After any changes:
1. **Stop Apache** in XAMPP Control Panel
2. **Wait 5 seconds**
3. **Start Apache** again
4. **Test the ultra_simple.php file**

## Step 5: Check File Permissions

**Make sure your files aren't blocked:**

1. **Right-click on TestAIProject folder**
2. **Properties → Security**
3. **Make sure "Everyone" or "Users" has Read & Execute permissions**

## Step 6: Alternative Test Location

**Try putting a test file directly in htdocs root:**

Create: `C:\xampp\htdocs\test.php`
```php
<?php
echo "PHP works in root!";
?>
```

**Access**: `http://localhost/test.php`

**If this works but your project doesn't**, it's a folder-specific issue.

## Common Solutions

### Solution 1: Restart XAMPP Completely
1. **Stop all services** in XAMPP Control Panel
2. **Close XAMPP Control Panel**
3. **Reopen XAMPP Control Panel as Administrator**
4. **Start Apache and MySQL**

### Solution 2: Check PHP Version Compatibility
- Our code requires **PHP 7.4+**
- Check your XAMPP PHP version in Control Panel
- If it's older, update XAMPP

### Solution 3: Disable Antivirus Temporarily
- Some antivirus software blocks PHP execution
- Try temporarily disabling it and test

### Solution 4: Check Windows Path
- Make sure no spaces or special characters in folder path
- Try moving project closer to root: `C:\xampp\htdocs\TestAI\`

## Quick Diagnostic Commands

**Test these URLs and tell me the results:**

1. `http://localhost/` - XAMPP dashboard
2. `http://localhost/TestAIProject/ultra_simple.php` - PHP info page
3. `http://localhost/test.php` - Simple test in root
4. Check XAMPP error logs for specific error messages

**The error log will tell us exactly what's wrong!** 🔍