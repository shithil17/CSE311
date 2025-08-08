<?php
require_once 'config.php';
$page_title = 'Register - ECommerce Store';
include 'header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pdo = getDBConnection();
    
    // Generate unique user ID
    $user_id = generateId('user_');
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $country = sanitize($_POST['country']);
    $city = sanitize($_POST['city']);
    $postal_code = sanitize($_POST['postal_code']);
    $user_type = sanitize($_POST['user_type']);
    $company_name = isset($_POST['company_name']) ? sanitize($_POST['company_name']) : null;
    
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
            $stmt = $pdo->prepare("INSERT INTO USERS (user_id, first_name, last_name, email, phone, country, city, postal_code, profile_picture) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $first_name, $last_name, $email, $phone, $country, $city, $postal_code, $profile_picture]);
            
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
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="text-center mb-0">Register</h3>
            </div>
            <div class="card-body">
                <?php echo $message; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required maxlength="50" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required maxlength="50" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" class="form-control" id="email" name="email" required maxlength="100" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="20" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="country" name="country" maxlength="50" value="<?php echo isset($_POST['country']) ? htmlspecialchars($_POST['country']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" maxlength="50" value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="postal_code" class="form-label">Postal Code</label>
                        <input type="text" class="form-control" id="postal_code" name="postal_code" maxlength="20" value="<?php echo isset($_POST['postal_code']) ? htmlspecialchars($_POST['postal_code']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="profile_picture" class="form-label">Profile Picture</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                        <div class="form-text">Optional. Max file size: 5MB. Supported formats: JPEG, PNG, GIF, WebP</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="user_type" class="form-label">I want to register as: *</label>
                        <select class="form-select" id="user_type" name="user_type" required onchange="toggleCompanyField(this.value)">
                            <option value="">Choose...</option>
                            <option value="customer" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'customer') ? 'selected' : ''; ?>>Customer (Buy products)</option>
                            <option value="seller" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'seller') ? 'selected' : ''; ?>>Seller (Sell products)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="company_field" style="display: <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'seller') ? 'block' : 'none'; ?>;">
                        <label for="company_name" class="form-label">Company Name</label>
                        <input type="text" class="form-control" id="company_name" name="company_name" maxlength="100" value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>">
                        <div class="form-text">Required for seller accounts</div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">Register</button>
                    </div>
                </form>
                
                <div class="text-center mt-3">
                    <p>Already have an account? <a href="login.php" class="text-decoration-none">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCompanyField(type) {
    const companyField = document.getElementById('company_field');
    const companyInput = document.getElementById('company_name');
    
    if (type === 'seller') {
        companyField.style.display = 'block';
        companyInput.required = true;
    } else {
        companyField.style.display = 'none';
        companyInput.required = false;
    }
}
</script>

<?php include 'footer.php'; ?>
