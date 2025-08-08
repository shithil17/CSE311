<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$pid = isset($_GET['pid']) ? sanitize($_GET['pid']) : '';

if (empty($pid)) {
    $_SESSION['error'] = "Invalid product.";
    redirect('products.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Check if product exists
$product_check = $conn->prepare("SELECT pid, p_name FROM PRODUCT WHERE pid = ?");
$product_check->bind_param("s", $pid);
$product_check->execute();
$product_result = $product_check->get_result();

if ($product_result->num_rows == 0) {
    $_SESSION['error'] = "Product not found.";
    redirect('products.php');
}

$product = $product_result->fetch_assoc();

// Check if already in wishlist
$wishlist_check = $conn->prepare("SELECT * FROM WISHLIST WHERE customer_id = ? AND product_id = ?");
$wishlist_check->bind_param("ss", $user_id, $pid);
$wishlist_check->execute();

if ($wishlist_check->get_result()->num_rows > 0) {
    $_SESSION['error'] = "Product is already in your wishlist!";
} else {
    // Add to wishlist
    $wishlist_stmt = $conn->prepare("INSERT INTO WISHLIST (customer_id, product_id) VALUES (?, ?)");
    $wishlist_stmt->bind_param("ss", $user_id, $pid);
    
    if ($wishlist_stmt->execute()) {
        $_SESSION['success'] = "Product added to wishlist!";
    } else {
        $_SESSION['error'] = "Failed to add product to wishlist.";
    }
}

$conn->close();
redirect('wishlist.php');
?>
