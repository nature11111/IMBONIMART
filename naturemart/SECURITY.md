# Security Implementation Quick Reference

## Environment Variables (.env)

All sensitive configuration is now managed via `.env` file:

```env
# Core App Settings
APP_ENV=production                    # development|production
APP_DEBUG=false                       # true=show errors, false=log only
BASE_URL=https://imbonimart.rw       # Must be HTTPS in production

# Database Credentials
DB_HOST=localhost
DB_USER=imboni_app                   # Limited privilege user (not root)
DB_PASS=YourSecurePassword123!@#    # Strong password
DB_NAME=imbonimart

# Payment Integration
MOMO_ENV=production                   # sandbox|production
MOMO_SUBSCRIPTION_KEY=xxx
MOMO_API_USER=xxx
MOMO_API_KEY=xxx

# File Upload
UPLOAD_MAX_SIZE=5242880              # 5MB in bytes
```

**Important**: 
- ✅ `.env` is in `.gitignore` - NEVER commit it
- ✅ Use `.env.example` as template for new environments
- ✅ Permissions should be `chmod 640 .env`

---

## Logger System Usage

The `Logger` class provides centralized logging:

```php
// Log errors
Logger::error('Something failed', ['details' => 'value']);

// Log user activities
Logger::activity('user@email.com', 'product_purchased', ['product_id' => 5]);

// Log payments
Logger::payment('ORDER-123', 'success', ['amount' => 50000, 'gateway' => 'momo']);

// Log security events
Logger::security('Failed login attempt', ['ip' => '192.168.1.1', 'email' => 'user@test.com']);
```

**Log Files** (auto-created in `/logs/`):
- `php-errors.log` - PHP errors
- `error.log` - Application errors
- `activity.log` - User actions
- `payment.log` - Payment transactions
- `security.log` - Security events

---

## File Upload Validation

### Validation Function
```php
// Usage in controllers
$error = validate_upload($_FILES['image']);
if ($error) {
    $errors[] = $error;
}
```

### What's Validated
✅ File size (max 5MB, configurable)
✅ File extension (jpg, jpeg, png, webp only)
✅ MIME type (actual content, not extension)
✅ Prevents double extensions

### Security Note
- Uploads go to `uploads/products/`
- `.htaccess` prevents PHP execution in uploads/
- Filenames are randomized: `prod_[timestamp]_[random].jpg`

---

## API Authentication

### Protected Endpoints
- `POST /api/cart.php` - Requires login
- `POST /api/wishlist.php` - Requires login

### Authentication Check
```php
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
```

---

## SSL/TLS Configuration

### Automatic HTTPS Redirect
The `.htaccess` file automatically:
- Redirects `http://` to `https://`
- Works with load balancers (`X-Forwarded-Proto`)
- 301 permanent redirect

