<?php
// Add created_at column to REVIEW table if it doesn't exist
require_once 'config.php';

try {
    $pdo = getDBConnection();
    
    // Check if created_at column exists
    $check_column = $pdo->query("SHOW COLUMNS FROM REVIEW LIKE 'created_at'");
    
    if ($check_column->rowCount() == 0) {
        // Add created_at column
        $pdo->exec("ALTER TABLE REVIEW ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
        echo "Successfully added created_at column to REVIEW table.\n";
    } else {
        echo "created_at column already exists in REVIEW table.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
