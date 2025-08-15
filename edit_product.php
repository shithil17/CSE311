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

<style>
    :root {
        --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --gradient-warning: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --gradient-info: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --shadow-soft: 0 8px 30px rgba(0,0,0,0.12);
        --shadow-hover: 0 15px 40px rgba(0,0,0,0.15);
        --border-radius: 20px;
        --glass-bg: rgba(255, 255, 255, 0.25);
        --glass-border: rgba(255, 255, 255, 0.18);
    }

    .edit-header {
        background: var(--gradient-primary);
        border-radius: var(--border-radius);
        color: white;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
        position: relative;
        overflow: hidden;
    }

    .edit-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        transform: translate(50%, -50%);
    }

    .edit-header h2 {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }

    .modern-card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: none;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .modern-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .card-header-gradient {
        background: var(--gradient-secondary);
        color: white;
        padding: 1.5rem 2rem;
        border: none;
    }

    .form-floating .form-control {
        border-radius: 15px;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
    }

    .form-floating .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        transform: translateY(-2px);
    }

    .btn-modern {
        border-radius: 50px;
        padding: 12px 30px;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-soft);
        border: none;
    }

    .btn-modern:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-hover);
    }

    .btn-gradient {
        background: var(--gradient-primary);
        color: white;
    }

    .btn-gradient:hover {
        background: var(--gradient-primary);
        color: white;
        filter: brightness(1.1);
    }

    .stats-container {
        background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
        backdrop-filter: blur(10px);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: 1px solid rgba(255,255,255,0.3);
        padding: 2rem;
        margin-top: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        border: none;
        box-shadow: var(--shadow-soft);
        height: 100%;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-hover);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        color: white;
        font-size: 1.5rem;
        box-shadow: var(--shadow-soft);
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: #6c757d;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .orders-table {
        background: white;
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--shadow-soft);
    }

    .table th {
        background: #f8f9fa;
        border: none;
        font-weight: 600;
        color: #495057;
        padding: 1rem;
    }

    .table td {
        border: none;
        padding: 1rem;
        vertical-align: middle;
    }

    .table tbody tr:hover {
        background: rgba(102, 126, 234, 0.05);
    }

    .status-badge {
        padding: 8px 16px;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.8rem;
    }

    .current-image {
        border-radius: 15px;
        border: 3px solid #e9ecef;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-soft);
    }

    .current-image:hover {
        transform: scale(1.05);
        border-color: #667eea;
    }

    @media (max-width: 768px) {
        .edit-header {
            padding: 1.5rem;
        }
        
        .edit-header h2 {
            font-size: 2rem;
        }
        
        .stats-container {
            padding: 1rem;
        }
    }
</style>

