<?php
// Database credentials
$host = 'localhost';
$port = 3306;
$user = 'root';
$password = '';
$dbname = 'ecommerce';

// Create connection
$conn = new mysqli($host, $user, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    $status = "<span style='color:red;'>Connection failed: " . $conn->connect_error . "</span>";
} else {
    $status = "<span style='color:green;'>Connected successfully to the ecommerce database!</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Connection Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .container { max-width: 500px; margin: auto; padding: 30px; border: 1px solid #ccc; border-radius: 8px; background: #f9f9f9; }
        h2 { color: #333; }
    </style>
</head>
<body>
    <div class="container">
        <h2>MySQL Connection Status</h2>
        <p><?php echo $status; ?></p>
    </div>
</body>
</html>
<?php
$conn->close();
?>
