<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$pid = isset($_GET['pid']) ? intval($_GET['pid']) : 0;

if ($pid <= 0) {
    $_SESSION['error'] = "Invalid product.";
    redirect('products.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Check if product exists
$product_check = $conn->prepare("SELECT pid, p_name FROM products WHERE pid = ?");
$product_check->bind_param("i", $pid);
$product_check->execute();
$product_result = $product_check->get_result();

if ($product_result->num_rows == 0) {
    $_SESSION['error'] = "Product not found.";
    redirect('products.php');
}

$product = $product_result->fetch_assoc();

// Check if already in wishlist
$wishlist_check = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND pid = ?");
$wishlist_check->bind_param("ii", $user_id, $pid);
$wishlist_check->execute();

if ($wishlist_check->get_result()->num_rows > 0) {
    $_SESSION['error'] = "Product is already in your wishlist!";
} else {
    // Add to wishlist
    $wishlist_stmt = $conn->prepare("INSERT INTO wishlist (user_id, pid) VALUES (?, ?)");
    $wishlist_stmt->bind_param("ii", $user_id, $pid);
    
    if ($wishlist_stmt->execute()) {
        $_SESSION['success'] = "Product added to wishlist!";
    } else {
        $_SESSION['error'] = "Failed to add product to wishlist.";
    }
}

$conn->close();
redirect('wishlist.php');
?>
