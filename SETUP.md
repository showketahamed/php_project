# Quick Setup Guide - FlowDesk

## Step-by-Step Installation

### 1. Database Setup

```bash
# Login to MySQL
mysql -u root -p

# Create database and import schema
source database/schema.sql

# Or use command line:
mysql -u root -p < database/schema.sql
```

### 2. Configure Database Connection

Edit `config/database.php`:

```php
private $host = 'localhost';
private $db_name = 'flowdesk';
private $username = 'root';
private $password = 'your_password_here';
```

### 3. Web Server Configuration

#### For Apache:
- Place files in `htdocs/flowdesk/` or `www/flowdesk/`
- Ensure mod_rewrite is enabled
- Access via: `http://localhost/flowdesk/`

#### For Nginx:
- Configure document root to project directory
- Ensure PHP-FPM is configured

### 4. Default Login Credentials

**Super Admin:**
- Username: `superadmin`
- Password: `admin123`

**⚠️ IMPORTANT:** Change this password immediately after first login!

### 5. Test Installation

1. Open browser: `http://localhost/flowdesk/`
2. Login with superadmin credentials
3. Create a test project
4. Create a test task
5. Verify Kanban board works

## Common Issues

### Issue: "Database connection failed"
**Solution:** Check database credentials in `config/database.php`

### Issue: "Session not working"
**Solution:** Check PHP session directory permissions

### Issue: "404 errors on API calls"
**Solution:** Check `.htaccess` is present and mod_rewrite is enabled

### Issue: "CORS errors"
**Solution:** Check API headers in `config/config.php`

## Next Steps

1. Create additional user accounts
2. Set up projects
3. Assign tasks to team members
4. Configure reward/punishment rules (optional)

## Support

Refer to `README.md` for detailed documentation.

