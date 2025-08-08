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

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-pencil"></i> Edit Product</h5>
                <small>Store: <?php echo htmlspecialchars($product['store_name']); ?></small>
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
                                       value="<?php echo htmlspecialchars($product['p_name']); ?>"
                                       placeholder="Enter product name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="product_image" class="form-label">Product Image</label>
                                
                                <?php if ($product['product_image']): ?>
                                    <div class="mb-2">
                                        <img src="<?php echo displayImage($product['product_image']); ?>" 
                                             alt="Current product image" class="img-thumbnail d-block" style="max-width: 150px;">
                                        <small class="form-text text-muted">Current image</small>
                                    </div>
                                <?php endif; ?>
                                
                                <input type="file" class="form-control" id="product_image" name="product_image" accept="image/*">
                                <div class="form-text">Leave empty to keep current image. Max file size: 5MB. Formats: JPEG, PNG, GIF, WebP</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" 
                                  placeholder="Describe your product..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="price" class="form-label">Price (৳) *</label>
                            <div class="input-group">
                                <span class="input-group-text">৳</span>
                                <input type="number" class="form-control" id="price" name="price" 
                                       step="0.01" min="0" required 
                                       value="<?php echo $product['price']; ?>"
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stock" class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" id="stock" name="stock" 
                                   min="0" required 
                                   value="<?php echo $product['stock']; ?>"
                                   placeholder="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="tags" class="form-label">Tags</label>
                            <input type="text" class="form-control" id="tags" name="tags" 
                                   maxlength="255" 
                                   value="<?php echo htmlspecialchars($product['tags']); ?>"
                                   placeholder="electronics, phone, mobile">
                            <div class="form-text">Comma-separated tags</div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="seller_products.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> Update Product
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
        
        <div class="card mt-4">
            <div class="card-header">
                <h6>Product Statistics</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3">
                        <h5 class="text-primary"><?php echo $stats['total_sold']; ?></h5>
                        <small class="text-muted">Units Sold</small>
                    </div>
                    <div class="col-md-3">
                        <h5 class="text-success"><?php echo formatPrice($stats['total_sold'] * $product['price']); ?></h5>
                        <small class="text-muted">Revenue</small>
                    </div>
                    <div class="col-md-3">
                        <h5 class="text-info"><?php echo $stats['review_count']; ?></h5>
                        <small class="text-muted">Reviews</small>
                    </div>
                    <div class="col-md-3">
                        <h5 class="text-warning">
                            <?php echo renderStars($stats['avg_rating'] ?: 0); ?>
                        </h5>
                        <small class="text-muted">Avg Rating</small>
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
            <div class="card mt-4">
                <div class="card-header">
                    <h6>Recent Orders</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><small>#<?php echo htmlspecialchars($order['order_id']); ?></small></td>
                                        <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                        <td><?php echo $order['quantity']; ?></td>
                                        <td><?php echo formatPrice($order['unit_price']); ?></td>
                                        <td>
                                            <?php
                                            $status_class = match($order['status']) {
                                                'processing' => 'bg-warning',
                                                'shipped' => 'bg-info',
                                                'delivered' => 'bg-success',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><small><?php echo date('M j, Y', strtotime($order['created_at'])); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center">
                        <a href="seller_orders.php" class="btn btn-outline-primary btn-sm">View All Orders</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>