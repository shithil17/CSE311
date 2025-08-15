<?php
// Script to update super admin password
require_once 'config.php';

try {
    $pdo = getDBConnection();
    
    // Hash the password 'superadmin123'
    $new_password = password_hash('superadmin123', PASSWORD_DEFAULT);
    
    // Update the super admin password
    $stmt = $pdo->prepare("UPDATE USERS SET password = ? WHERE email = 'super.admin@gmail.com'");
    $result = $stmt->execute([$new_password]);
    
    if ($result) {
        echo "Super admin password updated successfully!\n";
        echo "Email: super.admin@gmail.com\n";
        echo "Password: superadmin123\n";
    } else {
        echo "Failed to update password.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
