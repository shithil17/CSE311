# ECommerce Store - PHP/MySQL Application

A complete ecommerce web application built with PHP, MySQL, and Bootstrap that implements a comprehensive customer-seller marketplace with advanced features including points-based discount system, order management, and file uploads.

## Features

### For Customers:

-   **User Registration & Login** - Secure registration and login with profile management
-   **Product Browsing** - Advanced product catalog with search, filtering, and sorting
-   **Shopping Cart** - Database-driven cart system with quantity management
-   **Wishlist** - Save favorite products for later purchase
-   **Order Management** - Complete order lifecycle from placement to delivery tracking
-   **Product Reviews** - 5-star rating system with detailed written reviews
-   **Points & Rewards System** - Earn points on purchases and redeem for discounts:
    -   Earn 1 point per ৳10 spent
    -   500 points = ৳100 discount
    -   1000 points = ৳500 discount
    -   5000 points = ৳3000 discount
-   **Profile Management** - Upload profile pictures and manage personal information

### For Sellers:

-   **Comprehensive Seller Dashboard** - Analytics overview with sales metrics and statistics
-   **Product Management** - Full CRUD operations for products with image uploads
-   **Store Management** - Multi-store support with individual store profiles
-   **Order Management** - View and manage orders with status updates (processing → shipped → delivered)
-   **Inventory Tracking** - Real-time stock monitoring with low stock alerts
-   **Sales Analytics** - Revenue tracking, order statistics, and performance metrics
-   **Customer Management** - View customer details and order history
-   **Order Status Control** - Update order statuses from processing to delivered

### Advanced Features:

-   **File Upload System** - Secure image uploads for profiles and products with validation
-   **Database-Driven Cart** - Persistent cart using ORDER/ORDER_ITEM tables
-   **Transaction Management** - Atomic operations for order processing and point calculations
-   **Responsive Design** - Bootstrap 5.3 based UI optimized for all devices
-   **Real-time Updates** - Dynamic stock management and instant cart updates
-   **Search & Filter** - Advanced product search with multiple criteria
-   **Order Tracking** - Complete order status tracking from cart to delivery

## Setup Instructions

### Prerequisites:

-   XAMPP (or similar PHP/MySQL environment)
-   PHP 7.4 or higher
-   MySQL 5.7 or higher

### Installation Steps:

1. **Start XAMPP Services**

    - Start Apache and MySQL services in XAMPP Control Panel

