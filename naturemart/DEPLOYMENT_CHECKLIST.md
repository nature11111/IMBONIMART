# Production Deployment Checklist - ImboniMart

**Project**: ImboniMart E-Commerce Platform  
**Current Date**: June 1, 2026  
**Deployment Status**: ✅ Security Hardening Complete  

---

## PRE-DEPLOYMENT PHASE (Do Before Deploying to Production)

### Configuration
- [ ] Copy `.env.example` to `.env`
- [ ] Update all `.env` values for production
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Update `BASE_URL` to HTTPS domain
- [ ] Generate secure database password
- [ ] Obtain MoMo production credentials
- [ ] Set file permissions: `chmod 640 .env`

### Database
- [ ] Database created: `imbonimart`
- [ ] Create limited user (NOT root):
  ```sql
  CREATE USER 'imboni_app'@'localhost' IDENTIFIED BY 'YourPassword!';
  GRANT SELECT, INSERT, UPDATE, DELETE ON imbonimart.* TO 'imboni_app'@'localhost';
  FLUSH PRIVILEGES;
  ```
- [ ] Restore database: `mysql -u imboni_app -p imbonimart < database/imbonimart.sql`
- [ ] Verify connection works

### File System
- [ ] Create directories with proper permissions:
  ```bash
  chmod 755 logs/
  chmod 755 uploads/
  chmod 755 uploads/products/
  chown www-data:www-data logs/
  chown www-data:www-data uploads/
  ```
- [ ] `.env` file protected: `chmod 640 .env`
- [ ] Verify `.gitignore` excludes `.env` and `logs/`

