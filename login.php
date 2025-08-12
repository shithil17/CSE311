<?php
require_once 'config.php';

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

$page_title = 'Login - ECommerce Store';
include 'header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Login</li>
                </ol>
            </nav>
            
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-primary text-white py-3">
                    <h3 class="text-center mb-0 fw-bold"><i class="bi bi-person-circle me-2"></i>Login</h3>
                </div>
                <div class="card-body p-4">
                    <?php echo $message; ?>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       placeholder="Enter your email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                <div class="invalid-feedback">Please enter a valid email address</div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg fw-medium">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-4">
                        <p class="mb-0">Don't have an account? 
                            <a href="register.php" class="text-decoration-none fw-bold text-primary">Register here</a>
                        </p>
                    </div>
                    
                    <div class="mt-4">
                        <div class="card bg-light border-0 rounded-3">
                            <div class="card-body">
                                <h6 class="d-flex align-items-center mb-3">
                                    <i class="bi bi-info-circle-fill text-primary me-2"></i>
                                    <span>Demo Accounts</span>
                                </h6>
                                <div class="d-flex flex-column gap-2">
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-primary me-2"><i class="bi bi-person"></i></span>
                                        <span><strong>Customer:</strong> john@example.com</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-success me-2"><i class="bi bi-shop"></i></span>
                                        <span><strong>Seller:</strong> jane@example.com</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Security Notice -->
            <div class="text-center mt-4">
                <p class="text-muted small">
                    <i class="bi bi-shield-lock me-1"></i>
                    Your connection to this site is secure and encrypted
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
