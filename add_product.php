<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Check if seller has a store
$store = getStoreByUser($seller_id);
if (!$store) {
    $_SESSION['error'] = "You need to create a store first before adding products.";
    redirect('create_store.php');
}

// Check if store is approved
if (!$store['is_approved']) {
    $_SESSION['error'] = "Your store must be approved by an admin before you can add products. Please wait for approval.";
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
                redirect('seller_products.php');
            } else {
                $message = showMessage('Failed to add product. Please try again.', 'danger');
            }
        } catch (Exception $e) {
            $message = showMessage('Error: ' . $e->getMessage(), 'danger');
        }
    }
}

$page_title = 'Add Product - ECommerce Store';
include 'header.php';
?>

<div class="store-header p-4 mb-4 bg-white shadow-sm rounded">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold mb-2"><i class="bi bi-plus-circle"></i> Add New Product</h2>
            <p class="text-muted mb-0">Create a new product listing for your store: <span class="fw-bold"><?php echo htmlspecialchars($store['store_name']); ?></span></p>
        </div>
        <div>
            <a href="seller_products.php" class="btn btn-outline-primary btn-lg shadow-sm">
                <i class="bi bi-box-seam me-2"></i> My Products
            </a>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-success text-white py-3">
                <h5 class="mb-0 fw-bold">
                    <i class="bi bi-plus-circle me-2"></i> Product Information
                </h5>
            </div>
            <div class="card-body p-4">
                <?php echo $message; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label for="p_name" class="form-label fw-bold"><i class="bi bi-tag me-2"></i>Product Name *</label>
                                <input type="text" class="form-control form-control-lg shadow-sm" id="p_name" name="p_name" 
                                       required maxlength="100" 
                                       value="<?php echo isset($_POST['p_name']) ? htmlspecialchars($_POST['p_name']) : ''; ?>"
                                       placeholder="Enter product name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label for="product_image" class="form-label fw-bold"><i class="bi bi-image me-2"></i>Product Image</label>
                                <input type="file" class="form-control form-control-lg shadow-sm" id="product_image" name="product_image" accept="image/*">
                                <div class="form-text"><i class="bi bi-info-circle me-1"></i>Max file size: 5MB. Formats: JPEG, PNG, GIF, WebP</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="form-label fw-bold"><i class="bi bi-file-text me-2"></i>Description</label>
                        <textarea class="form-control shadow-sm" id="description" name="description" rows="4" 
                                  placeholder="Describe your product..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        <div class="form-text"><i class="bi bi-lightbulb me-1"></i>A detailed description helps customers understand your product better</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <label for="price" class="form-label fw-bold"><i class="bi bi-currency-dollar me-2"></i>Price (৳) *</label>
                            <div class="input-group input-group-lg shadow-sm">
                                <span class="input-group-text bg-light">৳</span>
                                <input type="number" class="form-control" id="price" name="price" 
                                       step="0.01" min="0" required 
                                       value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>"
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <label for="stock" class="form-label fw-bold"><i class="bi bi-box-seam me-2"></i>Stock Quantity *</label>
                            <div class="input-group input-group-lg shadow-sm">
                                <span class="input-group-text bg-light"><i class="bi bi-123"></i></span>
                                <input type="number" class="form-control" id="stock" name="stock" 
                                       min="0" required 
                                       value="<?php echo isset($_POST['stock']) ? $_POST['stock'] : ''; ?>"
                                       placeholder="0">
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <label for="tags" class="form-label fw-bold"><i class="bi bi-tags me-2"></i>Tags</label>
                            <div class="input-group input-group-lg shadow-sm">
                                <span class="input-group-text bg-light"><i class="bi bi-hash"></i></span>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       maxlength="255" 
                                       value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>"
                                       placeholder="electronics, phone, mobile">
                            </div>
                            <div class="form-text"><i class="bi bi-search me-1"></i>Comma-separated tags to help customers find your product</div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-3 justify-content-end mt-4">
                        <a href="create_store.php" class="btn btn-outline-secondary btn-lg px-4">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-success btn-lg px-4 shadow">
                            <i class="bi bi-plus-circle me-2"></i>Add Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="icon-circle bg-warning text-white me-3">
                        <i class="bi bi-lightbulb"></i>
                    </div>
                    <h5 class="fw-bold mb-0">Tips for Great Products</h5>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3 text-primary"><i class="bi bi-image"></i></div>
                            <div>
                                <h6 class="mb-1 fw-bold">High-Quality Images</h6>
                                <p class="mb-0 small text-muted">Use clear, well-lit photos that showcase your product from multiple angles</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center mb-3 mb-md-0">
                            <div class="me-3 text-success"><i class="bi bi-file-text"></i></div>
                            <div>
                                <h6 class="mb-1 fw-bold">Detailed Descriptions</h6>
                                <p class="mb-0 small text-muted">Include specifications, dimensions, materials, and use cases</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3 text-danger"><i class="bi bi-currency-dollar"></i></div>
                            <div>
                                <h6 class="mb-1 fw-bold">Competitive Pricing</h6>
                                <p class="mb-0 small text-muted">Research market rates and set prices that offer good value</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <div class="me-3 text-info"><i class="bi bi-tags"></i></div>
                            <div>
                                <h6 class="mb-1 fw-bold">Relevant Tags</h6>
                                <p class="mb-0 small text-muted">Use specific keywords to improve product discoverability</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
