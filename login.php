<?php
require_once 'config.php';
$page_title = 'Login - ECommerce Store';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $email = sanitize($_POST['email']);
    
    // Check if user exists and determine their role
    $stmt = $conn->prepare("
        SELECT u.user_id, u.first_name, u.last_name, u.email,
               CASE 
                   WHEN c.user_id IS NOT NULL THEN 'customer'
                   WHEN s.user_id IS NOT NULL THEN 'seller'
                   ELSE NULL
               END as role
        FROM USERS u
        LEFT JOIN CUSTOMER c ON u.user_id = c.user_id
        LEFT JOIN SELLER s ON u.user_id = s.user_id
        WHERE u.email = ?
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        
        $_SESSION['success'] = "Welcome back, " . $user['first_name'] . "!";
        
        if ($user['role'] === 'seller') {
            redirect('seller_dashboard.php');
        } else {
            redirect('index.php');
        }
    } else {
        $_SESSION['error'] = "Invalid email address!";
    }
    
    $conn->close();
}

include 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="text-center">Login</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Login</button>
                    </div>
                </form>
                
                <div class="text-center mt-3">
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