2. **Setup Database**

    - Open phpMyAdmin (http://localhost/phpmyadmin)
    - Create a new database named `ecommerce`
    - Run the SQL commands from `db.md` to create tables
    - The application will create sample data automatically    

3. **Deploy Files**

    - Copy all PHP files to your XAMPP `htdocs` directory
    - Or configure your web server to point to this directory

4. **Test Connection**

    - Open `http://localhost/` in your browser
    - The application should load with the homepage
    - Register as a customer or seller to start using the application

## File Structure

```
├── config.php              # Database configuration and helper functions
├── functions.php           # Additional utility functions and validation
├── header.php              # Common header with navigation
├── footer.php              # Common footer
├── index.php               # Homepage with featured products
├── register.php            # User registration for customers and sellers
├── login.php               # User login with session management
├── logout.php              # User logout and session cleanup
├── profile.php             # User profile management with file uploads
├── products.php            # Product listing with advanced search/filter
├── product_detail.php      # Individual product details, reviews, and ratings
├── cart.php                # Database-driven shopping cart management
├── add_to_cart.php         # Add products to cart with stock validation
├── checkout.php            # Order checkout with points redemption system
├── orders.php              # Order history and tracking for customers
├── order_details.php       # Detailed view of individual orders
├── cancel_order.php        # Order cancellation functionality
├── wishlist.php            # Wishlist management
├── add_to_wishlist.php     # Add products to wishlist
├── add_review.php          # Product review and rating system
├── delete_review.php       # Review deletion functionality
├── seller_dashboard.php    # Seller dashboard with analytics
├── seller_orders.php       # Seller order management with status updates
├── seller_products.php     # Seller product management interface
├── add_product.php         # Add new products with image uploads
├── edit_product.php        # Edit existing products (seller-specific)
├── delete_product.php      # Delete products with validation
├── create_store.php        # Store creation for sellers
├── db_connect.php          # Database connection test
├── db.md                   # Complete database schema documentation
├── uploads/                # File upload directory
│   ├── products/           # Product images
│   └── profiles/           # User profile pictures
└── README.md              # This documentation file
```

## Usage Guide

### As a Customer:

1. **Registration & Profile Setup**
   - Register with role "Customer"
   - Upload a profile picture and complete your profile
   - Start earning points immediately on purchases

2. **Shopping Experience**
   - Browse products on the homepage or products page
   - Use search and filters to find specific items
   - Add items to cart or wishlist for later
   - View detailed product information and customer reviews

3. **Checkout & Orders**
   - Proceed to checkout to place orders
   - Apply points-based discounts during checkout
   - Track order status from processing to delivery
   - View complete order history with details

4. **Reviews & Engagement**
   - Leave detailed reviews and ratings for purchased products
   - Build up points for future discounts
   - Manage your wishlist and cart items

### As a Seller:

1. **Store Setup**
   - Register with role "Seller"
   - Create your first store with details
   - Access the comprehensive seller dashboard

2. **Product Management**
   - Add new products with detailed descriptions and images
   - Edit existing products with real-time stock updates
   - Delete products (with validation for existing orders)
   - Monitor inventory levels and stock alerts

3. **Order Management**
   - View all orders for your products
   - Update order statuses (processing → shipped → delivered)
   - Track customer information and order details
   - Filter and search through orders

4. **Analytics & Insights**
   - View sales analytics and revenue tracking
   - Monitor product performance and customer reviews
   - Track order statistics and fulfillment metrics

## Database Schema

The application implements a comprehensive ecommerce database with inheritance model:

### Core Tables:
-   **USERS** - Base user information (customers and sellers)
-   **CUSTOMER** - Customer-specific data with points system
-   **SELLER** - Seller-specific data with company information
-   **STORE** - Multi-store support for sellers
-   **PRODUCT** - Product catalog with stock management
-   **ORDER** - Order tracking with status management
-   **ORDER_ITEM** - Individual items within orders
-   **REVIEW** - Product reviews and ratings system
-   **WAREHOUSES** - Warehouse management system
-   **STORE_WAREHOUSE** - Store-warehouse relationships

### Key Features:
-   Inheritance model (USERS → CUSTOMER/SELLER)
-   VARCHAR primary keys for flexibility
-   Comprehensive foreign key relationships
-   Order status tracking (incart → processing → shipped → delivered)
-   Points-based loyalty system integration

## Technologies Used

-   **Backend:** PHP 8.0+ with PDO for database operations
-   **Database:** MySQL 8.0+ with comprehensive schema design
-   **Frontend:** HTML5, CSS3, Bootstrap 5.3 for responsive design
-   **Icons:** Bootstrap Icons for consistent UI elements
-   **Session Management:** PHP Sessions for authentication and cart persistence
-   **File Handling:** Secure image upload system with validation
-   **Architecture:** MVC-inspired structure with separation of concerns

## Key Technical Features

-   **PDO Database Layer** - Secure parameterized queries preventing SQL injection
-   **Transaction Management** - Atomic operations for order processing
-   **File Upload Security** - Image validation and secure storage
-   **Responsive Design** - Mobile-first Bootstrap implementation
-   **Session Security** - Proper session handling and user authentication
-   **Error Handling** - Comprehensive error management and user feedback

## Security Notes

⚠️ **This is a demo application for learning purposes:**

## License

This project is developed for educational purposes as part of CSE311L coursework. Feel free to use, modify, and learn from this implementation.

**Project:** ECommerce Store Application  
**Course:** CSE311L - Database Management Systems Lab  
**Implementation:** Complete marketplace with customer-seller functionality
