<?php
require_once 'config.php';

function showMessage($message, $type = 'info') {
    return "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

function calculatePoints($amount) {
    return floor($amount / 10); // 1 point per 10 currency spent
}

function getDiscountFromPoints($points) {
    if ($points >= 5000) {
        return 3000; // 3000 tk discount for 5000 points
    } elseif ($points >= 1000) {
        return 500; // 500 tk discount for 1000 points  
    } elseif ($points >= 500) {
        return 100; // 100 tk discount for 500 points
    }
    return 0;
}

function getStoreByUser($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM STORE WHERE seller_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductRating($productId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM REVIEW WHERE product_id = ?");
    $stmt->execute([$productId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return [
        'avg_rating' => round($result['avg_rating'], 1),
        'review_count' => $result['review_count']
    ];
}

function validateImageUpload($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return "File is too large.";
            case UPLOAD_ERR_PARTIAL:
                return "File was only partially uploaded.";
            case UPLOAD_ERR_NO_FILE:
                return "No file was uploaded.";
            case UPLOAD_ERR_NO_TMP_DIR:
                return "Missing temporary folder.";
            case UPLOAD_ERR_CANT_WRITE:
                return "Failed to write file to disk.";
            default:
                return "Unknown upload error.";
        }
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        return "File too large. Maximum size is 5MB.";
    }
    
    // Check if file is actually an image
    $fileType = mime_content_type($file['tmp_name']);
    if (!in_array($fileType, $allowedTypes)) {
        return "Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.";
    }
    
    // Additional security check
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return "Invalid image file.";
    }
    
    return true;
}

function renderStars($rating, $maxStars = 5) {
    $stars = '';
    $rating = round($rating);
    for ($i = 1; $i <= $maxStars; $i++) {
        if ($i <= $rating) {
            $stars .= '<i class="bi bi-star-fill text-warning"></i>';
        } else {
            $stars .= '<i class="bi bi-star text-muted"></i>';
        }
    }
    return $stars;
}

function truncateText($text, $length = 100) {
    return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
}

function getUserInfo($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT u.*, c.points, s.company_name 
        FROM USERS u 
        LEFT JOIN CUSTOMER c ON u.user_id = c.user_id 
        LEFT JOIN SELLER s ON u.user_id = s.user_id 
        WHERE u.user_id = ?
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function checkUserExists($email) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT user_id FROM USERS WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetchColumn();
}

function updateUserPoints($userId, $pointsToAdd) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE CUSTOMER SET points = points + ? WHERE user_id = ?");
    $stmt->execute([$pointsToAdd, $userId]);
}

function getOrderTotal($orderId) {
    $pdo = getDBConnection();
    // Get the stored total_amount from ORDER table (includes discounts)
    $stmt = $pdo->prepare("SELECT total_amount FROM `ORDER` WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $result = $stmt->fetchColumn();
    
    // If no stored total (for old orders), fall back to calculating from items
    if ($result === false || $result === null) {
        $stmt = $pdo->prepare("SELECT SUM(quantity * unit_price) as total FROM ORDER_ITEM WHERE order_id = ?");
        $stmt->execute([$orderId]);
        return $stmt->fetchColumn() ?: 0;
    }
    
    return $result;
}

function displayImage($imagePath, $defaultImage = 'https://via.placeholder.com/300x300?text=No+Image') {
    // If no image path provided, return default
    if (empty($imagePath)) {
        return $defaultImage;
    }
    
    // If it's already a full URL, return as is
    if (strpos($imagePath, 'http') === 0) {
        return $imagePath;
    }
    
    // For local paths, check if file exists
    $fullPath = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($imagePath, '/');
    
    // In XAMPP on Windows, the document root is C:\xampp\htdocs
    // So we need to construct the path correctly
    $htdocsPath = 'C:\xampp\htdocs\\' . str_replace('/', '\\', ltrim($imagePath, '/'));
    
    if (file_exists($htdocsPath)) {
        // Return the web-accessible path (relative to document root)
        return '/' . ltrim($imagePath, '/');
    }
    
    // If file doesn't exist, return default placeholder
    return $defaultImage;
}
?>
