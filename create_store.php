<?php
require_once 'config.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Create Store - ECommerce Store';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $store_name = sanitize($_POST['store_name']);
    $seller_id = $_SESSION['user_id'];
    
    // Check if store name already exists
    $check_store = $conn->prepare("SELECT store_id FROM STORE WHERE store_name = ?");
    $check_store->bind_param("s", $store_name);
    $check_store->execute();
    
    if ($check_store->get_result()->num_rows > 0) {
        $_SESSION['error'] = "Store name already exists!";
    } else {
        // Generate unique store ID
        $store_id = uniqid('store_', true);
        
        $stmt = $conn->prepare("INSERT INTO STORE (store_id, seller_id, store_name) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $store_id, $seller_id, $store_name);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Store created successfully! You can now add products.";
            redirect('seller_dashboard.php');
        } else {
            $_SESSION['error'] = "Failed to create store. Please try again.";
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
                <h3>Create Your Store</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="store_name" class="form-label">Store Name</label>
                        <input type="text" class="form-control" id="store_name" name="store_name" required maxlength="100">
                        <div class="form-text">Choose a unique name for your store</div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create Store</button>
                        <a href="seller_dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?> 