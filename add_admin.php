<?php
require_once 'config.php';
require_once 'functions.php';

// Require super admin access
requireSuperAdmin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pdo = getDBConnection();
    
    // Generate unique user ID
    $user_id = generateId('user_');
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize($_POST['phone']);
    $country = sanitize($_POST['country']);
    $city = sanitize($_POST['city']);
    $postal_code = sanitize($_POST['postal_code']);
    $admin_level = sanitize($_POST['admin_level']);
    
    // Validate password
    if (empty($password)) {
        $message = showMessage('Password is required.', 'danger');
    } elseif (strlen($password) < 8) {
        $message = showMessage('Password must be at least 8 characters long.', 'danger');
    } elseif ($password !== $confirm_password) {
        $message = showMessage('Passwords do not match.', 'danger');
    } else {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Handle profile picture upload
        $profile_picture = null;
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadFile($_FILES['profile_picture'], 'profiles');
            if ($upload_result) {
                $profile_picture = $upload_result;
            } else {
                $message = showMessage('Profile picture upload failed. Please try again.', 'warning');
            }
        }
        
        // Check if email already exists
        if (checkUserExists($email)) {
            $message = showMessage('Email already exists! Please use a different email.', 'danger');
        } else {
            try {
                $pdo->beginTransaction();
                
                // Insert into USERS table
                $stmt = $pdo->prepare("INSERT INTO USERS (user_id, first_name, last_name, email, password, phone, country, city, postal_code, profile_picture) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $first_name, $last_name, $email, $hashed_password, $phone, $country, $city, $postal_code, $profile_picture]);
                
                // Insert into ADMIN table
                $stmt = $pdo->prepare("INSERT INTO ADMIN (user_id, admin_level) VALUES (?, ?)");
                $stmt->execute([$user_id, $admin_level]);
                
                $pdo->commit();
                $message = showMessage("Admin account created successfully! Email: $email", 'success');
                
                // Clear form data on success
                $_POST = [];
                
            } catch (Exception $e) {
                $pdo->rollback();
                $message = showMessage('Admin creation failed: ' . $e->getMessage(), 'danger');
            }
        }
    }
}

$page_title = 'Add Admin - ECommerce Store';
include 'header.php';
?>

<link rel="stylesheet" href="css/admin_dashboard.css">

