# ECommerce Store - PHP/MySQL Application

A complete ecommerce web application built with PHP, MySQL, and Bootstrap that implements all the functionality from the database schema.

## Features

### For Customers:
- **User Registration & Login** - Register as a customer and login to access shopping features
- **Product Browsing** - View all products with search, filtering, and sorting options
- **Shopping Cart** - Add products to cart, update quantities, and proceed to checkout
- **Wishlist** - Save favorite products for later purchase
- **Order Management** - Place orders and view order history with status tracking
- **Product Reviews** - Rate and review products you've purchased

### For Sellers:
- **Seller Dashboard** - Overview of products, sales, and recent orders
- **Product Management** - Add, edit, and delete products
- **Inventory Tracking** - Monitor stock levels and get low stock alerts
- **Sales Analytics** - View total sales and order statistics

### General Features:
- **Responsive Design** - Bootstrap-based UI that works on all devices
- **Real-time Stock Management** - Automatic stock updates when orders are placed
- **Review System** - 5-star rating system with written reviews
- **Search & Filter** - Search products by name, description, or tags

## Setup Instructions

### Prerequisites:
- XAMPP (or similar PHP/MySQL environment)
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Installation Steps:

1. **Start XAMPP Services**
   - Start Apache and MySQL services in XAMPP Control Panel

2. **Setup Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the `setup_database.sql` file or run the SQL commands from `db.md`
   - This will create the `ecommerce` database with sample data

3. **Deploy Files**
   - Copy all PHP files to your XAMPP `htdocs` directory
   - Or configure your web server to point to this directory

4. **Test Connection**
   - Open `http://localhost/db_connect.php` in your browser
   - You should see "Connected successfully to the ecommerce database!"

5. **Access the Application**
   - Navigate to `http://localhost/index.php` (or just `http://localhost/` if in root)
   - Register as a customer or seller to start using the application

## File Structure

```
├── config.php              # Database configuration and helper functions
├── header.php              # Common header with navigation
├── footer.php              # Common footer
├── index.php               # Homepage with featured products
├── register.php            # User registration
├── login.php               # User login
├── logout.php              # User logout
├── products.php            # Product listing with search/filter
├── product_detail.php      # Individual product details and reviews
├── cart.php                # Shopping cart management
├── add_to_cart.php         # Add product to cart
├── checkout.php            # Order checkout process
├── orders.php              # Order history for customers
├── wishlist.php            # Wishlist management
├── add_to_wishlist.php     # Add product to wishlist
├── add_review.php          # Add product review
├── seller_dashboard.php    # Seller dashboard and analytics
├── add_product.php         # Add new product (sellers)
├── db_connect.php          # Database connection test
├── setup_database.sql      # Database setup script
└── db.md                   # Database schema documentation
```

## Sample Users (from setup_database.sql)

### Customers:
- **Email:** john@example.com (John Doe)
- **Email:** mike@example.com (Mike Wilson)

### Sellers:
- **Email:** jane@example.com (Jane Smith)
- **Email:** sarah@example.com (Sarah Brown)

*Note: This is a demo application with simplified login (email only, no passwords)*

## Usage Guide

### As a Customer:
1. Register with role "Customer"
2. Browse products on the homepage or products page
3. Add items to cart or wishlist
4. Proceed to checkout to place orders
5. View your order history
6. Leave reviews for products

### As a Seller:
1. Register with role "Seller"
2. Access the seller dashboard
3. Add new products with details
4. Monitor inventory and sales
5. View recent orders for your products

## Database Schema

The application implements a complete ecommerce database with:
- **Users** (customers and sellers)
- **Products** with stock management
- **Orders** and **Order Items** for purchase tracking
- **Wishlist** for saving favorite products
- **Reviews** with rating system

## Technologies Used

- **Backend:** PHP 7.4+, MySQL
- **Frontend:** HTML5, CSS3, Bootstrap 5.3
- **Icons:** Bootstrap Icons
- **Session Management:** PHP Sessions for cart and user authentication

## Security Notes

⚠️ **This is a demo application for learning purposes:**
- No password authentication (simplified login)
- No payment processing
- No file upload validation
- No input sanitization beyond basic HTML escaping

For production use, implement proper:
- Password hashing and authentication
- Input validation and sanitization
- CSRF protection
- SQL injection prevention
- File upload security

## License

This project is for educational purposes. Feel free to use and modify as needed.
