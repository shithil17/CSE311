<?php
echo "PHP is working!<br>";
echo "PHP Version: " . phpversion();

// Test database connection
$host = 'localhost';
$dbname = 'ecommerce';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    echo "<br>Database connection: SUCCESS!";
} catch(PDOException $e) {
    echo "<br>Database connection failed: " . $e->getMessage();
}
?>