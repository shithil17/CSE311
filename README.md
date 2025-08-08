# ECommerce Store - PHP/MySQL Application

A complete ecommerce web application built with PHP, MySQL, and Bootstrap that implements a comprehensive database schema with user inheritance, store management, and warehouse tracking.

## Features

### For Customers:
- **User Registration & Login** - Register as a customer and login to access shopping features
- **Product Browsing** - View all products with search, filtering, and sorting options
- **Shopping Cart** - Add products to cart, update quantities, and proceed to checkout
- **Wishlist** - Save favorite products for later purchase
- **Order Management** - Place orders and view order history with status tracking
- **Product Reviews** - Rate and review products you've purchased
- **Points System** - Earn points for purchases (10 currency = 1 point)

### For Sellers:
- **Store Management** - Create and manage your own stores
- **Seller Dashboard** - Overview of products, sales, and recent orders across all stores
- **Product Management** - Add, edit, and delete products within your stores
- **Inventory Tracking** - Monitor stock levels and get low stock alerts
- **Sales Analytics** - View total sales and order statistics

### General Features:
- **Responsive Design** - Bootstrap-based UI that works on all devices
- **Real-time Stock Management** - Automatic stock updates when orders are placed
- **Review System** - 5-star rating system with written reviews
- **Search & Filter** - Search products by name, description, or tags
- **Warehouse Management** - Track inventory across multiple warehouses

## Database Schema

The application implements a comprehensive ecommerce database with:

### Core Entities:
- **USERS** - Base user information (customers and sellers inherit from this)
- **CUSTOMER** - Customer-specific data with points system
- **SELLER** - Seller-specific data with company information
- **STORE** - Stores owned by sellers
- **PRODUCT** - Products belonging to stores
- **ORDER** - Customer orders with status tracking
- **ORDER_ITEM** - Individual items in orders
- **WAREHOUSES** - Inventory storage locations
- **STORE_WAREHOUSE** - Many-to-many relationship between stores and warehouses
- **REVIEW** - Customer reviews for products
- **WISHLIST** - Customer wishlist items

### Key Relationships:
- Customers and Sellers inherit from USERS (generalization)
- Products belong to Stores (not directly to sellers)
- Stores can have multiple Warehouses
- Orders track status: incart, processing, shipped, delivered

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
   - Import the `ecommerce.sql` file to create the database schema
   - Import the `setup_sample_data.sql` file for sample data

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
├── register.php            # User registration (customer/seller)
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
├── create_store.php        # Create new store (sellers)
├── db_connect.php          # Database connection test
├── ecommerce.sql           # Database schema
├── setup_sample_data.sql   # Sample data
├── db.md                   # Database schema documentation
└── ERD Summary.txt         # Entity Relationship Diagram summary
```

## Sample Users (from setup_sample_data.sql)

### Customers:
- **Email:** john@example.com (John Doe)
- **Email:** jane@example.com (Jane Smith)

### Sellers:
- **Email:** bob@example.com (Bob Johnson - Tech Gadgets Inc)
- **Email:** alice@example.com (Alice Brown - Fashion Forward)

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
1. Register with role "Seller" and provide company name
2. Create your first store using the "Create Store" option
3. Add products to your store
4. Access the seller dashboard to monitor sales and inventory
5. View recent orders for your products

## Points System

Customers earn points based on purchases:
- 10 currency spent = 1 point
- 500 points = 100 tk discount
- 1000 points = 500 tk discount  
- 5000 points = 3000 tk discount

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
