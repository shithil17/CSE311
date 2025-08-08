<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pdo = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $pid = sanitize($_POST['pid']);
    $rating = intval($_POST['rating']);
    $comment = sanitize($_POST['review_text']);
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Rating must be between 1 and 5 stars.";
        redirect('product_detail.php?pid=' . urlencode($pid));
        exit;
    }
    
    try {
        // Check if user already reviewed this product
        $check_review = $pdo->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
        $check_review->execute([$user_id, $pid]);
        
        if ($check_review->fetch()) {
            $_SESSION['error'] = "You have already reviewed this product!";
        } else {
            // Verify the user has purchased this product (optional security check)
            $purchase_check = $pdo->prepare("
                SELECT COUNT(*) as purchase_count 
                FROM `ORDER` o 
                JOIN ORDER_ITEM oi ON o.order_id = oi.order_id 
                WHERE o.cust_id = ? AND oi.pid = ? AND o.status IN ('shipped', 'delivered')
            ");
            $purchase_check->execute([$user_id, $pid]);
            $purchase_result = $purchase_check->fetch();
            
            if ($purchase_result['purchase_count'] == 0) {
                $_SESSION['error'] = "You can only review products you have purchased and received.";
            } else {
                // Add review
                $review_stmt = $pdo->prepare("INSERT INTO REVIEW (customer_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
                
                if ($review_stmt->execute([$user_id, $pid, $rating, $comment])) {
                    $_SESSION['success'] = "Thank you! Your review has been added successfully.";
                } else {
                    $_SESSION['error'] = "Failed to add review. Please try again.";
                }
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

redirect('product_detail.php?pid=' . urlencode($_POST['pid']) . '#reviews');
?>
