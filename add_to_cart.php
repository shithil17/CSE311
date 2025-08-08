<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    $_SESSION['error'] = "Please login as a customer to add items to cart.";
    redirect('login.php');
}

$pid = isset($_GET['pid']) ? sanitize($_GET['pid']) : '';
$quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;

if (empty($pid)) {
    $_SESSION['error'] = "Invalid product.";
    redirect('products.php');
}

$conn = getDBConnection();

// Check if product exists and has stock
$product_check = $conn->prepare("SELECT pid, p_name, stock, price FROM PRODUCT WHERE pid = ? AND stock > 0");
$product_check->bind_param("s", $pid);
$product_check->execute();
$product_result = $product_check->get_result();

if ($product_result->num_rows == 0) {
    $_SESSION['error'] = "Product not found or out of stock.";
    redirect('products.php');
}

$product = $product_result->fetch_assoc();

// Check if quantity is available
if ($quantity > $product['stock']) {
    $_SESSION['error'] = "Only " . $product['stock'] . " items available in stock.";
    redirect('products.php');
}

// Initialize cart in session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart or update quantity
if (isset($_SESSION['cart'][$pid])) {
    $new_quantity = $_SESSION['cart'][$pid]['quantity'] + $quantity;
    if ($new_quantity > $product['stock']) {
        $_SESSION['error'] = "Cannot add more items. Only " . $product['stock'] . " available.";
    } else {
        $_SESSION['cart'][$pid]['quantity'] = $new_quantity;
        $_SESSION['success'] = "Cart updated successfully!";
    }
} else {
    $_SESSION['cart'][$pid] = [
        'product_name' => $product['p_name'],
        'price' => $product['price'],
        'quantity' => $quantity
    ];
    $_SESSION['success'] = "Product added to cart!";
}

$conn->close();
redirect('cart.php');
?>
