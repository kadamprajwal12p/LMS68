# License Management System - cPanel Deployment Guide

This guide explains how to deploy the License Management System to a cPanel hosting environment.

## Prerequisites

- cPanel hosting account at cybaemtech.net
- MySQL database access on cPanel
- FTP/File Manager access to upload files

## Deployment Steps

### Step 1: Database Configuration (CRITICAL SECURITY STEP)

⚠️ **SECURITY WARNING:** Before deploying to cPanel, you MUST update the database credentials in `api/db_config.php`

1. **DO NOT deploy the file as-is** - it contains placeholder credentials that will not work
2. Open `api/db_config.php` in your code editor
3. Update the following constants with your actual cPanel database credentials:

```php
define('DB_HOST', 'localhost');                           // Your cPanel database host (usually 'localhost')
define('DB_NAME', 'your_actual_database_name');          // ⚠️ CHANGE THIS
define('DB_USER', 'your_actual_database_user');          // ⚠️ CHANGE THIS  
define('DB_PASSWORD', 'your_actual_secure_password');    // ⚠️ CHANGE THIS
define('DB_PORT', '3306');                               // MySQL port (usually '3306')
```

**CRITICAL SECURITY PRACTICES:**
- ⛔ **NEVER** commit real database passwords to Git/version control
- ✅ Update credentials ONLY in your production deployment copy
- ✅ Use strong, unique passwords for production databases
- ✅ Keep a secure backup of your credentials (password manager)
- ✅ After deployment, set file permissions: `chmod 640 api/db_config.php`

### Step 2: Build the Frontend

Before uploading to cPanel, build the frontend application:

```bash
npm run build
```

This creates optimized production files in the `dist` folder.

### Step 3: Upload Files to cPanel

Upload the following files and folders to your cPanel hosting directory (`/License/`):

1. **Backend API Files:**
   - Upload the entire `api/` folder to `/License/api/`
   - This includes all PHP files and the `db_config.php` with your credentials

2. **Frontend Build Files:**
   - Upload contents of the `dist/` folder to `/License/`
   - This includes `index.html`, `assets/`, etc.

3. **Database Schema:**
   - Upload `database_schema.sql` (optional, for reference)

4. **Additional Files:**
   - Upload `uploads/` folder if you have invoice/bill uploads

### Step 4: Verify Database Connection

After uploading, verify the database connection:

1. Visit: `https://cybaemtech.net/License/api/test-api.php`
2. You should see a JSON response with `"success": true`
3. If you see errors, check:
   - Database credentials in `api/db_config.php`
   - Database exists and is accessible
   - MySQL server is running

Additional diagnostic endpoints:
- `https://cybaemtech.net/License/api/diagnose.php` - Full diagnostic info
- `https://cybaemtech.net/License/api/test_connection.php` - Connection test

### Step 5: Import Database Schema

If your database is empty, import the schema:

1. Log into cPanel → phpMyAdmin
2. Select your database (`cybaemtechnet_LMS_Project`)
3. Click "Import" tab
4. Choose `database_schema.sql` file
5. Click "Go" to import

### Step 6: Verify Frontend API Configuration

The frontend is already configured to automatically use the correct API URL:

- **Production URL:** `https://cybaemtech.net/License/api`
- The frontend detects the production environment automatically
- No additional configuration needed

### Step 7: Test the Application

1. Visit: `https://cybaemtech.net/License/`
2. Try logging in with default credentials:
   - Email: `admin@example.com`
   - Password: `admin123`
3. Verify all features work correctly

## File Structure on cPanel

Your cPanel directory should look like this:

```
/public_html/License/
├── index.html                 # Frontend entry point
├── assets/                    # Frontend compiled assets
│   ├── index-[hash].js
│   └── index-[hash].css
├── api/                       # Backend PHP API
│   ├── db_config.php         # Database configuration (UPDATE THIS!)
│   ├── login.php
│   ├── licenses.php
│   ├── currencies.php
│   ├── clients.php
│   ├── notification_settings.php
│   ├── notification_history.php
│   ├── validate-session.php
│   ├── test-api.php
│   ├── diagnose.php
│   ├── test_connection.php
│   ├── error_handler.php
│   ├── config/
│   │   └── database.php
│   └── utils/
│       ├── Auth.php
│       ├── PermissionHelper.php
│       └── Response.php
├── uploads/                   # Bill/invoice uploads
│   └── bills/
└── database_schema.sql        # Database schema (reference only)
```

## API Endpoints

All API endpoints are accessible at: `https://cybaemtech.net/License/api/`

Example endpoints:
- POST `/api/login` - User login
- GET `/api/licenses` - Get all licenses
- GET `/api/clients` - Get all clients
- GET `/api/currencies` - Get currency data
- GET `/api/notification_settings` - Get notification settings

## Troubleshooting

### Issue: Database Connection Failed

**Solution:** 
1. Verify credentials in `api/db_config.php`
2. Check database exists in cPanel → MySQL Databases
3. Ensure database user has proper privileges
4. Visit `/api/diagnose.php` for detailed error information

### Issue: API Returns 500 Error

**Solution:**
1. Check `api/db_config.php` has correct credentials
2. Ensure all required PHP extensions are installed (PDO, pdo_mysql)
3. Check cPanel error logs for detailed PHP errors
4. Visit `/api/test-api.php` to test basic functionality

### Issue: Frontend Shows Blank Page

**Solution:**
1. Ensure `dist/` contents are uploaded to `/License/`
2. Check `index.html` exists in the root `/License/` folder
3. Verify `.htaccess` doesn't block access
4. Check browser console for JavaScript errors

### Issue: API Calls Fail (CORS Errors)

**Solution:**
1. The API already includes CORS headers in `error_handler.php`
2. If issues persist, check cPanel → ModSecurity settings
3. Ensure `.htaccess` doesn't override CORS headers

## Security Best Practices

### Critical Security Steps

1. **Database Credentials:**
   - ⛔ **NEVER** commit `api/db_config.php` with real credentials to version control
   - ✅ Update credentials ONLY in your production deployment
   - ✅ Use strong, unique passwords for production databases
   - ✅ Set restrictive file permissions: `chmod 640 api/db_config.php`

2. **Remove or Secure Diagnostic Endpoints:**
   - ⚠️ **Before going live**, delete or password-protect these files:
     - `api/test-api.php` - Test endpoint
     - `api/diagnose.php` - Diagnostic information
     - `api/test_connection.php` - Connection tests
     - `api/debug.php` - Debug information
     - `api/test_currencies.php` - Currency test
   - These files expose database connection information
   - Either delete them or use `.htaccess` to password-protect the `/api/` folder

3. **Additional Security:**
   - ✅ Keep regular backups of your database
   - ✅ Update credentials if they are ever compromised
   - ✅ Monitor cPanel access logs for suspicious activity
   - ✅ Use HTTPS (SSL certificate) for all connections
   - ✅ Change default admin password (`admin123`) immediately after first login

## Updating the Application

To update an existing deployment:

1. Build new frontend: `npm run build`
2. Upload new `dist/` contents to `/License/`
3. Upload updated `api/` files (be careful not to overwrite `db_config.php` if credentials differ)
4. Test thoroughly after updates

## Support

For issues or questions:
- Check diagnostic endpoints: `/api/diagnose.php`, `/api/test-api.php`
- Review cPanel error logs
- Contact hosting support if database/server issues persist

---

**Last Updated:** November 24, 2025
