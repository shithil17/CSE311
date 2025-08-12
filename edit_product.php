<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];
$product_id = isset($_GET['pid']) ? sanitize($_GET['pid']) : '';

if (empty($product_id)) {
    $_SESSION['error'] = "Product ID is required.";
    redirect('seller_products.php');
}

// Verify the product belongs to this seller
$verify_query = "SELECT p.*, s.store_name, s.store_id 
                 FROM PRODUCT p 
                 JOIN STORE s ON p.store_id = s.store_id 
                 WHERE p.pid = ? AND s.seller_id = ?";
$stmt = $pdo->prepare($verify_query);
$stmt->execute([$product_id, $seller_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $_SESSION['error'] = "Product not found or you don't have permission to edit it.";
    redirect('seller_products.php');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p_name = sanitize($_POST['p_name']);
    $description = sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $tags = sanitize($_POST['tags']);
    
    // Validation
    if (empty($p_name)) {
        $message = showMessage("Product name is required.", 'danger');
    } elseif ($price <= 0) {
        $message = showMessage("Price must be greater than 0.", 'danger');
    } elseif ($stock < 0) {
        $message = showMessage("Stock cannot be negative.", 'danger');
    } else {
        try {
            // Handle file upload if new image is provided
            $product_image = $product['product_image']; // Keep existing image by default
            
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $validation = validateImageUpload($_FILES['product_image']);
                if ($validation === true) {
                    $new_image = uploadFile($_FILES['product_image'], 'products');
                    if ($new_image) {
                        // Delete old image if it exists
                        if ($product_image && file_exists($product_image)) {
                            unlink($product_image);
                        }
                        $product_image = $new_image;
                    } else {
                        $message = showMessage('Image upload failed. Please try again.', 'danger');
                    }
                } else {
                    $message = showMessage('Image upload error: ' . $validation, 'danger');
                }
            }
            
            if (empty($message)) {
                // Update product
                $update_query = "UPDATE PRODUCT SET 
                                p_name = ?, description = ?, price = ?, stock = ?, 
                                tags = ?, product_image = ?
                                WHERE pid = ?";
                $update_stmt = $pdo->prepare($update_query);
                
                if ($update_stmt->execute([$p_name, $description, $price, $stock, $tags, $product_image, $product_id])) {
                    $message = showMessage("Product updated successfully!", 'success');
                    
                    // Refresh product data
                    $stmt->execute([$product_id, $seller_id]);
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $message = showMessage("Failed to update product. Please try again.", 'danger');
                }
            }
        } catch (Exception $e) {
            $message = showMessage("Error updating product: " . $e->getMessage(), 'danger');
        }
    }
}

$page_title = 'Edit Product - ECommerce Store';
include 'header.php';
?>

