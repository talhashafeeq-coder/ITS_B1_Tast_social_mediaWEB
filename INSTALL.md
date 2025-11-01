# Installation Guide

## Quick Start

### 1. Setup Database

1. Open your browser
2. Navigate to: `http://localhost/hhs/config/setup_database.php`
3. This will create the database and tables automatically
4. You'll see a success message when done

### 2. Configure Database

Edit the file `config/database.php` if your MySQL settings are different:

```php
define('DB_HOST', 'localhost');  // Your database host
define('DB_USER', 'root');       // Your database username
define('DB_PASS', '');           // Your database password
define('DB_NAME', 'social_media'); // Database name
```

### 3. Access the Application

1. Go to: `http://localhost/hhs/auth/login.php`
2. Use the default credentials:
   - **Username:** admin
   - **Password:** password123
3. Or create a new account by clicking "Sign up"

## Troubleshooting

### Database Connection Error

- Make sure MySQL is running
- Check your database credentials in `config/database.php`
- Verify that the database `social_media` exists

### Cannot Access Pages

- Check that Apache/PHP server is running
- Verify file permissions (PHP should be able to read all files)
- Check if mod_rewrite is enabled for .htaccess

### Pages Not Loading

- Make sure you're using the correct URL path
- Check browser console for errors
- Verify PHP version is 7.4 or higher

## Common Issues

**Issue:** "Call to undefined function session_start()"
- **Solution:** Make sure session extension is enabled in PHP

**Issue:** "Access denied for user"
- **Solution:** Check database credentials in config/database.php

**Issue:** CSS not loading
- **Solution:** Check internet connection (Bootstrap is loaded from CDN)

## First Steps After Installation

1. Login with the admin account
2. Create a new post on the home page
3. Edit your profile information
4. Register a second user account
5. Send messages between accounts

## Need Help?

- Check the main README.md for detailed documentation
- Verify all requirements are installed
- Check PHP error logs for specific error messages