### Required for Production
1. Obtain SSL certificate (Let's Encrypt recommended)
2. Install certificate on web server
3. Configure vhost to use certificate
4. Verify: `https://www.ssllabs.com/`

### Verification Command
```bash
curl -I https://imbonimart.rw
# Should show 200 OK and security headers
```

---

## Admin Panel Security

### Default Setup
- Email: `admin@imbonimart.rw`
- Password: `admin123` (shown after setup)

### REQUIRED: Change Password Immediately
1. Login to `https://imbonimart.rw/admin/`
2. Click Settings
3. Change password to strong value
4. Use format: `MinLength12!WithSymbols`

### Session Security
- Sessions use HTTPOnly cookies (can't be stolen via JavaScript)
- Secure flag set (only sent over HTTPS in production)
- SameSite protection (prevents CSRF)
- 1-hour timeout (configurable via SESSION_TIMEOUT)

---

## Setup Script Protection

### What Changed
The `setup.php` script:
- ✅ Only runs in development (`APP_ENV=development`)
- ✅ Returns 404 error in production
- ✅ Can safely remain in repository
- ✅ No risk of accidental re-initialization

### Testing Setup Script
```bash
# In development (APP_ENV=development):
curl http://localhost/imboni/setup.php  # Works

# In production (APP_ENV=production):
curl https://imbonimart.rw/setup.php     # Returns 404
```

---

## Database User Management

### Production Database User (NOT ROOT)

**Create User** (one-time setup):
```sql
-- Create user with strong password
CREATE USER 'imboni_app'@'localhost' IDENTIFIED BY 'YourPassword123!@#';

-- Grant LIMITED permissions (only what's needed)
GRANT SELECT, INSERT, UPDATE, DELETE ON imbonimart.* TO 'imboni_app'@'localhost';

-- Apply changes
FLUSH PRIVILEGES;
```

**Why Limited User?**
- ✅ If password is compromised, attacker has limited access
- ✅ Prevents accidental schema changes
- ✅ Follows principle of least privilege
- ✅ Industry best practice

**Verification**:
```bash
mysql -u imboni_app -p -e "SELECT VERSION();"
# Enter password when prompted
```

---

## Error Handling in Production

### Debug Mode OFF
When `APP_DEBUG=false`:
- ✅ Stack traces NOT shown to users
- ✅ Errors logged to `logs/php-errors.log`
- ✅ Generic message shown to user
- ✅ No sensitive information exposed

### Example Error Messages
```
❌ Bad (shows path):
Fatal error: Class 'Database' not found in /var/www/imbonimart/config/database.php:15

✅ Good (generic):
Database Connection Error. Please contact support.
```

---

## MoMo Payment Security

### SSL/TLS Verification
```php
// BEFORE (INSECURE)
CURLOPT_SSL_VERIFYPEER => false,  // MITM attack risk!

// AFTER (SECURE)
CURLOPT_SSL_VERIFYPEER => true,   // Verify certificate
CURLOPT_SSL_VERIFYHOST => 2,      // Verify hostname
```

### Credentials Management
```php
// BEFORE: In admin settings (accessible if hacked)
$key = get_setting('momo_subscription_key', '');

// AFTER: In .env (not accessible without server access)
$key = $_ENV['MOMO_SUBSCRIPTION_KEY'];
```

---

## Security Headers Explained

### Headers Set by .htaccess
```
X-Content-Type-Options: nosniff
  → Prevents MIME sniffing attacks

X-Frame-Options: SAMEORIGIN
  → Prevents clickjacking

X-XSS-Protection: 1; mode=block
  → Enable XSS filter

Referrer-Policy: strict-origin-when-cross-origin
  → Limit referrer information

Permissions-Policy: geolocation=(), microphone=(), camera=()
  → Disable unnecessary features
```

### Verify Headers
```bash
curl -I https://imbonimart.rw
# Should show all headers above
```

---

## Backup & Recovery

### Backup Script (Recommended)
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/imbonimart"
DATE=$(date +%Y%m%d_%H%M%S)

# Database backup
mysqldump -u imboni_app -p --single-transaction \
  imbonimart > "$BACKUP_DIR/db_$DATE.sql"

# Files backup
tar -czf "$BACKUP_DIR/files_$DATE.tar.gz" /var/www/imbonimart

# Keep only 30 days
find $BACKUP_DIR -mtime +30 -delete
```

### Recovery (if needed)
```bash
# Restore database
mysql -u imboni_app -p imbonimart < backup.sql

# Restore files
tar -xzf files_backup.tar.gz -C /var/www/
```

---

## Security Audit Checklist

Run this quarterly:

- [ ] Review logs for suspicious activity
- [ ] Check for failed login attempts in `logs/security.log`
- [ ] Verify backup integrity
- [ ] Update admin password if needed
- [ ] Audit file permissions: `ls -la`
- [ ] Check for unauthorized files: `find . -mtime -7` (modified in last 7 days)
- [ ] Review SSL certificate expiration
- [ ] Test database recovery procedure
- [ ] Verify .env file permissions: `ls -l .env`
- [ ] Run security header check: `curl -I https://yourdomain`

---

## Troubleshooting

### "Logger class not found"
**Solution**: Ensure `includes/Logger.php` is created and functions.php requires it

### ".env not loading"
**Solution**: Verify:
1. `.env.php` exists in root
2. `config/config.php` requires `.env.php`
3. `.env` file has correct values (no # in values)

### "Can't write to logs directory"
**Solution**: 
```bash
chmod 755 logs/
chown www-data:www-data logs/  # Adjust username for your server
```

### "Database user doesn't work"
**Solution**: Verify user creation:
```sql
SELECT User, Host FROM mysql.user WHERE User='imboni_app';
SHOW GRANTS FOR 'imboni_app'@'localhost';
```

---

## Emergency Response

### If Credentials Leaked
1. Change database password immediately
2. Invalidate all active sessions: `DELETE FROM sessions;`
3. Review activity logs for unauthorized access
4. Run security audit
5. Change admin password

### If Server Compromised
1. Restore from clean backup
2. Change all credentials (.env)
3. Review backup for signs of intrusion
4. Update all passwords
5. Install security monitoring

---

**Document Last Updated**: June 2026
**Security Level**: Production-Ready
