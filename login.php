<?php
require_once 'config.php';
$page_title = 'Login - ECommerce Store';
include 'header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pdo = getDBConnection();
    
    $email = sanitize($_POST['email']);
    
    $stmt = $pdo->prepare("
        SELECT u.*, c.user_id as is_customer, c.points, s.user_id as is_seller, s.company_name 
        FROM USERS u 
        LEFT JOIN CUSTOMER c ON u.user_id = c.user_id 
        LEFT JOIN SELLER s ON u.user_id = s.user_id 
        WHERE u.email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['profile_picture'] = $user['profile_picture'];
        $_SESSION['user_type'] = $user['is_customer'] ? 'customer' : 'seller';
        
        if ($user['is_customer']) {
            $_SESSION['points'] = $user['points'];
        } else {
            $_SESSION['company_name'] = $user['company_name'];
        }
        
        $_SESSION['success'] = "Welcome back, " . $user['first_name'] . "!";
        
        if ($_SESSION['user_type'] === 'seller') {
            redirect('seller_dashboard.php');
        } else {
            redirect('index.php');
        }
    } else {
        $message = showMessage('Invalid email address! Please check your email and try again.', 'danger');
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h3 class="text-center mb-0">Login</h3>
            </div>
            <div class="card-body p-4">
                <?php echo $message; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" required 
                                   placeholder="Enter your email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <p class="mb-0">Don't have an account? 
                        <a href="register.php" class="text-decoration-none fw-bold">Register here</a>
                    </p>
                </div>
                
                <div class="mt-4">
                    <div class="alert alert-info">
                        <h6><i class="bi bi-info-circle"></i> Demo Accounts:</h6>
                        <small>
                            <strong>Customer:</strong> john@example.com<br>
                            <strong>Seller:</strong> jane@example.com
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
