# ImboniMart Deployment Guide

## Pre-Deployment Checklist

### 1. Environment Setup
- [ ] Copy `.env.example` to `.env`
- [ ] Update all values in `.env` for your production environment
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Update `BASE_URL` to your production domain (HTTPS)
- [ ] Update database credentials
- [ ] Update MoMo API credentials (production)

### 2. Database Setup

#### Create Limited Database User (MySQL)
```sql
-- Create user
CREATE USER 'imboni_app'@'localhost' IDENTIFIED BY 'YourSecurePassword123!@#';

-- For remote servers, use:
-- CREATE USER 'imboni_app'@'%' IDENTIFIED BY 'YourSecurePassword123!@#' REQUIRE SSL;

-- Grant limited permissions (not root!)
GRANT SELECT, INSERT, UPDATE, DELETE ON imbonimart.* TO 'imboni_app'@'localhost';

-- Apply changes
FLUSH PRIVILEGES;
```

#### Restore Database
```bash
mysql -u imboni_app -p imbonimart < database/imbonimart.sql
```

### 3. File Permissions
```bash
# Set proper permissions
chmod 755 .
chmod 644 .htaccess
chmod 755 config/
chmod 755 uploads/
chmod 755 logs/

# Make logs directory writable
chmod 755 logs/
chown www-data:www-data logs/  # Or your web server user
chmod 755 uploads/
chown www-data:www-data uploads/
```

### 4. Critical Security Steps
- [ ] Delete `setup.php` after initial setup (or blocked by APP_ENV check)
- [ ] Remove `.env.example` from production (optional, safe because .env is in .gitignore)
- [ ] Verify `.env` is NOT world-readable: `chmod 640 .env`
- [ ] Ensure `logs/` directory is NOT publicly accessible
- [ ] Change default admin password via admin panel

### 5. Web Server Configuration

#### Apache
Ensure these modules are enabled:
```bash
a2enmod rewrite
a2enmod headers
a2enmod expires
```

Create VirtualHost config:
```apache
<VirtualHost *:443>
    ServerName imbonimart.rw
    ServerAlias www.imbonimart.rw
    
    DocumentRoot /var/www/imbonimart
    
    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/imbonimart.crt
    SSLCertificateKeyFile /etc/ssl/private/imbonimart.key
    SSLCertificateChainFile /etc/ssl/certs/imbonimart.ca
    
    # Security Headers
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    
    <Directory /var/www/imbonimart>
        AllowOverride All
        Require all granted
    </Directory>
    
    # Logging
    ErrorLog ${APACHE_LOG_DIR}/imbonimart_error.log
    CustomLog ${APACHE_LOG_DIR}/imbonimart_access.log combined
</VirtualHost>

# Redirect HTTP to HTTPS
<VirtualHost *:80>
    ServerName imbonimart.rw
    ServerAlias www.imbonimart.rw
    Redirect permanent / https://imbonimart.rw/
</VirtualHost>
```

#### Nginx
```nginx
server {
    listen 443 ssl http2;
    server_name imbonimart.rw www.imbonimart.rw;
    root /var/www/imbonimart;
    
    # SSL Configuration
    ssl_certificate /etc/ssl/certs/imbonimart.crt;
    ssl_certificate_key /etc/ssl/private/imbonimart.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    
    # Security Headers
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    
    # PHP Configuration
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Deny access to sensitive files
    location ~ /\. {
        deny all;
    }
    
    location ~ ~$ {
        deny all;
    }
}

# Redirect HTTP to HTTPS
server {
    listen 80;
    server_name imbonimart.rw www.imbonimart.rw;
    return 301 https://$server_name$request_uri;
}
```

