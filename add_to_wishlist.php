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

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    // Check if product exists
    $product_check = $pdo->prepare("SELECT pid, p_name FROM PRODUCT WHERE pid = ?");
    $product_check->execute([$pid]);
    $product = $product_check->fetch();

    if (!$product) {
        $_SESSION['error'] = "Product not found.";
        redirect('products.php');
    }

    // Check if already in wishlist
    $wishlist_check = $pdo->prepare("SELECT * FROM WISHLIST WHERE customer_id = ? AND product_id = ?");
    $wishlist_check->execute([$user_id, $pid]);

    if ($wishlist_check->fetch()) {
        $_SESSION['error'] = "Product is already in your wishlist!";
    } else {
        // Add to wishlist
        $wishlist_stmt = $pdo->prepare("INSERT INTO WISHLIST (customer_id, product_id) VALUES (?, ?)");
        
        if ($wishlist_stmt->execute([$user_id, $pid])) {
            $_SESSION['success'] = "Product added to wishlist!";
        } else {
            $_SESSION['error'] = "Failed to add product to wishlist.";
        }
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
}
redirect('wishlist.php');
?>
