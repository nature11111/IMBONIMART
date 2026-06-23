# ImboniMart E-Commerce Platform

A modern, secure e-commerce platform built with PHP 8+, MySQL 8, and Bootstrap 5. Perfect for selling beauty products, electronics, and home essentials across Rwanda.

## Features

- 🛍️ **Product Management**: Add, edit, categorize products with image galleries
- 🛒 **Shopping Cart**: Session & database-based persistent cart
- ❤️ **Wishlist**: Save favorite products
- 💳 **Payment Integration**: MTN MoMo Collections API (Rwanda)
- 👥 **Multi-Language**: English & Kinyarwanda support
- 📊 **Admin Dashboard**: Real-time analytics and KPIs
- 🔐 **Security**: Prepared statements, CSRF protection, password hashing
- 📱 **Responsive Design**: Mobile-first Bootstrap 5 UI
- 🚀 **Performance**: PDO database abstraction, smart caching

## Requirements

- **PHP**: 8.0+ (8.2+ recommended)
- **MySQL**: 8.0+
- **Web Server**: Apache (with mod_rewrite) or Nginx
- **PHP Extensions**: PDO, PDO-MySQL, cURL

## Quick Start (Development)

### 1. Clone/Setup Repository
```bash
# If not already done
cd d:/XAMPP/htdocs/imboni

# Create .env from example
cp .env.example .env

# Edit .env with your local settings (default XAMPP values already set)
# nano .env
```

### 2. Database Setup
```bash
# Import the database
mysql -u root < database/imbonimart.sql

# Verify database created
mysql -u root -e "SHOW DATABASES LIKE 'imbonimart';"
```

### 3. Start Application
```bash
# If using XAMPP, start Apache + MySQL from XAMPP Control Panel
# Then visit: http://localhost/imboni/

# Initial setup (first time only)
# Visit: http://localhost/imboni/setup.php
# Security token: imbonimart-setup-2026
```

### 4. Login to Admin
- Email: `admin@imbonimart.rw`
- Password: `admin123` (shown after setup)
- **IMPORTANT**: Change this password immediately!

## Project Structure

```
imboni/
├── admin/                 # Admin panel
│   ├── index.php         # Dashboard
│   ├── products.php      # Product management
│   ├── orders.php        # Order management
│   ├── customers.php     # Customer management
│   ├── categories.php    # Category management
│   ├── coupons.php       # Coupon management
│   ├── reports.php       # Analytics & reports
│   ├── settings.php      # Configuration
│   └── includes/         # Admin-specific helpers
├── api/                  # REST API endpoints
│   ├── cart.php         # Cart operations
│   ├── wishlist.php     # Wishlist operations
│   └── momo_status.php  # Payment status checker
├── pages/               # Frontend pages
│   ├── shop.php         # Product listing
│   ├── product.php      # Product detail
│   ├── cart.php         # Shopping cart
│   ├── checkout.php     # Checkout flow
│   ├── login.php        # User authentication
│   ├── register.php     # User registration
│   ├── orders.php       # Order history
│   ├── wishlist.php     # Saved items
│   └── ...
├── config/              # Configuration
│   ├── config.php       # App config (reads from .env)
│   └── database.php     # Database connection
├── includes/            # Shared utilities
│   ├── functions.php    # Helper functions
│   ├── auth.php         # Authentication logic
│   ├── header.php       # HTML header template
│   ├── navbar.php       # Navigation
│   ├── footer.php       # Footer
│   ├── Logger.php       # Logging system
│   ├── MomoPay.php      # MTN MoMo API integration
│   └── ...
├── assets/              # Frontend assets
│   ├── css/style.css    # Main styles
│   ├── js/main.js       # JavaScript
│   └── images/          # Images & icons
├── uploads/             # User uploads (protected)
│   └── products/        # Product images
├── logs/                # Application logs (auto-created)
│   ├── php-errors.log
│   ├── error.log
│   ├── activity.log
│   ├── payment.log
│   └── security.log
├── database/            # Database files
│   └── imbonimart.sql   # Database dump
├── lang/                # Translations
│   ├── en.php          # English strings
│   └── rw.php          # Kinyarwanda strings
├── .env.example         # Environment template
├── .env                 # Environment config (git-ignored)
├── .gitignore          # Git ignore rules
├── .htaccess           # Apache security rules
├── setup.php           # Initial setup script
├── index.php           # Homepage
├── DEPLOYMENT.md       # Deployment guide
└── README.md           # This file
```

## Configuration (.env)

Key environment variables:

```env
# Application Mode
APP_ENV=development        # development or production
APP_DEBUG=true            # Show detailed errors (false in production)

# URLs
BASE_URL=http://localhost/imboni
SITE_NAME=ImboniMart

# Database
DB_HOST=localhost
DB_USER=root
DB_PASS=                  # Empty for XAMPP
DB_NAME=imbonimart

# Currency & Shipping
CURRENCY=RWF
SHIPPING_COST=2000
FREE_SHIPPING_MIN=100000

# MTN MoMo API
MOMO_ENV=sandbox          # sandbox or production
MOMO_SUBSCRIPTION_KEY=your-key
MOMO_API_USER=your-uuid
MOMO_API_KEY=your-key
```