### 6. Backup Strategy
```bash
# Create daily backup script: /usr/local/bin/backup-imbonimart.sh
#!/bin/bash
BACKUP_DIR="/var/backups/imbonimart"
DATE=$(date +%Y%m%d_%H%M%S)

# Database backup
mysqldump -u imboni_app -p --single-transaction imbonimart > "$BACKUP_DIR/db_$DATE.sql"

# Files backup
tar -czf "$BACKUP_DIR/files_$DATE.tar.gz" /var/www/imbonimart

# Keep only last 30 days
find $BACKUP_DIR -mtime +30 -delete

# Setup cron job
# 0 2 * * * /usr/local/bin/backup-imbonimart.sh
```

### 7. SSL Certificate
- [ ] Obtain SSL certificate (Let's Encrypt recommended)
- [ ] Install certificate on server
- [ ] Configure HTTPS redirect (already in .htaccess)
- [ ] Test HTTPS: https://www.ssllabs.com/

### 8. Testing Checklist

#### Frontend
- [ ] Homepage loads correctly
- [ ] Product search works
- [ ] Categories display properly
- [ ] Shopping cart functionality
- [ ] Login/Registration works
- [ ] Checkout process complete
- [ ] Order confirmation email received
- [ ] All images load properly

#### Admin
- [ ] Admin login works
- [ ] Dashboard displays KPIs
- [ ] Can add/edit products
- [ ] File upload works (with validation)
- [ ] Order management works
- [ ] Settings can be updated

#### Payment Integration
- [ ] MoMo payment test (sandbox → production)
- [ ] Payment status updates correctly
- [ ] Order marks as paid
- [ ] Payment logs are recorded

#### Security
- [ ] .env file not accessible via web
- [ ] config/ directory not accessible
- [ ] logs/ directory not accessible
- [ ] uploads/products/ cannot execute PHP
- [ ] setup.php returns 404 or 403
- [ ] HTTPS enforced (redirect from HTTP)
- [ ] Security headers present (check with curl -I)

### 9. Monitoring Setup
- [ ] Setup application monitoring (e.g., New Relic, DataDog)
- [ ] Configure error logging and alerts
- [ ] Setup database monitoring
- [ ] Configure uptime monitoring
- [ ] Setup log rotation for `/logs/`

Log rotation example (`/etc/logrotate.d/imbonimart`):
```
/var/www/imbonimart/logs/*.log {
    daily
    rotate 30
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
}
```

### 10. Post-Deployment
- [ ] Verify error logs are being written
- [ ] Test 404 page behavior
- [ ] Monitor error log for issues
- [ ] Verify backups are running
- [ ] Test database recovery procedure
- [ ] Document any custom configurations

## Troubleshooting

### "Database connection error" but .env looks correct
- Verify database user has correct permissions
- Test connection manually: `mysql -u imboni_app -p -h localhost imbonimart`
- Check PHP error log: `tail -f logs/php-errors.log`

### Images not uploading
- Check `uploads/` folder permissions: `chmod 755 uploads/`
- Verify web server user owns the directory
- Check `uploads/.htaccess` is in place (prevents PHP execution)

### MoMo payments failing
- Verify credentials in `.env` are correct
- Check if using sandbox vs production environment
- Review payment logs: `tail -f logs/payment.log`
- Test credentials with MoMo API directly

### High database queries
- Check `logs/query.log` (debug mode only)
- Review slow query log in MySQL
- Optimize queries or add database indexes

## Rollback Procedure
```bash
# If deployment fails:
1. Restore database from backup
2. Restore files from backup
3. Revert .env to previous values
4. Restart web server and PHP-FPM
```

## Performance Tips
1. Enable OPcache in PHP
2. Setup Redis for session storage
3. Use CDN for static assets
4. Enable gzip compression in web server
5. Implement database query caching

## Security Best Practices
- [ ] Keep PHP updated
- [ ] Keep MySQL updated
- [ ] Implement rate limiting
- [ ] Use strong passwords
- [ ] Regular security audits
- [ ] Monitor for suspicious activities
- [ ] Keep backups offsite

---

**Questions?** Contact your system administrator or review the main README.md for more information.
