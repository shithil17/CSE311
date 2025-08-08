<?php
require_once 'config.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Add Product - ECommerce Store';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $p_name = sanitize($_POST['p_name']);
    $description = sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $tags = sanitize($_POST['tags']);
    $seller_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO products (p_name, description, price, stock, tags, seller_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdisi", $p_name, $description, $price, $stock, $tags, $seller_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Product added successfully!";
        redirect('seller_dashboard.php');
    } else {
        $_SESSION['error'] = "Failed to add product. Please try again.";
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
                        <label for="p_name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="p_name" name="p_name" required maxlength="50">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" maxlength="200"></textarea>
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
                        <input type="text" class="form-control" id="tags" name="tags" placeholder="e.g., electronics, smartphone, mobile" maxlength="100">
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
