<?php
session_start();

// Database credentials
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce');

// Create database connection using PDO
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isSeller() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'seller';
}

function isCustomer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer';
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function isSuperAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && isset($_SESSION['admin_level']) && $_SESSION['admin_level'] === 'super_admin';
}

function requireAdmin() {
    if (!isAdmin()) {
        redirect('login.php');
    }
}

function requireSuperAdmin() {
    if (!isSuperAdmin()) {
        redirect('login.php');
    }
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateId($prefix = '') {
    return $prefix . time() . '_' . rand(1000, 9999);
}

function uploadFile($file, $folder) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    $uploadDir = __DIR__ . "/uploads/$folder/";
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($file['tmp_name']); // More reliable than $_FILES type
    
    if (!in_array($fileType, $allowedTypes)) {
        return false;
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = generateId() . '.' . strtolower($extension);
    $filepath = $uploadDir . $filename;
    $relativePath = "uploads/$folder/" . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $relativePath; // Return relative path for database storage
    }
    
    return false;
}

function formatPrice($price) {
    return '৳' . number_format($price, 2);
}

function getCartCount($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0) 
        FROM ORDER_ITEM oi 
        JOIN `ORDER` o ON oi.order_id = o.order_id 
        WHERE o.cust_id = ? AND o.status = 'incart'
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}
?>
