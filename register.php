<?php
require_once 'config.php';
$page_title = 'Register - ECommerce Store';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $country = sanitize($_POST['country']);
    $city = sanitize($_POST['city']);
    $postal_code = sanitize($_POST['postal_code']);
    $role = sanitize($_POST['role']);
    
    // Check if email already exists
    $check_email = $conn->prepare("SELECT user_id FROM USERS WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    
    if ($check_email->get_result()->num_rows > 0) {
        $_SESSION['error'] = "Email already exists!";
    } else {
        // Generate unique user_id
        $user_id = uniqid('user_', true);
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert into USERS table
            $stmt = $conn->prepare("INSERT INTO USERS (user_id, first_name, last_name, email, phone, country, city, postal_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $user_id, $first_name, $last_name, $email, $phone, $country, $city, $postal_code);
            $stmt->execute();
            
            // Insert into appropriate role table
            if ($role === 'customer') {
                $stmt = $conn->prepare("INSERT INTO CUSTOMER (user_id, points) VALUES (?, 0)");
                $stmt->bind_param("s", $user_id);
            } else if ($role === 'seller') {
                $company_name = sanitize($_POST['company_name']);
                $stmt = $conn->prepare("INSERT INTO SELLER (user_id, company_name) VALUES (?, ?)");
                $stmt->bind_param("ss", $user_id, $company_name);
            }
            $stmt->execute();
            
            $conn->commit();
            $_SESSION['success'] = "Registration successful! You can now login.";
            redirect('login.php');
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Registration failed. Please try again.";
        }
    }
    
    $conn->close();
}

include 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="text-center">Register</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="country" name="country">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="postal_code" class="form-label">Postal Code</label>
                        <input type="text" class="form-control" id="postal_code" name="postal_code">
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">I want to register as:</label>
                        <select class="form-select" id="role" name="role" required onchange="toggleCompanyField()">
                            <option value="">Choose...</option>
                            <option value="customer">Customer (Buy products)</option>
                            <option value="seller">Seller (Sell products)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="company_field" style="display: none;">
                        <label for="company_name" class="form-label">Company Name</label>
                        <input type="text" class="form-control" id="company_name" name="company_name">
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Register</button>
                    </div>
                </form>
                
                <div class="text-center mt-3">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCompanyField() {
    const role = document.getElementById('role').value;
    const companyField = document.getElementById('company_field');
    const companyInput = document.getElementById('company_name');
    
    if (role === 'seller') {
        companyField.style.display = 'block';
        companyInput.required = true;
    } else {
        companyField.style.display = 'none';
        companyInput.required = false;
    }
}
</script>

<?php include 'footer.php'; ?>