<div class="container mt-4">
    <div class="store-header p-4 mb-4 bg-white rounded shadow-sm">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="fw-bold mb-2">Edit Product</h2>
                <p class="text-muted mb-0">Update your product information and manage its details</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="seller_products.php" class="btn btn-primary btn-lg shadow-sm">
                    <i class="bi bi-box me-2"></i>My Products
                </a>
            </div>
        </div>
    </div>
    <div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white py-3">
                <div class="d-flex align-items-center">
                    <i class="bi bi-pencil-square fs-4 me-2"></i>
                    <div>
                        <h5 class="mb-0 fw-bold">Edit Product</h5>
                        <small>Store: <?php echo htmlspecialchars($product['store_name']); ?></small>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                <?php echo $message; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="p_name" class="form-label fw-bold">Product Name *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="bi bi-tag"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="p_name" name="p_name" 
                                           required maxlength="100"
                                           value="<?php echo htmlspecialchars($product['p_name']); ?>"
                                           placeholder="Enter product name">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="product_image" class="form-label fw-bold">Product Image</label>
                                
                                <?php if ($product['product_image']): ?>
                                    <div class="mb-3 p-2 bg-light rounded text-center">
                                        <img src="<?php echo displayImage($product['product_image']); ?>" 
                                             alt="Current product image" class="img-thumbnail d-block mx-auto" style="max-width: 150px;">
                                        <small class="form-text text-muted">Current image</small>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="bi bi-image"></i>
                                    </span>
                                    <input type="file" class="form-control border-start-0 ps-0" id="product_image" name="product_image" accept="image/*">
                                </div>
                                <div class="form-text"><i class="bi bi-info-circle me-1"></i>Leave empty to keep current image. Max file size: 5MB. Formats: JPEG, PNG, GIF, WebP</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="form-label fw-bold">Description</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-file-text"></i>
                            </span>
                            <textarea class="form-control border-start-0 ps-0" id="description" name="description" rows="4" 
                                      placeholder="Describe your product..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-4 mb-3">
                            <label for="price" class="form-label fw-bold">Price (৳) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-currency-exchange"></i>
                                </span>
                                <input type="number" class="form-control" id="price" name="price" 
                                       step="0.01" min="0" required 
                                       value="<?php echo $product['price']; ?>"
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stock" class="form-label fw-bold">Stock Quantity *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-box-seam"></i>
                                </span>
                                <input type="number" class="form-control border-start-0 ps-0" id="stock" name="stock" 
                                       min="0" required 
                                       value="<?php echo $product['stock']; ?>"
                                       placeholder="0">
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="tags" class="form-label fw-bold">Tags</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-tags"></i>
                                </span>
                                <input type="text" class="form-control border-start-0 ps-0" id="tags" name="tags" 
                                       maxlength="255" 
                                       value="<?php echo htmlspecialchars($product['tags']); ?>"
                                       placeholder="electronics, phone, mobile">
                            </div>
                            <div class="form-text"><i class="bi bi-info-circle me-1"></i>Comma-separated tags help customers find your products</div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <a href="seller_products.php" class="btn btn-secondary btn-lg">
                            <i class="bi bi-x-circle me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-1"></i> Update Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Product Statistics -->
        <?php
        // Get product statistics
        $stats_query = "
            SELECT 
                COALESCE(SUM(oi.quantity), 0) as total_sold,
                COUNT(DISTINCT r.customer_id) as review_count,
                AVG(r.rating) as avg_rating
            FROM PRODUCT p
            LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
            LEFT JOIN `ORDER` o ON oi.order_id = o.order_id AND o.status IN ('shipped', 'delivered')
            LEFT JOIN REVIEW r ON p.pid = r.product_id
            WHERE p.pid = ?
            GROUP BY p.pid
        ";
        $stats_stmt = $pdo->prepare($stats_query);
        $stats_stmt->execute([$product_id]);
        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
        ?>
        
        <div class="card mt-4 border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex align-items-center">
                    <div class="icon-circle bg-info text-white me-3">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <h5 class="fw-bold mb-0">Product Performance</h5>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="icon-circle bg-primary text-white me-3">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                    <h6 class="fw-bold mb-0">Units Sold</h6>
                                </div>
                                <h3 class="display-6 fw-bold text-primary mb-0"><?php echo $stats['total_sold']; ?></h3>
                                <div class="progress mt-3" style="height: 5px;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo min(100, ($stats['total_sold'] / 10) * 100); ?>%" aria-valuenow="<?php echo $stats['total_sold']; ?>" aria-valuemin="0" aria-valuemax="10"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="icon-circle bg-success text-white me-3">
                                        <i class="bi bi-currency-dollar"></i>
                                    </div>
                                    <h6 class="fw-bold mb-0">Revenue</h6>
                                </div>
                                <h3 class="display-6 fw-bold text-success mb-0"><?php echo formatPrice($stats['total_sold'] * $product['price']); ?></h3>
                                <div class="progress mt-3" style="height: 5px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo min(100, (($stats['total_sold'] * $product['price']) / 1000) * 100); ?>%" aria-valuenow="<?php echo $stats['total_sold'] * $product['price']; ?>" aria-valuemin="0" aria-valuemax="1000"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="icon-circle bg-warning text-white me-3">
                                        <i class="bi bi-chat-square-text"></i>
                                    </div>
                                    <h6 class="fw-bold mb-0">Reviews</h6>
                                </div>
                                <h3 class="display-6 fw-bold text-warning mb-0"><?php echo $stats['review_count']; ?></h3>
                                <div class="progress mt-3" style="height: 5px;">
                                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo min(100, ($stats['review_count'] / 10) * 100); ?>%" aria-valuenow="<?php echo $stats['review_count']; ?>" aria-valuemin="0" aria-valuemax="10"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="icon-circle bg-danger text-white me-3">
                                        <i class="bi bi-star"></i>
                                    </div>
                                    <h6 class="fw-bold mb-0">Rating</h6>
                                </div>
                                <h3 class="display-6 fw-bold text-danger mb-0">
                                    <?php echo renderStars($stats['avg_rating'] ?: 0); ?>
                                </h3>
                                <div class="progress mt-3" style="height: 5px;">
                                    <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo (($stats['avg_rating'] ?: 0) / 5) * 100; ?>%" aria-valuenow="<?php echo $stats['avg_rating'] ?: 0; ?>" aria-valuemin="0" aria-valuemax="5"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Orders -->
        <?php
        $recent_orders_query = "
            SELECT o.order_id, o.created_at, o.status, oi.quantity, oi.unit_price,
                   u.first_name, u.last_name
            FROM ORDER_ITEM oi
            JOIN `ORDER` o ON oi.order_id = o.order_id
            JOIN CUSTOMER c ON o.cust_id = c.user_id
            JOIN USERS u ON c.user_id = u.user_id
            WHERE oi.pid = ? AND o.status != 'incart'
            ORDER BY o.created_at DESC
            LIMIT 5
        ";
        $recent_stmt = $pdo->prepare($recent_orders_query);
        $recent_stmt->execute([$product_id]);
        $recent_orders = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        
        <?php if (!empty($recent_orders)): ?>
            <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-warning text-white me-3">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Recent Orders</h5>
                    </div>
                    <a href="seller_orders.php" class="btn btn-sm btn-primary">
                        <i class="bi bi-eye me-1"></i>View All
                    </a>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (empty($recent_orders)): ?>
                    <div class="empty-state text-center py-5">
                        <div class="empty-state-icon bg-light text-secondary mx-auto mb-3">
                            <i class="bi bi-cart"></i>
                        </div>
                        <h6 class="fw-bold">No Orders Yet</h6>
                        <p class="text-muted">This product hasn't received any orders yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-bold text-primary">#<?php echo htmlspecialchars($order['order_id']); ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle bg-light text-secondary me-2">
                                                    <i class="bi bi-person"></i>
                                                </div>
                                                <span><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-bold"><?php echo $order['quantity']; ?></span>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-success"><?php echo formatPrice($order['unit_price']); ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = match($order['status']) {
                                                'processing' => 'warning',
                                                'shipped' => 'info',
                                                'delivered' => 'success',
                                                'cancelled' => 'danger',
                                                default => 'secondary'
                                            };
                                            ?>
                                            <span class="badge bg-<?php echo $status_class; ?> bg-opacity-10 text-<?php echo $status_class; ?> px-3 py-2">
                                                <i class="bi bi-circle-fill me-1 small"></i>
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-calendar-event text-muted me-2"></i>
                                                <span><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>