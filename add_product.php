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

<link rel="stylesheet" href="css/add_product.css">

<div class="container-fluid">
    <div class="store-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div class="mb-3 mb-md-0">
                <h2 class="mb-2 text-white fw-bold">
                    <i class="bi bi-plus-circle me-2"></i>Add New Product
                </h2>
                <div class="d-flex flex-wrap gap-3">
                    <span class="badge">
                        <i class="bi bi-shop me-1"></i><?php echo htmlspecialchars($store['store_name']); ?>
                    </span>
                    <span class="badge">
                        <i class="bi bi-check-circle me-1"></i>Store Approved
                    </span>
                </div>
            </div>
            <div>
                <a href="seller_products.php" class="btn btn-light btn-modern">
                    <i class="bi bi-box-seam me-2"></i>My Products
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-info-circle me-2"></i>Product Information
                    </h5>
                </div>
                <div class="p-4">
                    <?php echo $message; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label for="p_name" class="form-label fw-bold mb-3">Product Name *</label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text">
                                            <i class="bi bi-tag"></i>
                                        </span>
                                        <input type="text" class="form-control form-modern" id="p_name" name="p_name" 
                                               required maxlength="100" 
                                               value="<?php echo isset($_POST['p_name']) ? htmlspecialchars($_POST['p_name']) : ''; ?>"
                                               placeholder="Enter product name">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label for="product_image" class="form-label fw-bold mb-3">Product Image</label>
                                    <div class="upload-area">
                                        <input type="file" class="form-control form-modern" id="product_image" name="product_image" accept="image/*">
                                        <div class="upload-hint">
                                            <i class="bi bi-cloud-upload me-2"></i>
                                            Max file size: 5MB. Formats: JPEG, PNG, GIF, WebP
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="description" class="form-label fw-bold mb-3">Description</label>
                            <textarea class="form-control form-modern" id="description" name="description" rows="4" 
                                      placeholder="Describe your product in detail..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            <div class="form-text mt-2">
                                <i class="bi bi-lightbulb me-1"></i>A detailed description helps customers understand your product better
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <label for="price" class="form-label fw-bold mb-3">Price (৳) *</label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" class="form-control form-modern" id="price" name="price" 
                                           step="0.01" min="0" required 
                                           value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>"
                                           placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-4 mb-4">
                                <label for="stock" class="form-label fw-bold mb-3">Stock Quantity *</label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text">
                                        <i class="bi bi-box-seam"></i>
                                    </span>
                                    <input type="number" class="form-control form-modern" id="stock" name="stock" 
                                           min="0" required 
                                           value="<?php echo isset($_POST['stock']) ? $_POST['stock'] : ''; ?>"
                                           placeholder="0">
                                </div>
                            </div>
                            <div class="col-md-4 mb-4">
                                <label for="tags" class="form-label fw-bold mb-3">Tags</label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text">
                                        <i class="bi bi-tags"></i>
                                    </span>
                                    <input type="text" class="form-control form-modern" id="tags" name="tags" 
                                           maxlength="255" 
                                           value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>"
                                           placeholder="electronics, phone, mobile">
                                </div>
                                <div class="form-text mt-2">
                                    <i class="bi bi-search me-1"></i>Comma-separated tags to help customers find your product
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3 justify-content-end mt-5">
                            <a href="seller_products.php" class="btn btn-outline-secondary btn-modern">
                                <i class="bi bi-arrow-left me-2"></i>Back to Products
                            </a>
                            <button type="submit" class="btn btn-gradient-primary btn-modern">
                                <i class="bi bi-plus-circle me-2"></i>Add Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="modern-card mb-4">
                <div class="modern-card-header" style="background: var(--gradient-warning);">
                    <h6 class="mb-0 fw-bold text-white">
                        <i class="bi bi-lightbulb me-2"></i>Product Tips
                    </h6>
                </div>
                <div class="tips-content">
                    <div class="tip-item">
                        <div class="tip-icon bg-primary">
                            <i class="bi bi-image"></i>
                        </div>
                        <div class="tip-content">
                            <h6 class="fw-bold mb-1">High-Quality Images</h6>
                            <p class="small text-muted mb-0">Use clear, well-lit photos that showcase your product from multiple angles</p>
                        </div>
                    </div>
                    
                    <div class="tip-item">
                        <div class="tip-icon bg-success">
                            <i class="bi bi-file-text"></i>
                        </div>
                        <div class="tip-content">
                            <h6 class="fw-bold mb-1">Detailed Descriptions</h6>
                            <p class="small text-muted mb-0">Include specifications, dimensions, materials, and use cases</p>
                        </div>
                    </div>
                    
                    <div class="tip-item">
                        <div class="tip-icon bg-danger">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                        <div class="tip-content">
                            <h6 class="fw-bold mb-1">Competitive Pricing</h6>
                            <p class="small text-muted mb-0">Research market rates and set prices that offer good value</p>
                        </div>
                    </div>
                    
                    <div class="tip-item">
                        <div class="tip-icon bg-info">
                            <i class="bi bi-tags"></i>
                        </div>
                        <div class="tip-content">
                            <h6 class="fw-bold mb-1">Relevant Tags</h6>
                            <p class="small text-muted mb-0">Use specific keywords to improve product discoverability</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modern-card">
                <div class="modern-card-header" style="background: var(--gradient-dark);">
                    <h6 class="mb-0 fw-bold text-white">
                        <i class="bi bi-lightning me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="quick-actions">
                    <div class="d-grid gap-3">
                        <a href="seller_products.php" class="btn btn-gradient-primary">
                            <i class="bi bi-grid me-2"></i>Manage Products
                        </a>
                        <a href="seller_orders.php" class="btn btn-gradient-success">
                            <i class="bi bi-box-seam me-2"></i>View Orders
                        </a>
                        <a href="seller_dashboard.php" class="btn btn-gradient-secondary">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                        <a href="create_store.php" class="btn btn-gradient-warning">
                            <i class="bi bi-shop me-2"></i>Store Settings
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
