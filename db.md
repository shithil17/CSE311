```sql
DROP DATABASE IF EXISTS ecommerce;
CREATE DATABASE ecommerce;
USE ecommerce;

CREATE TABLE USERS (
    user_id VARCHAR(50) PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    country VARCHAR(50),
    city VARCHAR(50),
    postal_code VARCHAR(20),
    profile_picture VARCHAR(255),
    password VARCHAR(255) NOT NULL
);

CREATE TABLE ADMIN (
    user_id VARCHAR(50) PRIMARY KEY,
    admin_level ENUM('super_admin', 'admin') DEFAULT 'admin',
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

-- Insert into USERS table
INSERT INTO USERS (
    user_id, first_name, last_name, email, phone, country, city, postal_code, profile_picture, password
) VALUES (
    'user_1755244995_4053', 
    'Super', 
    'Admin', 
    'super.admin@gmail.com', 
    '01123456789', 
    'Bangladesh', 
    'Dhaka', 
    '1212', 
    NULL, 
    '$2y$10$8K7zXnRg8VcH3qYPa9E4IutqHjO3UaBdXfU0Jn9yNfGkE8lWZe5bu' -- Password: superadmin123
);

-- Insert into ADMIN table
INSERT INTO ADMIN (user_id, admin_level) 
VALUES ('user_1755244995_4053', 'super_admin');

CREATE TABLE CUSTOMER (
    user_id VARCHAR(50) PRIMARY KEY,
    points INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE SELLER (
    user_id VARCHAR(50) PRIMARY KEY,
    company_name VARCHAR(100),
    is_approved BOOLEAN DEFAULT FALSE,
    approved_by VARCHAR(50) NULL,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES ADMIN(user_id)
);

CREATE TABLE STORE (
    store_id VARCHAR(50) PRIMARY KEY,
    seller_id VARCHAR(50) NOT NULL,
    store_name VARCHAR(100) NOT NULL,
    is_approved BOOLEAN DEFAULT FALSE,
    approved_by VARCHAR(50) NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLER(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES ADMIN(user_id)
);

CREATE TABLE PRODUCT (
    pid VARCHAR(50) PRIMARY KEY,
    p_name VARCHAR(100) NOT NULL,
    description TEXT,
    stock INT DEFAULT 0,
    price DECIMAL(10,2) NOT NULL,
    tags VARCHAR(255),
    store_id VARCHAR(50) NOT NULL,
    product_image VARCHAR(255),
    FOREIGN KEY (store_id) REFERENCES STORE(store_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE `ORDER` (
    order_id VARCHAR(50) PRIMARY KEY,
    cust_id VARCHAR(50) NOT NULL,
    status ENUM('incart', 'processing', 'shipped', 'delivered') NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    last_updated DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cust_id) REFERENCES CUSTOMER(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE ORDER_ITEM (
    order_id VARCHAR(50) NOT NULL,
    pid VARCHAR(50) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, pid),
    FOREIGN KEY (order_id) REFERENCES `ORDER`(order_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (pid) REFERENCES PRODUCT(pid)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE WAREHOUSES (
    warehouse_id VARCHAR(50) PRIMARY KEY,
    phone VARCHAR(20),
    country VARCHAR(50),
    city VARCHAR(50),
    postal_code VARCHAR(20),
    area VARCHAR(50),
    is_approved BOOLEAN DEFAULT FALSE,
    approved_by VARCHAR(50) NULL,
    FOREIGN KEY (approved_by) REFERENCES ADMIN(user_id)
);

CREATE TABLE STORE_WAREHOUSE (
    store_id VARCHAR(50) NOT NULL,
    warehouse_id VARCHAR(50) NOT NULL,
    PRIMARY KEY (store_id, warehouse_id),
    FOREIGN KEY (store_id) REFERENCES STORE(store_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (warehouse_id) REFERENCES WAREHOUSES(warehouse_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE REVIEW (
    customer_id VARCHAR(50) NOT NULL,
    product_id VARCHAR(50) NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    PRIMARY KEY (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES CUSTOMER(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCT(pid)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE WISHLIST (
    customer_id VARCHAR(50) NOT NULL,
    product_id VARCHAR(50) NOT NULL,
    PRIMARY KEY (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES CUSTOMER(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCT(pid)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);
```