<div class="container-fluid px-4">
    <div class="row justify-content-center">
        <div class="col-xl-8">
            <div class="modern-card">
                <div class="card-header-gradient">
                    <div class="d-flex align-items-center">
                        <div class="d-flex align-items-center justify-content-center rounded-circle me-3"
                             style="width: 50px; height: 50px; background: rgba(255,255,255,0.2);">
                            <i class="bi bi-pencil-square fs-4"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Edit Product Details</h5>
                            <small class="opacity-75">Store: <?php echo htmlspecialchars($product['store_name']); ?></small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php echo $message; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-4">
                            <!-- Product Name -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="p_name" name="p_name" 
                                           required maxlength="100"
                                           value="<?php echo htmlspecialchars($product['p_name']); ?>"
                                           placeholder="Product Name">
                                    <label for="p_name"><i class="bi bi-tag me-2"></i>Product Name *</label>
                                </div>
                            </div>
                            
                            <!-- Price -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="price" name="price" 
                                           step="0.01" min="0" required 
                                           value="<?php echo $product['price']; ?>"
                                           placeholder="Price">
                                    <label for="price"><i class="bi bi-currency-exchange me-2"></i>Price (৳) *</label>
                                </div>
                            </div>
                            
                            <!-- Stock and Tags -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="stock" name="stock" 
                                           min="0" required 
                                           value="<?php echo $product['stock']; ?>"
                                           placeholder="Stock">
                                    <label for="stock"><i class="bi bi-box-seam me-2"></i>Stock Quantity *</label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="tags" name="tags" 
                                           maxlength="255" 
                                           value="<?php echo htmlspecialchars($product['tags']); ?>"
                                           placeholder="Tags">
                                    <label for="tags"><i class="bi bi-tags me-2"></i>Tags (comma-separated)</label>
                                </div>
                            </div>
                            
                            <!-- Description -->
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea class="form-control" id="description" name="description" 
                                              style="height: 120px"
                                              placeholder="Product Description"><?php echo htmlspecialchars($product['description']); ?></textarea>
                                    <label for="description"><i class="bi bi-file-text me-2"></i>Product Description</label>
                                </div>
                            </div>
                            
                            <!-- Image Upload -->
                            <div class="col-12">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <label for="product_image" class="form-label fw-bold mb-3">
                                            <i class="bi bi-image me-2"></i>Product Image
                                        </label>
                                        <input type="file" class="form-control" id="product_image" 
                                               name="product_image" accept="image/*"
                                               style="border-radius: 15px; border: 2px dashed #dee2e6; padding: 1rem;">
                                        <div class="form-text mt-2">
                                            <i class="bi bi-info-circle me-1"></i>
                                            Max 5MB. Formats: JPEG, PNG, GIF, WebP
                                        </div>
                                    </div>
                                    
                                    <?php if ($product['product_image']): ?>
                                    <div class="col-md-6 text-center">
                                        <p class="fw-semibold mb-2">Current Image:</p>
                                        <img src="<?php echo displayImage($product['product_image']); ?>" 
                                             alt="Current product image" 
                                             class="current-image"
                                             style="max-width: 200px; max-height: 200px; object-fit: cover;">
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-flex gap-3 justify-content-end mt-5">
                            <a href="seller_products.php" class="btn btn-outline-secondary btn-modern">
                                <i class="bi bi-x-circle me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-gradient btn-modern px-4">
                                <i class="bi bi-check-circle me-2"></i>Update Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
        
        <!-- Product Statistics -->
        
        <!-- Product Performance Statistics -->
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
        
        if (!$stats) {
            $stats = [
                'total_sold' => 0,
                'review_count' => 0,
                'avg_rating' => 0
            ];
        }
        ?>
        
        <div class="stats-container">
            <div class="row align-items-center mb-4">
                <div class="col-md-8">
                    <h3 class="fw-bold mb-1">
                        <i class="bi bi-graph-up-arrow me-2" style="color: var(--gradient-primary);"></i>
                        Product Performance
                    </h3>
                    <p class="text-muted mb-0">Track your product's sales metrics and customer feedback</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="product_detail.php?pid=<?php echo $product_id; ?>" class="btn btn-outline-primary btn-modern">
                        <i class="bi bi-eye me-2"></i>View Product
                    </a>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-primary);">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div class="stat-number" style="color: #667eea;"><?php echo $stats['total_sold']; ?></div>
                        <div class="stat-label">Units Sold</div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar" 
                                 style="background: var(--gradient-primary); width: <?php echo min(100, ($stats['total_sold'] / 10) * 100); ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-success);">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                        <div class="stat-number" style="color: #4facfe;"><?php echo formatPrice($stats['total_sold'] * $product['price']); ?></div>
                        <div class="stat-label">Total Revenue</div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar" 
                                 style="background: var(--gradient-success); width: <?php echo min(100, (($stats['total_sold'] * $product['price']) / 1000) * 100); ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-warning);">
                            <i class="bi bi-chat-square-text"></i>
                        </div>
                        <div class="stat-number" style="color: #fa709a;"><?php echo $stats['review_count']; ?></div>
                        <div class="stat-label">Customer Reviews</div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar" 
                                 style="background: var(--gradient-warning); width: <?php echo min(100, ($stats['review_count'] / 10) * 100); ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-secondary);">
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <div class="stat-number" style="color: #f093fb;">
                            <?php echo $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) : '0.0'; ?>
                        </div>
                        <div class="stat-label">Average Rating</div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar" 
                                 style="background: var(--gradient-secondary); width: <?php echo (($stats['avg_rating'] ?: 0) / 5) * 100; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>        
        
        
        <!-- Recent Orders Section -->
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
        
        <div class="orders-table mt-4">
            <div class="p-4" style="background: var(--gradient-info); color: white;">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="d-flex align-items-center justify-content-center rounded-circle me-3"
                             style="width: 50px; height: 50px; background: rgba(255,255,255,0.2);">
                            <i class="bi bi-receipt fs-4"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Recent Orders</h5>
                            <small class="opacity-75">Latest purchases of this product</small>
                        </div>
                    </div>
                    <a href="seller_orders.php" class="btn btn-light btn-modern">
                        <i class="bi bi-eye me-2"></i>View All Orders
                    </a>
                </div>
            </div>
            
            <div class="p-4">
                <?php if (empty($recent_orders)): ?>
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="bi bi-cart3 display-1 text-muted opacity-50"></i>
                        </div>
                        <h5 class="fw-bold text-muted mb-3">No Orders Yet</h5>
                        <p class="text-muted mb-4">This product hasn't received any orders yet. Keep promoting to attract customers!</p>
                        <a href="seller_products.php" class="btn btn-gradient btn-modern">
                            <i class="bi bi-plus-circle me-2"></i>Add More Products
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th class="fw-bold">Order</th>
                                    <th class="fw-bold">Customer</th>
                                    <th class="fw-bold text-center">Quantity</th>
                                    <th class="fw-bold text-end">Price</th>
                                    <th class="fw-bold text-center">Status</th>
                                    <th class="fw-bold text-center">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="d-flex align-items-center justify-content-center rounded-circle me-3"
                                                     style="width: 35px; height: 35px; background: var(--gradient-primary); color: white; font-size: 0.8rem;">
                                                    <i class="bi bi-receipt"></i>
                                                </div>
                                                <span class="fw-bold text-primary">#<?php echo htmlspecialchars($order['order_id']); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="d-flex align-items-center justify-content-center rounded-circle me-3"
                                                     style="width: 35px; height: 35px; background: #f8f9fa; color: #6c757d;">
                                                    <i class="bi bi-person"></i>
                                                </div>
                                                <span class="fw-semibold"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark px-3 py-2 fw-bold"><?php echo $order['quantity']; ?></span>
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-bold" style="color: #4facfe;"><?php echo formatPrice($order['unit_price']); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                            $status_styles = [
                                                'processing' => ['color' => '#fa709a', 'bg' => 'rgba(250, 112, 154, 0.1)', 'icon' => 'clock'],
                                                'shipped' => ['color' => '#667eea', 'bg' => 'rgba(102, 126, 234, 0.1)', 'icon' => 'truck'],
                                                'delivered' => ['color' => '#4facfe', 'bg' => 'rgba(79, 172, 254, 0.1)', 'icon' => 'check-circle'],
                                                'cancelled' => ['color' => '#f5576c', 'bg' => 'rgba(245, 87, 108, 0.1)', 'icon' => 'x-circle']
                                            ];
                                            $style = $status_styles[$order['status']] ?? $status_styles['processing'];
                                            ?>
                                            <span class="status-badge" 
                                                  style="background: <?php echo $style['bg']; ?>; color: <?php echo $style['color']; ?>;">
                                                <i class="bi bi-<?php echo $style['icon']; ?> me-1"></i>
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center">
                                                <i class="bi bi-calendar-event text-muted me-2"></i>
                                                <span class="small"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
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
    </div>
</div>

<?php include 'footer.php'; ?>