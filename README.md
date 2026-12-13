# GadgetHub - E-Commerce Platform

A fully functional, production-ready e-commerce website built with vanilla PHP 8.2+, MySQL 8.0+, HTML5, CSS3, and JavaScript ES6+. No frameworks required.

## Features

### User/Customer Module
- ✓ User registration and login with secure password hashing
- ✓ Browse products by category
- ✓ Search and filter products
- ✓ Add to cart with quantity management
- ✓ Shopping cart with update/remove functionality
- ✓ Secure checkout process
- ✓ Order confirmation and history
- ✓ View order details and status
- ✓ User profile management
- ✓ Change password functionality

### Admin/Seller Module
- ✓ Admin dashboard with key metrics
- ✓ Product management (CRUD operations)
- ✓ Category management
- ✓ Order management with status updates
- ✓ User management with role assignment
- ✓ Low stock alerts
- ✓ Sales analytics
- ✓ Pending orders monitoring

## Technology Stack

- **Backend**: PHP 8.2+
- **Database**: MySQL 8.0+
- **Frontend**: HTML5, CSS3, JavaScript ES6+
- **Architecture**: MVC-inspired with vanilla PHP
- **Database Engine**: InnoDB with foreign key constraints

## Project Structure

```
GadgetHub/
├── index.php                 # Homepage
├── config/
│   └── config.php           # Configuration settings
├── database/
│   ├── db_connect.php       # Database connection class
│   └── db_seed.sql          # Database schema and seed data
├── includes/
│   ├── header.php           # HTML header
│   ├── footer.php           # Footer and scripts
│   ├── navbar.php           # Navigation bar
│   └── auth.php             # Authentication class
├── user/
│   ├── register.php         # User registration
│   ├── login.php            # User login
│   ├── logout.php           # User logout
│   ├── browse.php           # Product browsing
│   ├── cart.php             # Shopping cart
│   ├── checkout.php         # Checkout process
│   ├── order_confirmation.php # Order confirmation
│   ├── orders.php           # Order history
│   ├── order_details.php    # Order details view
│   └── profile.php          # User profile
├── admin/
│   ├── dashboard.php        # Admin dashboard
│   ├── products.php         # Product management
│   ├── categories.php       # Category management
│   ├── orders.php           # Order management
│   └── users.php            # User management
├── api/
│   ├── add_to_cart.php      # Add to cart API
│   ├── update_cart.php      # Update cart API
│   ├── remove_from_cart.php # Remove from cart API
│   └── get_cart_count.php   # Get cart count API
├── assets/
│   ├── css/
│   │   └── style.css        # Main stylesheet
│   └── js/
│       └── script.js        # Client-side JavaScript
└── logs/
    └── error_log.txt        # Error logging

```

## Installation & Setup

### Prerequisites
- PHP 8.2 or higher
- MySQL 8.0 or higher
- A web server (Apache/Nginx)

### Step 1: Database Setup

1. Create a new MySQL database:
```sql
CREATE DATABASE gadgethub;
```

2. Import the schema and seed data:
```bash
mysql -u root -p gadgethub < database/db_seed.sql
```

Or manually execute the SQL file in your MySQL client.

### Step 2: Configuration

1. Edit `config/config.php` and update database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'gadgethub');
```

2. Update `SITE_URL` if needed:
```php
define('SITE_URL', 'http://localhost/gadgethub');
```

### Step 3: File Permissions

Ensure the `logs/` directory is writable:
```bash
chmod 755 logs/
```

### Step 4: Access the Application

- **Homepage**: `http://localhost/gadgethub/index.php`
- **Admin Panel**: `http://localhost/gadgethub/admin/dashboard.php`

## Demo Credentials

### User Account
- Email: john@example.com
- Password: password

### Admin Account
- Email: admin@gadgethub.com
- Password: password

> Note: Passwords are stored as hashes. To create demo accounts, use the registration page.

## Database Schema

### Tables
- `users` - User accounts (id, name, email, password_hash, role)
- `categories` - Product categories
- `products` - Product inventory
- `cart` - Shopping carts
- `orders` - Customer orders
- `order_items` - Order line items

## Security Features

- ✓ Prepared statements prevent SQL injection
- ✓ Password hashing with bcrypt (`password_hash()`)
- ✓ Session-based authentication
- ✓ Role-based access control (User/Admin)
- ✓ Input validation and sanitization
- ✓ XSS protection with `htmlspecialchars()`
- ✓ CSRF protection ready (form tokens can be added)
- ✓ Foreign key constraints for data integrity
- ✓ Error logging without exposing sensitive info

## API Endpoints

### Cart Operations
- `POST /api/add_to_cart.php` - Add product to cart
- `POST /api/update_cart.php` - Update cart item quantity
- `POST /api/remove_from_cart.php` - Remove item from cart
- `GET /api/get_cart_count.php` - Get cart item count

All endpoints require authentication.

## Frontend Features

- Responsive design (mobile, tablet, desktop)
- Modern color scheme with CSS variables
- Toast notifications for user feedback
- Modal dialogs for confirmations
- AJAX requests for cart operations
- Auto-save form data to localStorage
- Smooth transitions and animations
- Accessible navigation and forms

## Development & Maintenance

### Adding New Pages
1. Create file in appropriate directory
2. Include `header.php`, `navbar.php`, and `footer.php`
3. Use the `auth` class for authentication checks
4. Use the `db` class for database operations

### Adding New Admin Features
1. Create page in `/admin/`
2. Call `$auth->requireAdmin()` at the top
3. Use prepared statements for all queries

### Database Migrations
1. Create new SQL file in `/database/`
2. Execute via MySQL client
3. Update schema documentation

## Performance Considerations

- Database indexes on frequently searched columns
- Pagination for large result sets
- Lazy loading for product images
- Efficient queries with JOINs
- Caching ready (can be added)

## Error Handling

All errors are logged to `logs/error_log.txt` with timestamps. In production mode (`DEV_MODE = false`), generic messages are shown to users. Development mode shows detailed error information.

## Future Enhancements

- [ ] Image upload for products
- [ ] Product reviews and ratings
- [ ] Wishlist functionality
- [ ] Email notifications
- [ ] Payment gateway integration
- [ ] Advanced analytics
- [ ] Inventory management alerts
- [ ] Multi-language support

## License

This project is provided as-is for educational and commercial use.

## Support

For issues or questions, check the error logs or review the code comments.

---

**Built with** vanilla PHP, MySQL, and modern web standards. No bloat, no dependencies—just clean, maintainable code.