See `.env.example` for complete list.

## API Endpoints

### Cart API (`/api/cart.php`)
```javascript
// Add to cart
POST /api/cart.php
{ "action": "add", "product_id": 1, "quantity": 2 }

// Update quantity
POST /api/cart.php
{ "action": "update", "product_id": 1, "quantity": 3 }

// Remove from cart
POST /api/cart.php
{ "action": "remove", "product_id": 1 }

// Clear cart
POST /api/cart.php
{ "action": "clear" }
```

### Wishlist API (`/api/wishlist.php`)
```javascript
// Toggle wishlist
POST /api/wishlist.php
{ "product_id": 1 }
```

## Database Schema Highlights

### Core Tables
- **users**: Customer and admin accounts
- **products**: Product catalog with images
- **categories**: Product categorization
- **cart**: Shopping cart items
- **orders**: Order management
- **payments**: Payment tracking
- **wishlist**: Saved products
- **coupons**: Discount codes
- **settings**: App configuration

### Key Indexes
- Products: `idx_category`, `idx_featured`, `idx_status`
- Orders: `idx_customer`, `idx_payment_status`
- All foreign keys properly configured

## Security Features

✅ **SQL Injection Protection**: All queries use prepared statements (PDO)
✅ **CSRF Protection**: Token-based form validation
✅ **Password Security**: bcrypt hashing (PASSWORD_DEFAULT)
✅ **Output Encoding**: All user input escaped with `e()` helper
✅ **Session Management**: Regeneration on login, secure headers
✅ **File Upload Security**: MIME type validation, execution prevention
✅ **Environment Variables**: Sensitive config in .env (git-ignored)
✅ **Security Headers**: X-Frame-Options, X-Content-Type-Options, etc.
✅ **SSL/TLS Support**: Full HTTPS enforcement ready
✅ **Error Handling**: Logging instead of display in production

## Development Tips

### Debug Mode
Enable detailed error output (development only):
```env
APP_DEBUG=true
```

This enables:
- Stack traces displayed to browser
- Query logging in `logs/query.log`
- Detailed error messages

### Logging
Check application logs:
```bash
tail -f logs/php-errors.log    # PHP errors
tail -f logs/error.log         # App errors
tail -f logs/activity.log      # User actions
tail -f logs/payment.log       # Payment transactions
tail -f logs/security.log      # Security events
```

### Common Tasks

**Change Admin Password**:
1. Login to admin dashboard
2. Go to Settings
3. Update password

**Add Product Category**:
1. Admin → Categories
2. Add new category
3. Set icon and color

**View Orders**:
1. Admin → Orders
2. Filter by status/date
3. Update delivery status

**Test MoMo Payments**:
1. Use sandbox credentials in .env
2. In checkout, select "MTN MoMo"
3. Use test phone numbers provided by MTN

## Performance Optimization

- Database indexes on frequently queried columns ✅
- Compiled templates (consider Twig in future)
- Static asset caching headers configured ✅
- Lazy loading ready for images
- Session optimization with `.env` settings

## Troubleshooting

### White Screen
1. Enable APP_DEBUG=true in .env
2. Check `logs/php-errors.log`
3. Verify database connection

### Images Not Showing
1. Check `uploads/` folder exists
2. Verify permissions: `chmod 755 uploads/`
3. Check database image field has filename

### Database Connection Error
1. Verify credentials in .env
2. Confirm MySQL is running
3. Test: `mysql -u root -p -e "SELECT VERSION();"`

### MoMo Payment Issues
1. Verify credentials are correct
2. Confirm environment (sandbox vs production)
3. Check `logs/payment.log` for details
4. Validate phone number format (e.g., 250788000000)

## Advanced Features

### Multi-Language
The platform supports English and Kinyarwanda:
- Toggle via language selector in footer
- Translations in `lang/en.php` and `lang/rw.php`
- Add more languages easily

### Reporting & Analytics
Admin dashboard includes:
- 30-day revenue trends
- Order status distribution
- Best-selling products
- Customer statistics
- Monthly comparisons

### Email Notifications
Configured for:
- Order confirmation
- Payment receipt
- Shipping updates
- Admin alerts

## Deployment

For production deployment, see **[DEPLOYMENT.md](DEPLOYMENT.md)** for:
- Security hardening
- SSL certificate setup
- Database backup strategy
- Performance optimization
- Monitoring setup
- Troubleshooting guide

## License

Proprietary - ImboniMart Platform

## Support

For issues or questions:
1. Check logs in `/logs/` directory
2. Review [DEPLOYMENT.md](DEPLOYMENT.md) troubleshooting section
3. Contact your system administrator

---

**Last Updated**: June 2026
**PHP Version**: 8.2+
**MySQL Version**: 8.0+
