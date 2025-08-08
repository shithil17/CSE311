<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $pid = sanitize($_POST['pid']);
    $rating = intval($_POST['rating']);
    $comment = sanitize($_POST['review_text']);
    
    // Check if user already reviewed this product
    $check_review = $conn->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
    $check_review->bind_param("ss", $user_id, $pid);
    $check_review->execute();
    
    if ($check_review->get_result()->num_rows > 0) {
        $_SESSION['error'] = "You have already reviewed this product!";
    } else {
        // Add review
        $review_stmt = $conn->prepare("INSERT INTO REVIEW (customer_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
        $review_stmt->bind_param("ssis", $user_id, $pid, $rating, $comment);
        
        if ($review_stmt->execute()) {
            $_SESSION['success'] = "Review added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add review. Please try again.";
        }
    }
    
    $conn->close();
}

redirect('product_detail.php?pid=' . urlencode($_POST['pid']));
?>
