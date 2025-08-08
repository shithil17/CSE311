<?php
require_once 'config.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Add Product - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Check if seller has a store
$store = getStoreByUser($seller_id);
if (!$store) {
    $_SESSION['error'] = "You need to create a store first before adding products.";
    redirect('create_store.php');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $p_name = sanitize($_POST['p_name']);
    $description = sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $tags = sanitize($_POST['tags']);
    $pid = generateId('prod_');
    
    // Handle product image upload
    $product_image = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $validation = validateImageUpload($_FILES['product_image']);
        if ($validation === true) {
            $product_image = uploadFile($_FILES['product_image'], 'products');
            if (!$product_image) {
                $message = showMessage('Product image upload failed. Please try again.', 'danger');
            }
        } else {
            $message = showMessage('Image upload error: ' . $validation, 'danger');
        }
    }
    
    if (empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO PRODUCT (pid, p_name, description, price, stock, tags, store_id, product_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$pid, $p_name, $description, $price, $stock, $tags, $store['store_id'], $product_image])) {
                $_SESSION['success'] = "Product added successfully!";
                redirect('create_store.php');
            } else {
                $message = showMessage('Failed to add product. Please try again.', 'danger');
            }
        } catch (Exception $e) {
            $message = showMessage('Error: ' . $e->getMessage(), 'danger');
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h3 class="mb-0">
                    <i class="bi bi-plus-circle"></i> Add New Product
                </h3>
                <small>Store: <?php echo htmlspecialchars($store['store_name']); ?></small>
            </div>
            <div class="card-body">
                <?php echo $message; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="p_name" class="form-label">Product Name *</label>
                                <input type="text" class="form-control" id="p_name" name="p_name" 
                                       required maxlength="100" 
                                       value="<?php echo isset($_POST['p_name']) ? htmlspecialchars($_POST['p_name']) : ''; ?>"
                                       placeholder="Enter product name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="product_image" class="form-label">Product Image</label>
                                <input type="file" class="form-control" id="product_image" name="product_image" accept="image/*">
                                <div class="form-text">Max file size: 5MB. Formats: JPEG, PNG, GIF, WebP</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" 
                                  placeholder="Describe your product..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="price" class="form-label">Price (৳) *</label>
                            <div class="input-group">
                                <span class="input-group-text">৳</span>
                                <input type="number" class="form-control" id="price" name="price" 
                                       step="0.01" min="0" required 
                                       value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>"
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stock" class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" id="stock" name="stock" 
                                   min="0" required 
                                   value="<?php echo isset($_POST['stock']) ? $_POST['stock'] : ''; ?>"
                                   placeholder="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="tags" class="form-label">Tags</label>
                            <input type="text" class="form-control" id="tags" name="tags" 
                                   maxlength="255" 
                                   value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>"
                                   placeholder="electronics, phone, mobile">
                            <div class="form-text">Comma-separated tags to help customers find your product</div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="create_store.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Add Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-info">
            <h6><i class="bi bi-lightbulb"></i> Tips for Great Products:</h6>
            <ul class="mb-0">
                <li>Use clear, high-quality product images</li>
                <li>Write detailed descriptions to help customers understand your product</li>
                <li>Set competitive pricing and maintain accurate stock levels</li>
                <li>Use relevant tags to improve product discoverability</li>
            </ul>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
