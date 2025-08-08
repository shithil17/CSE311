<?php
require_once 'config.php';

if (!isCustomer()) {
    $_SESSION['error'] = "Please login as a customer to add items to cart.";
    redirect('login.php');
}

$pdo = getDBConnection();
$customer_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = sanitize($_POST['product_id']);
    $quantity = intval($_POST['quantity']) ?: 1;
} elseif (isset($_GET['pid'])) {
    $product_id = sanitize($_GET['pid']);
    $quantity = 1;
} else {
    redirect('products.php');
}
    
    // Check if product exists and has sufficient stock
    $stmt = $pdo->prepare("SELECT pid, p_name, price, stock FROM PRODUCT WHERE pid = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = "Product not found.";
        redirect('products.php');
    }
    
    if ($product['stock'] < $quantity) {
        $_SESSION['error'] = "Only " . $product['stock'] . " items available in stock.";
        redirect($_SERVER['HTTP_REFERER'] ?: 'products.php');
    }
    
    try {
        // Get or create cart order
        $stmt = $pdo->prepare("SELECT order_id FROM `ORDER` WHERE cust_id = ? AND status = 'incart'");
        $stmt->execute([$customer_id]);
        $order = $stmt->fetch();
        
        if (!$order) {
            // Create new cart order
            $order_id = generateId('order_');
            $stmt = $pdo->prepare("INSERT INTO `ORDER` (order_id, cust_id, status) VALUES (?, ?, 'incart')");
            $stmt->execute([$order_id, $customer_id]);
        } else {
            $order_id = $order['order_id'];
        }
        
        // Check if item already in cart
        $stmt = $pdo->prepare("SELECT quantity FROM ORDER_ITEM WHERE order_id = ? AND pid = ?");
        $stmt->execute([$order_id, $product_id]);
        $existing_item = $stmt->fetch();
        
        if ($existing_item) {
            // Update quantity
            $new_quantity = $existing_item['quantity'] + $quantity;
            if ($new_quantity > $product['stock']) {
                $_SESSION['error'] = "Cannot add more items. Only " . $product['stock'] . " available.";
                redirect($_SERVER['HTTP_REFERER'] ?: 'products.php');
            }
            
            $stmt = $pdo->prepare("UPDATE ORDER_ITEM SET quantity = ? WHERE order_id = ? AND pid = ?");
            $stmt->execute([$new_quantity, $order_id, $product_id]);
        } else {
            // Add new item to cart
            $stmt = $pdo->prepare("INSERT INTO ORDER_ITEM (order_id, pid, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $product_id, $quantity, $product['price']]);
        }
        
        $_SESSION['success'] = "Product added to cart successfully!";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to add product to cart: " . $e->getMessage();
    }
    
    redirect($_SERVER['HTTP_REFERER'] ?: 'products.php');
?>
