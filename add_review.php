<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $pid = intval($_POST['pid']);
    $rating = intval($_POST['rating']);
    $review_text = sanitize($_POST['review_text']);
    
    // Check if user already reviewed this product
    $check_review = $conn->prepare("SELECT * FROM reviews WHERE user_id = ? AND pid = ?");
    $check_review->bind_param("ii", $user_id, $pid);
    $check_review->execute();
    
    if ($check_review->get_result()->num_rows > 0) {
        $_SESSION['error'] = "You have already reviewed this product!";
    } else {
        // Add review
        $review_stmt = $conn->prepare("INSERT INTO reviews (user_id, pid, rating, review_text) VALUES (?, ?, ?, ?)");
        $review_stmt->bind_param("iiis", $user_id, $pid, $rating, $review_text);
        
        if ($review_stmt->execute()) {
            $_SESSION['success'] = "Review added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add review. Please try again.";
        }
    }
    
    $conn->close();
}

redirect('product_detail.php?pid=' . intval($_POST['pid']));
?>
