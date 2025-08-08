<?php
require_once 'config.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Add Product - ECommerce Store';

// Get seller's stores
$conn = getDBConnection();
$seller_id = $_SESSION['user_id'];
$stores_query = $conn->prepare("SELECT store_id, store_name FROM STORE WHERE seller_id = ?");
$stores_query->bind_param("s", $seller_id);
$stores_query->execute();
$stores_result = $stores_query->get_result();

if ($stores_result->num_rows == 0) {
    $_SESSION['error'] = "You need to create a store first before adding products.";
    redirect('seller_dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $p_name = sanitize($_POST['p_name']);
    $description = sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $tags = sanitize($_POST['tags']);
    $store_id = sanitize($_POST['store_id']);
    
    // Verify the store belongs to this seller
    $verify_store = $conn->prepare("SELECT store_id FROM STORE WHERE store_id = ? AND seller_id = ?");
    $verify_store->bind_param("ss", $store_id, $seller_id);
    $verify_store->execute();
    
    if ($verify_store->get_result()->num_rows == 0) {
        $_SESSION['error'] = "Invalid store selected.";
    } else {
        // Generate unique product ID
        $pid = uniqid('prod_', true);
        
        $stmt = $conn->prepare("INSERT INTO PRODUCT (pid, p_name, description, stock, price, tags, store_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssids", $pid, $p_name, $description, $stock, $price, $tags, $store_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Product added successfully!";
            redirect('seller_dashboard.php');
        } else {
            $_SESSION['error'] = "Failed to add product. Please try again.";
        }
    }
    
    $conn->close();
}

include 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3>Add New Product</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="store_id" class="form-label">Select Store</label>
                        <select class="form-select" id="store_id" name="store_id" required>
                            <option value="">Choose a store...</option>
                            <?php while ($store = $stores_result->fetch_assoc()): ?>
                                <option value="<?php echo $store['store_id']; ?>">
                                    <?php echo htmlspecialchars($store['store_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="p_name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="p_name" name="p_name" required maxlength="100">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label">Price ($)</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="stock" class="form-label">Stock Quantity</label>
                            <input type="number" class="form-control" id="stock" name="stock" min="0" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tags" class="form-label">Tags (comma-separated)</label>
                        <input type="text" class="form-control" id="tags" name="tags" placeholder="e.g., electronics, smartphone, mobile" maxlength="255">
                        <div class="form-text">Add relevant tags to help customers find your product</div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Add Product</button>
                        <a href="seller_dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
