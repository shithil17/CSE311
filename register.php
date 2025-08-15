<?php
require_once 'config.php';
require_once 'functions.php';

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
    $user_type = sanitize($_POST['user_type']);
    $company_name = isset($_POST['company_name']) ? sanitize($_POST['company_name']) : null;
    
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
                
                // Insert into CUSTOMER or SELLER table
                if ($user_type === 'customer') {
                    $stmt = $pdo->prepare("INSERT INTO CUSTOMER (user_id, points) VALUES (?, 0)");
                    $stmt->execute([$user_id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO SELLER (user_id, company_name) VALUES (?, ?)");
                    $stmt->execute([$user_id, $company_name]);
                }
                
                $pdo->commit();
                $_SESSION['success'] = "Registration successful! You can now login.";
                redirect('login.php');
                
            } catch (Exception $e) {
                $pdo->rollback();
                $message = showMessage('Registration failed: ' . $e->getMessage(), 'danger');
            }
        }
    }
}

$page_title = 'Register - ECommerce Store';
include 'header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Register</li>
                </ol>
            </nav>
            
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-primary text-white py-3">
                    <h3 class="text-center mb-0 fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Create Account</h3>
                </div>
                <div class="card-body p-4">
                    <?php echo $message; ?>
                    
                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <h5 class="mb-4 border-bottom pb-2"><i class="bi bi-person me-2 text-primary"></i>Personal Information</h5>
                        
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label fw-medium">First Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="first_name" name="first_name" required maxlength="50" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                                    <div class="invalid-feedback">Please enter your first name</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label fw-medium">Last Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="last_name" name="last_name" required maxlength="50" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                                    <div class="invalid-feedback">Please enter your last name</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" required maxlength="100" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                <div class="invalid-feedback">Please enter a valid email address</div>
                            </div>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="8" 
                                           placeholder="Enter password">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('password')">
                                        <i class="bi bi-eye" id="password-toggle-icon"></i>
                                    </button>
                                    <div class="invalid-feedback">Password must be at least 8 characters long</div>
                                </div>
                                <div class="form-text">
                                    <small>
                                        <i class="bi bi-info-circle me-1"></i>
                                        Password should be at least 8 characters long
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                           placeholder="Confirm password">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">
                                        <i class="bi bi-eye" id="confirm_password-toggle-icon"></i>
                                    </button>
                                    <div class="invalid-feedback">Please confirm your password</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-medium">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" class="form-control" id="phone" name="phone" maxlength="20" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
                        </div>
                        
                        <h5 class="mb-4 mt-4 border-bottom pb-2"><i class="bi bi-geo-alt me-2 text-primary"></i>Address Information</h5>
                        
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <label for="country" class="form-label fw-medium">Country</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-globe"></i></span>
                                    <input type="text" class="form-control" id="country" name="country" maxlength="50" value="<?php echo isset($_POST['country']) ? htmlspecialchars($_POST['country']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label fw-medium">City</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                                    <input type="text" class="form-control" id="city" name="city" maxlength="50" value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="postal_code" class="form-label fw-medium">Postal Code</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-mailbox"></i></span>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" maxlength="20" value="<?php echo isset($_POST['postal_code']) ? htmlspecialchars($_POST['postal_code']) : ''; ?>">
                            </div>
                        </div>
                        
                        <h5 class="mb-4 mt-4 border-bottom pb-2"><i class="bi bi-gear me-2 text-primary"></i>Account Settings</h5>
                        
                        <div class="mb-3">
                            <label for="profile_picture" class="form-label fw-medium">Profile Picture</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-image"></i></span>
                                <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                            </div>
                            <div class="form-text"><i class="bi bi-info-circle me-1"></i>Optional. Max file size: 5MB. Supported formats: JPEG, PNG, GIF, WebP</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="user_type" class="form-label fw-medium">I want to register as: <span class="text-danger">*</span></label>
                            <div class="row g-2 mt-2">
                                <div class="col-md-6">
                                    <div class="form-check custom-radio border rounded p-3 <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'customer') ? 'border-primary bg-light' : ''; ?>">
                                        <input class="form-check-input" type="radio" name="user_type" id="user_type_customer" value="customer" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'customer') ? 'checked' : ''; ?> required onchange="toggleCompanyField(this.value)">
                                        <label class="form-check-label w-100" for="user_type_customer">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                                                    <i class="bi bi-person-fill text-primary fs-4"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-medium d-block">Customer</span>
                                                    <small class="text-muted">I want to buy products</small>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check custom-radio border rounded p-3 <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'seller') ? 'border-primary bg-light' : ''; ?>">
                                        <input class="form-check-input" type="radio" name="user_type" id="user_type_seller" value="seller" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'seller') ? 'checked' : ''; ?> required onchange="toggleCompanyField(this.value)">
                                        <label class="form-check-label w-100" for="user_type_seller">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle bg-success bg-opacity-10 p-2 me-3">
                                                    <i class="bi bi-shop text-success fs-4"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-medium d-block">Seller</span>
                                                    <small class="text-muted">I want to sell products</small>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4" id="company_field" style="display: <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'seller') ? 'block' : 'none'; ?>;">
                            <label for="company_name" class="form-label fw-medium">Company Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control" id="company_name" name="company_name" maxlength="100" value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>">
                            </div>
                            <div class="form-text"><i class="bi bi-info-circle me-1"></i>Required for seller accounts</div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg fw-medium">
                                <i class="bi bi-person-plus-fill me-2"></i>Create Account
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-4">
                        <p>Already have an account? <a href="login.php" class="text-decoration-none fw-medium text-primary">Login here</a></p>
                    </div>
                </div>
            </div>
            
            <!-- Security Notice -->
            <div class="text-center mt-4">
                <p class="text-muted small">
                    <i class="bi bi-shield-lock me-1"></i>
                    Your information is secure and will never be shared with third parties
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCompanyField(type) {
    const companyField = document.getElementById('company_field');
    const companyInput = document.getElementById('company_name');
    const customerOption = document.querySelector('.form-check:has(#user_type_customer)');
    const sellerOption = document.querySelector('.form-check:has(#user_type_seller)');
    
    if (type === 'seller') {
        companyField.style.display = 'block';
        companyInput.required = true;
        sellerOption.classList.add('border-primary', 'bg-light');
        customerOption.classList.remove('border-primary', 'bg-light');
    } else if (type === 'customer') {
        companyField.style.display = 'none';
        companyInput.required = false;
        customerOption.classList.add('border-primary', 'bg-light');
        sellerOption.classList.remove('border-primary', 'bg-light');
    } else {
        companyField.style.display = 'none';
        companyInput.required = false;
    }
}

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

// Add form validation
document.addEventListener('DOMContentLoaded', function() {
    // Fetch all forms that need validation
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
        const password = this.value;
        const strengthIndicator = document.getElementById('password-strength');
        
        if (password.length >= 8) {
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
    
    // Loop over forms and prevent submission if invalid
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
