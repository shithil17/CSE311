<?php
require_once 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pdo = getDBConnection();
    
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("
        SELECT u.*, c.user_id as is_customer, c.points, s.user_id as is_seller, s.company_name,
               a.user_id as is_admin, a.admin_level
        FROM USERS u 
        LEFT JOIN CUSTOMER c ON u.user_id = c.user_id 
        LEFT JOIN SELLER s ON u.user_id = s.user_id 
        LEFT JOIN ADMIN a ON u.user_id = a.user_id
        WHERE u.email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['profile_picture'] = $user['profile_picture'];
        
        // Determine user type
        if ($user['is_admin']) {
            $_SESSION['user_type'] = 'admin';
            $_SESSION['admin_level'] = $user['admin_level'];
        } elseif ($user['is_customer']) {
            $_SESSION['user_type'] = 'customer';
            $_SESSION['points'] = $user['points'];
        } else {
            $_SESSION['user_type'] = 'seller';
            $_SESSION['company_name'] = $user['company_name'];
        }
        
        $_SESSION['success'] = "Welcome back, " . $user['first_name'] . "!";
        
        // Redirect based on user type
        if ($user['is_admin']) {
            redirect('admin_dashboard.php');
        } elseif ($_SESSION['user_type'] === 'seller') {
            redirect('seller_dashboard.php');
        } else {
            redirect('index.php');
        }
    } else {
        $message = showMessage('Invalid email address or password! Please check your credentials and try again.', 'danger');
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
                        
                        <div class="mb-4">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required 
                                       placeholder="Enter your password">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">
                                    <i class="bi bi-eye" id="password-toggle-icon"></i>
                                </button>
                                <div class="invalid-feedback">Please enter your password</div>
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
                                        <small><strong>Customer:</strong> john@example.com | Password: password123</small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-success me-2"><i class="bi bi-shop"></i></span>
                                        <small><strong>Seller:</strong> jane@example.com | Password: password123</small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-danger me-2"><i class="bi bi-shield-lock"></i></span>
                                        <small><strong>Super Admin:</strong> super.admin@gmail.com</small>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <i class="bi bi-lightbulb me-1"></i>
                                        Click on an account type to auto-fill the form
                                    </small>
                                </div>
                                <div class="mt-2 d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="fillDemoAccount('john@example.com', 'password123')">
                                        <i class="bi bi-person me-1"></i>Customer Demo
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success" onclick="fillDemoAccount('jane@example.com', 'password123')">
                                        <i class="bi bi-shop me-1"></i>Seller Demo
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="fillDemoAccount('super.admin@gmail.com', 'superpassword')">
                                        <i class="bi bi-shield-lock me-1"></i>Admin Demo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const passwordField = document.getElementById('password');
    const toggleIcon = document.getElementById('password-toggle-icon');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.classList.remove('bi-eye');
        toggleIcon.classList.add('bi-eye-slash');
    } else {
        passwordField.type = 'password';
        toggleIcon.classList.remove('bi-eye-slash');
        toggleIcon.classList.add('bi-eye');
    }
}

function fillDemoAccount(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
    
    // Add a visual indication
    const emailField = document.getElementById('email');
    const passwordField = document.getElementById('password');
    
    emailField.classList.add('is-valid');
    passwordField.classList.add('is-valid');
    
    // Show a small notification
    const notification = document.createElement('div');
    notification.className = 'alert alert-info alert-dismissible fade show position-fixed';
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 300px;';
    notification.innerHTML = `
        <i class="bi bi-check-circle me-2"></i>Demo account loaded!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(notification);
    
    // Auto-remove notification after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
});
</script>

<?php include 'footer.php'; ?>
