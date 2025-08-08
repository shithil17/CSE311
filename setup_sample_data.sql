-- Sample data for the new ecommerce database schema

-- Insert sample users
INSERT INTO USERS (user_id, first_name, last_name, email, phone, country, city, postal_code) VALUES
('user_customer1', 'John', 'Doe', 'john@example.com', '1234567890', 'USA', 'New York', '10001'),
('user_customer2', 'Jane', 'Smith', 'jane@example.com', '0987654321', 'USA', 'Los Angeles', '90210'),
('user_seller1', 'Bob', 'Johnson', 'bob@example.com', '5551234567', 'USA', 'Chicago', '60601'),
('user_seller2', 'Alice', 'Brown', 'alice@example.com', '5559876543', 'USA', 'Houston', '77001');

-- Insert customers
INSERT INTO CUSTOMER (user_id, points) VALUES
('user_customer1', 0),
('user_customer2', 0);

-- Insert sellers
INSERT INTO SELLER (user_id, company_name) VALUES
('user_seller1', 'Tech Gadgets Inc'),
('user_seller2', 'Fashion Forward');

-- Insert stores
INSERT INTO STORE (store_id, seller_id, store_name) VALUES
('store_tech1', 'user_seller1', 'Tech Gadgets Store'),
('store_fashion1', 'user_seller2', 'Fashion Forward Boutique');

-- Insert products
INSERT INTO PRODUCT (pid, p_name, description, stock, price, tags, store_id) VALUES
('prod_laptop1', 'Gaming Laptop', 'High-performance gaming laptop with RTX graphics', 10, 1299.99, 'electronics,laptop,gaming', 'store_tech1'),
('prod_phone1', 'Smartphone Pro', 'Latest smartphone with advanced camera features', 25, 799.99, 'electronics,smartphone,mobile', 'store_tech1'),
('prod_dress1', 'Summer Dress', 'Elegant summer dress perfect for any occasion', 15, 89.99, 'fashion,dress,summer', 'store_fashion1'),
('prod_shoes1', 'Running Shoes', 'Comfortable running shoes for athletes', 30, 129.99, 'fashion,shoes,sports', 'store_fashion1');

-- Insert warehouses
INSERT INTO WAREHOUSES (warehouse_id, phone, country, city, postal_code) VALUES
('warehouse_nyc', '2125550001', 'USA', 'New York', '10001'),
('warehouse_la', '2135550002', 'USA', 'Los Angeles', '90210'),
('warehouse_chi', '3125550003', 'USA', 'Chicago', '60601');

-- Link stores to warehouses
INSERT INTO STORE_WAREHOUSE (store_id, warehouse_id) VALUES
('store_tech1', 'warehouse_nyc'),
('store_tech1', 'warehouse_la'),
('store_fashion1', 'warehouse_chi');

-- Insert sample reviews
INSERT INTO REVIEW (customer_id, product_id, rating, comment) VALUES
('user_customer1', 'prod_laptop1', 5, 'Excellent gaming performance!'),
('user_customer2', 'prod_laptop1', 4, 'Great laptop, fast delivery'),
('user_customer1', 'prod_phone1', 5, 'Amazing camera quality'),
('user_customer2', 'prod_dress1', 4, 'Beautiful dress, perfect fit');

-- Insert sample wishlist items
INSERT INTO WISHLIST (customer_id, product_id) VALUES
('user_customer1', 'prod_shoes1'),
('user_customer2', 'prod_laptop1');

-- Insert sample orders
INSERT INTO `ORDER` (order_id, cust_id, status) VALUES
('order_001', 'user_customer1', 'processing'),
('order_002', 'user_customer2', 'delivered');

-- Insert sample order items
INSERT INTO ORDER_ITEM (order_id, pid, quantity, unit_price) VALUES
('order_001', 'prod_laptop1', 1, 1299.99),
('order_001', 'prod_phone1', 1, 799.99),
('order_002', 'prod_dress1', 2, 89.99); 