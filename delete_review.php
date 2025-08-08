<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_review'])) {
    $pdo = getDBConnection();
    $user_id = $_SESSION['user_id'];
    $pid = sanitize($_POST['pid']);
    
    // Validate product ID
    if (empty($pid)) {
        $_SESSION['error'] = "Invalid product.";
        redirect('products.php');
        exit;
    }
    
    try {
        // Verify the review exists and belongs to the current user
        $check_review = $pdo->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
        $check_review->execute([$user_id, $pid]);
        $review = $check_review->fetch();
        
        if (!$review) {
            $_SESSION['error'] = "Review not found or you don't have permission to delete it.";
        } else {
            // Delete the review
            $delete_stmt = $pdo->prepare("DELETE FROM REVIEW WHERE customer_id = ? AND product_id = ?");
            
            if ($delete_stmt->execute([$user_id, $pid])) {
                $_SESSION['success'] = "Your review has been deleted successfully.";
            } else {
                $_SESSION['error'] = "Failed to delete review. Please try again.";
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    // Determine redirect location
    $redirect_to = isset($_POST['redirect_to']) ? sanitize($_POST['redirect_to']) : 'product';
    
    if ($redirect_to === 'profile') {
        redirect('profile.php#my-reviews');
    } else {
        redirect('product_detail.php?pid=' . urlencode($pid) . '#reviews');
    }
} else {
    // Invalid request
    $_SESSION['error'] = "Invalid request.";
    redirect('products.php');
}
?>