### SSL/TLS Certificate
- [ ] SSL certificate obtained (Let's Encrypt recommended)
- [ ] Certificate installed on web server
- [ ] Private key securely stored
- [ ] Certificate chain configured
- [ ] HTTP → HTTPS redirect enabled (via .htaccess)

### Web Server Configuration
- [ ] Apache modules enabled: `mod_rewrite`, `mod_headers`, `mod_expires`
- [ ] `.htaccess` file in place and functional
- [ ] Security headers being sent (verify with `curl -I`)
- [ ] Virtual host configured for HTTPS
- [ ] Server signature hidden: `ServerSignature Off`

---

## SECURITY VERIFICATION PHASE

### Critical Security Checks
- [ ] setup.php returns 404 (run: `curl https://yourdomain/setup.php`)
- [ ] .env file NOT accessible (should 403)
- [ ] config/ directory NOT accessible
- [ ] logs/ directory NOT accessible
- [ ] .htaccess is active and functional
- [ ] HTTPS redirect working: `curl -L http://yourdomain` → redirects to https

### SSL/TLS Verification
- [ ] HTTPS connection works
- [ ] Certificate valid and not expired
- [ ] No mixed content warnings
- [ ] Security headers present:
  ```bash
  curl -I https://yourdomain
  # Should show X-Content-Type-Options, X-Frame-Options, etc.
  ```
- [ ] SSL Labs rating: A or higher (optional but recommended)

### File Upload Security
- [ ] Uploaded files cannot execute PHP (test with test.php in uploads/)
- [ ] File types validated (MIME checking)
- [ ] File size limits enforced
- [ ] Old/unwanted images in uploads/ cleaned up

### Database Security
- [ ] Root user still has original password (secure, not same as production)
- [ ] Limited user (imboni_app) can only access imbonimart database
- [ ] No test data left in database
- [ ] Foreign keys intact: `SHOW CREATE TABLE products;`

### Authentication
- [ ] Admin login works with credentials from .env
- [ ] Session cookies are secure (HTTPOnly, Secure, SameSite)
- [ ] CSRF tokens functional on all forms
- [ ] User cannot access admin pages without login

---

## FUNCTIONALITY TESTING PHASE

### Frontend Testing
- [ ] Homepage loads and displays correctly
- [ ] Navigation menu works
- [ ] Product search functionality
- [ ] Product categories display
- [ ] Product detail pages load
- [ ] Images load correctly
- [ ] Shopping cart add/remove works
- [ ] Checkout page displays all fields
- [ ] Login/Register pages accessible and functional
- [ ] User profile page accessible
- [ ] Order history page shows orders
- [ ] Wishlist add/remove works

### Admin Testing
- [ ] Admin login: `https://yourdomain/admin/`
- [ ] Dashboard loads with data
- [ ] Analytics charts display
- [ ] Can view all products
- [ ] Can add new product
- [ ] Can upload product image (file validated)
- [ ] Can edit existing product
- [ ] Can delete products (soft delete)
- [ ] Can view all orders
- [ ] Can update order status
- [ ] Can view customers
- [ ] Can add/edit categories
- [ ] Can manage coupons
- [ ] Settings page accessible
- [ ] Can change any configuration value

### Payment Integration Testing
- [ ] Checkout displays payment method selector
- [ ] Selecting "MTN MoMo" shows form
- [ ] Phone number field accepts proper format
- [ ] Order placed successfully
- [ ] Order number generated correctly
- [ ] MoMo API call logs recorded (check `logs/payment.log`)
- [ ] Payment status API returns correct status
- [ ] Webhook/callback handler works (if applicable)

### Email Testing (if configured)
- [ ] Order confirmation email sent
- [ ] Email contains order details
- [ ] Email HTML renders correctly
- [ ] Email subject line correct
- [ ] From address is correct

### Multi-Language Testing
- [ ] Language selector visible
- [ ] Can switch between English and Kinyarwanda
- [ ] All strings translated properly
- [ ] URLs reflect language selection

---

## LOGGING & MONITORING PHASE

### Log Verification
- [ ] `logs/php-errors.log` exists and captures errors
- [ ] `logs/error.log` being written
- [ ] `logs/activity.log` records user actions
- [ ] `logs/payment.log` records transactions
- [ ] `logs/security.log` records security events
- [ ] Log files not publicly accessible (403 error)
- [ ] Logs have proper permissions (644)

### Monitoring Setup
- [ ] Error monitoring configured (e.g., Sentry, New Relic)
- [ ] Log aggregation setup (e.g., ELK, Splunk)
- [ ] Uptime monitoring enabled
- [ ] Database monitoring enabled
- [ ] Alert notifications configured

### Backup Testing
- [ ] Database backup runs successfully
- [ ] Backup file created and contains data
- [ ] Backup storage location secure
- [ ] Restore procedure tested (restores successfully)
- [ ] Backup frequency appropriate (daily recommended)

---

## PERFORMANCE TESTING PHASE

### Load Testing
- [ ] Homepage loads < 2 seconds
- [ ] Product page loads < 2 seconds
- [ ] Search completes < 1 second
- [ ] Cart operations responsive
- [ ] Admin dashboard loads reasonable (< 5 seconds)

### Database Performance
- [ ] Slow queries < 1 second
- [ ] No N+1 query problems visible
- [ ] Query logs reviewed for optimization
- [ ] Indexes in place on key columns

### Asset Performance
- [ ] Images optimized (not > 1MB each)
- [ ] CSS/JS minified (if applicable)
- [ ] Static assets cached properly
- [ ] No 404 errors on assets

---

## ADMIN PASSWORD & ACCOUNTS PHASE

### Critical: Change Default Credentials
- [ ] Default admin password CHANGED (DO NOT LEAVE AS admin123)
- [ ] Admin password is STRONG (min 12 chars, mixed case, symbols)
- [ ] No test accounts left in system
- [ ] Only authorized users have admin access
- [ ] Regular users cannot become admin

### Account Verification
- [ ] Run: `SELECT email, role FROM users;`
- [ ] Verify only intended admins have role='admin'
- [ ] No suspended/disabled admins (status=1)

---

## DOCUMENTATION & HANDOVER PHASE

### Documentation Complete
- [ ] README.md reviewed and current
- [ ] DEPLOYMENT.md reviewed for accuracy
- [ ] SECURITY.md reviewed and understood
- [ ] Configuration documented
- [ ] Database schema documented
- [ ] Custom changes documented

### Team Knowledge
- [ ] Team trained on .env configuration
- [ ] Team knows where logs are located
- [ ] Team knows how to restart services
- [ ] Team knows database user credentials (stored securely)
- [ ] Team knows emergency contacts

### Operational Procedures Documented
- [ ] Database backup procedure
- [ ] Database restore procedure
- [ ] Emergency rollback procedure
- [ ] Scaling procedure
- [ ] Incident response plan

---

## FINAL SIGN-OFF PHASE

### Pre-Go-Live Review
- [ ] All checklist items completed
- [ ] No outstanding issues
- [ ] All tests passed
- [ ] Performance acceptable
- [ ] Security audit passed
- [ ] Stakeholders informed

### Launch Approval
- [ ] Project manager approval: __________ (__/__/____)
- [ ] Tech lead approval: __________ (__/__/____)
- [ ] Security approval: __________ (__/__/____)

### Post-Launch Monitoring (First 24 hours)
- [ ] Monitor error logs for issues
- [ ] Monitor payment processing
- [ ] Monitor user registrations
- [ ] Monitor database performance
- [ ] Be available for troubleshooting

---

## TROUBLESHOOTING QUICK REFERENCE

| Issue | Solution |
|-------|----------|
| "Database connection error" | Check .env credentials, verify MySQL running, test connection manually |
| "uploads/ permission denied" | Run `chmod 755 uploads/` and `chown www-data:www-data uploads/` |
| "Images not loading" | Verify uploads/ folder writable, check logs for errors, verify image paths |
| "MoMo payments fail" | Check credentials in .env, verify sandbox vs production, review logs/payment.log |
| "Setup.php not 404 in production" | Verify APP_ENV=production in .env, check .htaccess in place |
| ".env file accessible on web" | Verify .env in .gitignore, check .htaccess blocks it, permission 640 |
| "Sessions not working" | Check session_start() called, verify cookies allowed, check logs |
| "Static assets (CSS/JS) not loading" | Check BASE_URL correct, verify HTTPS redirect not breaking paths |

---

## Appendix: Quick Commands

### Verify Production Setup
```bash
# Test HTTPS redirect
curl -I http://yourdomain
# Should return 301 redirect to https://

# Check security headers
curl -I https://yourdomain
# Should show X-Frame-Options, X-Content-Type-Options, etc.

# Test database user
mysql -u imboni_app -p -e "SELECT VERSION();"

# Check file permissions
ls -la | grep .env    # Should show -rw-r----- or 640
ls -la uploads/       # Should show drwxr-xr-x

# View recent errors
tail -f logs/php-errors.log
tail -f logs/error.log

# Check database tables
mysql -u imboni_app -p imbonimart -e "SHOW TABLES;"

# Monitor disk space
df -h

# Check running processes
ps aux | grep php
ps aux | grep mysql
```

### Emergency Procedures

**If site goes down:**
```bash
# 1. Check services running
systemctl status apache2
systemctl status mysql

# 2. Check logs
tail -50 logs/php-errors.log

# 3. Verify database connection
mysql -u imboni_app -p -e "SELECT 1;"

# 4. Check file permissions
ls -la config/
ls -la logs/

# 5. Clear any caches (if applicable)
# Restart PHP-FPM if used
systemctl restart php8.2-fpm

# 6. If still down, restore from backup
```

---

**Document Version**: 1.0  
**Last Updated**: June 1, 2026  
**Status**: Ready for Production Deployment  

Print this checklist and keep a copy for reference during deployment.