<div class="container-fluid px-4">
    <div class="row">
        <!-- Modern Sidebar -->
        <div class="col-md-3 col-lg-2">
            <div class="admin-sidebar">
                <div class="card-header text-white">
                    <h6 class="mb-0"><i class="bi bi-gear-fill me-2"></i>Admin Panel</h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="admin_dashboard.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    <a href="manage_users.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-people me-2"></i>Manage Users
                    </a>
                    <a href="manage_products.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-box-seam me-2"></i>Manage Products
                    </a>
                    <a href="add_admin.php" class="list-group-item list-group-item-action active">
                        <i class="bi bi-person-plus-fill me-2"></i>Add Admin
                    </a>
                    <a href="manage_admins.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-shield-lock me-2"></i>Manage Admins
                    </a>
                    <a href="manage_sellers.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-shop me-2"></i>Manage Sellers
                    </a>
                    <a href="manage_stores.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-building me-2"></i>Manage Stores
                    </a>
                    <a href="manage_warehouses.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-truck me-2"></i>Manage Warehouses
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Add Admin</li>
                </ol>
            </nav>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="admin-modern-card">
                        <div class="admin-card-header-modern py-4" style="background: var(--admin-gradient-danger);">
                            <h3 class="text-center mb-0 fw-bold text-white">
                                <i class="bi bi-shield-plus me-2"></i>Add New Admin
                            </h3>
                            <p class="text-center mb-0 mt-2 text-white opacity-75">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Super Admin Access Required
                            </p>
                        </div>
                        <div class="card-body p-4">
                            <?php echo $message; ?>
                            
                            <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                                <h5 class="mb-4 border-bottom pb-2">
                                    <i class="bi bi-person me-2 text-danger"></i>Admin Information
                                </h5>
                                
                                <div class="row g-3">
                                    <div class="col-md-6 mb-3">
                                        <label for="first_name" class="form-label fw-medium">
                                            First Name <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                                   required maxlength="50" 
                                                   value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                                            <div class="invalid-feedback">Please enter first name</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="last_name" class="form-label fw-medium">
                                            Last Name <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                                   required maxlength="50" 
                                                   value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                                            <div class="invalid-feedback">Please enter last name</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-medium">
                                        Email Address <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               required maxlength="100" 
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                        <div class="invalid-feedback">Please enter a valid email address</div>
                                    </div>
                                </div>
                                
                                <div class="row g-3">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label fw-medium">
                                            Password <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                            <input type="password" class="form-control" id="password" name="password" 
                                                   required minlength="8" placeholder="Enter password">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('password')">
                                                <i class="bi bi-eye" id="password-toggle-icon"></i>
                                            </button>
                                            <div class="invalid-feedback">Password must be at least 8 characters long</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="confirm_password" class="form-label fw-medium">
                                            Confirm Password <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                   required placeholder="Confirm password">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">
                                                <i class="bi bi-eye" id="confirm_password-toggle-icon"></i>
                                            </button>
                                            <div class="invalid-feedback">Please confirm your password</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="admin_level" class="form-label fw-medium">
                                        Admin Level <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                                        <select class="form-select" id="admin_level" name="admin_level" required>
                                            <option value="">Select admin level</option>
                                            <option value="admin" <?php echo (isset($_POST['admin_level']) && $_POST['admin_level'] === 'admin') ? 'selected' : ''; ?>>
                                                Normal Admin
                                            </option>
                                            <option value="super_admin" <?php echo (isset($_POST['admin_level']) && $_POST['admin_level'] === 'super_admin') ? 'selected' : ''; ?>>
                                                Super Admin
                                            </option>
                                        </select>
                                        <div class="invalid-feedback">Please select an admin level</div>
                                    </div>
                                    <div class="form-text">
                                        <small>
                                            <i class="bi bi-info-circle me-1"></i>
                                            <strong>Normal Admin:</strong> Can manage users, products, orders. 
                                            <strong>Super Admin:</strong> Can also manage admins.
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label fw-medium">Phone Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               maxlength="20" 
                                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                    </div>
                                </div>
                                
                                <h5 class="mb-4 mt-4 border-bottom pb-2">
                                    <i class="bi bi-geo-alt me-2 text-danger"></i>Address Information
                                </h5>
                                
                                <div class="row g-3">
                                    <div class="col-md-6 mb-3">
                                        <label for="country" class="form-label fw-medium">Country</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-globe"></i></span>
                                            <input type="text" class="form-control" id="country" name="country" 
                                                   maxlength="50" 
                                                   value="<?php echo isset($_POST['country']) ? htmlspecialchars($_POST['country']) : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="city" class="form-label fw-medium">City</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-building"></i></span>
                                            <input type="text" class="form-control" id="city" name="city" 
                                                   maxlength="50" 
                                                   value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="postal_code" class="form-label fw-medium">Postal Code</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-mailbox"></i></span>
                                        <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                               maxlength="20" 
                                               value="<?php echo isset($_POST['postal_code']) ? htmlspecialchars($_POST['postal_code']) : ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="profile_picture" class="form-label fw-medium">Profile Picture</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-image"></i></span>
                                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                                    </div>
                                    <div class="form-text">
                                        <i class="bi bi-info-circle me-1"></i>
                                        Optional. Max file size: 5MB. Supported formats: JPEG, PNG, GIF, WebP
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn btn-danger btn-lg fw-medium">
                                        <i class="bi bi-shield-plus me-2"></i>Create Admin Account
                                    </button>
                                </div>
                            </form>
                            
                            <div class="text-center mt-4">
                                <a href="admin_dashboard.php" class="text-decoration-none">
                                    <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
                                </a>
                                <span class="mx-2">|</span>
                                <a href="manage_admins.php" class="text-decoration-none">
                                    <i class="bi bi-people-fill me-1"></i>Manage Admins
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Warning Notice -->
                    <div class="admin-alert-modern mt-4 p-4">
                        <h6><i class="bi bi-exclamation-triangle-fill me-2 text-danger"></i>Important Security Notice</h6>
                        <ul class="mb-0">
                            <li>Only create admin accounts for trusted personnel</li>
                            <li>Super Admins have full access to manage users, products, warehouses, and other admins</li>
                            <li>Normal Admins can only manage sellers, stores, and warehouses</li>
                            <li>All admin activities should be monitored and logged</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const passwordField = document.getElementById(fieldId);
    const toggleIcon = document.getElementById(fieldId + '-toggle-icon');
    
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

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.needs-validation');
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    // Password confirmation validation
    function validatePasswordMatch() {
        if (passwordField.value !== confirmPasswordField.value) {
            confirmPasswordField.setCustomValidity('Passwords do not match');
            confirmPasswordField.classList.add('is-invalid');
        } else {
            confirmPasswordField.setCustomValidity('');
            confirmPasswordField.classList.remove('is-invalid');
        }
    }
    
    // Real-time password validation
    passwordField.addEventListener('input', function() {
        if (this.value.length >= 8) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        }
        
        if (confirmPasswordField.value) {
            validatePasswordMatch();
        }
    });
    
    confirmPasswordField.addEventListener('input', validatePasswordMatch);
    
    // Form submission validation
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            validatePasswordMatch();
            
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
