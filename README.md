# BuyNet - E-Commerce Marketplace Platform

A full-featured PHP-based e-commerce marketplace platform that connects buyers, sellers, and administrators. BuyNet provides a complete marketplace solution with product listings, order management, reviews, advertisements, and a robust admin panel.

## 🌟 Features

### For Buyers/Clients
- User registration and authentication
- Browse products by categories
- Search and filter products
- Add products to cart and wishlist
- Secure checkout and payment processing
- Order history and tracking
- Product reviews and ratings
- User profile management

### For Sellers
- Seller registration and authentication
- Add and manage products with multiple images
- Product inventory management
- Order management and fulfillment
- Product reviews monitoring
- Sales dashboard and analytics
- Seller profile and shop management

### For Admin
- Comprehensive dashboard
- User management (clients and sellers)
- Product and category management
- Advertisement management
- Order oversight
- Review approval/rejection system
- Contact message management
- System analytics and reporting

### General Features
- Responsive design for mobile and desktop
- Featured products showcase
- Product recommendations
- Advertisement system
- Review and rating system
- Secure authentication
- Real-time cart updates with AJAX
- Multi-language ready

## 🛠️ Tech Stack

- **Backend**: PHP 8.2+
- **Database**: MySQL/MariaDB (10.4.28+)
- **Frontend**: HTML5, CSS3, JavaScript
- **Server**: Apache (with mod_rewrite)
- **Database Abstraction**: PDO

## 📋 Prerequisites

Before you begin, ensure you have the following installed:
- PHP 8.0 or higher
- MySQL or MariaDB 5.7+
- Apache with mod_rewrite enabled
- Composer (optional, for dependency management)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/yourusername/buynet.git
cd buynet
```

### 2. Database Setup

#### Option A: Using phpMyAdmin
1. Open phpMyAdmin in your browser
2. Create a new database named `buynet`
3. Import the `buynet.sql` file into the database
4. Verify the tables are created successfully

#### Option B: Using Command Line
```bash
mysql -u root -p < buynet.sql
```

### 3. Configure Database Connection

Edit `config/db.php` and update the database credentials:
```php
$host = 'localhost';
$user = 'your_db_user';
$pass = 'your_db_password';
$dbname = 'buynet';
```

### 4. Directory Permissions

Ensure the following directories have write permissions (755 or 777):
```bash
chmod -R 755 uploads/
chmod -R 755 uploads/products/
chmod -R 755 uploads/ads/
chmod -R 755 seller/images/
chmod -R 755 seller/uploads/
```

### 5. Virtual Host Configuration (Optional)

Create a virtual host in your Apache configuration:
```apache
<VirtualHost *:80>
    ServerName buynet.local
    DocumentRoot /path/to/buynet
    
    <Directory /path/to/buynet>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to your hosts file:
```
127.0.0.1   buynet.local
```

### 6. Start the Server

```bash
# Using built-in PHP server
php -S localhost:8000

# Or access through Apache if configured as virtual host
http://buynet.local
```

## 📁 Project Structure

```
buynet/
├── admin/                   # Admin dashboard and management
│   ├── dashboard.php       # Main admin dashboard
│   ├── products.php        # Product management
│   ├── categories.php      # Category management
│   ├── users.php           # User management
│   ├── orders.php          # Order management
│   ├── advertisements.php  # Ad management
│   ├── reviews.php         # Review management
│   └── ...
├── client/                  # Client/buyer interface
│   ├── index.php           # Client homepage
│   ├── products.php        # Product listing
│   ├── product-detail.php  # Product detail page
│   ├── cart.php            # Shopping cart
│   ├── checkout.php        # Checkout process
│   ├── orders.php          # Order history
│   ├── profile.php         # User profile
│   └── ...
├── seller/                  # Seller dashboard
│   ├── dashboard.php       # Seller dashboard
│   ├── products.php        # Product management
│   ├── orders.php          # Order management
│   ├── product_reviews.php # Reviews monitoring
│   └── ...
├── visitor/                 # Public pages (no login required)
│   ├── index.php           # Public homepage
│   ├── products.php        # Public product listing
│   ├── categories.php      # Category browsing
│   ├── contact.php         # Contact form
│   └── ...
├── config/
│   └── db.php              # Database configuration
├── assets/
│   ├── css/                # Stylesheets
│   ├── js/                 # JavaScript files
│   └── img/                # Static images
├── uploads/
│   ├── products/           # Product images
│   └── ads/                # Advertisement images
├── style/
│   └── styles.css          # Additional styling
├── includes/               # PHP includes and utilities
├── buynet.sql              # Database schema
└── README.md               # This file
```

## 🔐 Default Credentials

After installation, use these default credentials:
- **Admin Username**: `admin`
- **Admin Email**: `admin@buynet.com`
- **Default Password**: Check the password hash in the database

**⚠️ Important**: Change the default password immediately after first login!

## 🧪 Testing

### Test Accounts
1. **Admin**: Navigate to `/admin/index.php`
2. **Seller**: Navigate to `/seller/login.php`
3. **Client**: Navigate to `/client/login.php`
4. **Visitor**: Navigate to `/visitor/index.php`

### Sample Data
Run the included `buynet.sql` to populate the database with sample products and categories.

## 📝 Key Database Tables

- **admin**: Administrator accounts
- **clients**: Buyer profiles and information
- **sellers**: Seller shop information
- **products**: Product listings
- **product_images**: Multiple images per product
- **categories**: Product categories
- **orders**: Customer orders
- **order_items**: Individual items in orders
- **reviews**: Product reviews and ratings
- **advertisements**: Promotional advertisements
- **cart**: Shopping cart items
- **wishlist**: User wishlist items
- **contact_messages**: Contact form submissions

## 🔄 Usage Flow

### For Buyers:
1. Register/Login as a client
2. Browse products or search
3. View product details and reviews
4. Add items to cart
5. Proceed to checkout
6. Complete purchase
7. Track orders in profile
8. Leave reviews

### For Sellers:
1. Register as a seller
2. Complete shop profile
3. Add products with images
4. Manage inventory
5. Monitor orders
6. Respond to reviews
7. Track sales analytics

### For Admins:
1. Login to admin panel
2. Manage users and shop data
3. Approve/reject products and reviews
4. Handle advertisements
5. Monitor platform activity
6. Generate reports

## 🐛 Troubleshooting

### Database Connection Issues
- Verify MySQL/MariaDB is running
- Check credentials in `config/db.php`
- Ensure database `buynet` exists
- Check database user permissions

### File Upload Issues
- Verify upload directory permissions (755 or 777)
- Check PHP `upload_max_filesize` in php.ini
- Ensure disk space is available
- Verify MIME type restrictions if implemented

### Session Issues
- Ensure `session.save_path` is writable
- Check PHP session configuration
- Clear browser cookies if needed

### AJAX Not Working
- Verify JavaScript files are loading
- Check browser console for errors
- Ensure proper headers are sent

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 📧 Support

For support, email Elhiouatreda@gmail.com or open an issue on GitHub.

## 🎯 Future Enhancements

- [ ] Payment gateway integration (Stripe, PayPal)
- [ ] Email notifications
- [ ] SMS alerts
- [ ] Mobile app (React Native/Flutter)
- [ ] Advanced analytics dashboard
- [ ] Shipping integration
- [ ] API for third-party integrations
- [ ] Two-factor authentication
- [ ] Wishlist sharing
- [ ] Product recommendations AI



## 🙏 Acknowledgments

- PHP Community
- Bootstrap for responsive design
- Font Awesome for icons
- All contributors and testers

---

**Last Updated**: May 2026  
**Version**: 1.0.0
