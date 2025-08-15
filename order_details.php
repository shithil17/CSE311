<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? sanitize($_GET['order_id']) : null;

if (!$order_id) {
    $_SESSION['error'] = "Invalid order ID.";
    redirect('orders.php');
}

try {
    // Get order information - verify it belongs to the logged-in customer
    $order_query = "
        SELECT 
            o.order_id,
            o.status,
            o.created_at,
            o.last_updated,
            o.total_amount,
            COUNT(oi.pid) as item_count
        FROM `ORDER` o
        LEFT JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
        WHERE o.order_id = ? AND o.cust_id = ? AND o.status != 'incart'
        GROUP BY o.order_id, o.status, o.created_at, o.last_updated, o.total_amount
    ";
    
    $order_stmt = $pdo->prepare($order_query);
    $order_stmt->execute([$order_id, $user_id]);
    $order = $order_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $_SESSION['error'] = "Order not found or you don't have permission to view this order.";
        redirect('orders.php');
    }

$page_title = 'Order Details - ECommerce Store';
include 'header.php';

    // Get order items
    $items_query = "
        SELECT 
            oi.*,
            p.p_name,
            p.product_image,
            s.store_name,
            u.first_name as seller_first_name,
            u.last_name as seller_last_name
        FROM ORDER_ITEM oi
        JOIN PRODUCT p ON oi.pid = p.pid
        JOIN STORE s ON p.store_id = s.store_id
        JOIN SELLER sel ON s.seller_id = sel.user_id
        JOIN USERS u ON sel.user_id = u.user_id
        WHERE oi.order_id = ?
        ORDER BY s.store_name, p.p_name
    ";
    
    $items_stmt = $pdo->prepare($items_query);
    $items_stmt->execute([$order_id]);
    $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error loading order details: " . $e->getMessage() . "</div>";
    include 'footer.php';
    exit;
}
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Order Details</h2>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="orders.php">My Orders</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Order #<?php echo htmlspecialchars($order['order_id']); ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Order Summary Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
                        <?php
                        $status_class = match($order['status']) {
                            'processing' => 'bg-warning text-dark',
                            'shipped' => 'bg-info text-dark',
                            'delivered' => 'bg-success',
                            'cancelled' => 'bg-danger',
                            default => 'bg-secondary'
                        };
                        $status_icon = match($order['status']) {
                            'processing' => '<i class="bi bi-hourglass-split me-1"></i>',
                            'shipped' => '<i class="bi bi-truck me-1"></i>',
                            'delivered' => '<i class="bi bi-check-circle me-1"></i>',
                            'cancelled' => '<i class="bi bi-x-circle me-1"></i>',
                            default => ''
                        };
                        ?>
                        <span class="badge <?php echo $status_class; ?> fs-6">
                            <?php echo $status_icon . ucfirst(htmlspecialchars($order['status'])); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-calendar-date fs-4 text-primary"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Order Date</p>
                                    <h6 class="fw-bold mb-0"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-box fs-4 text-primary"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Total Items</p>
                                    <h6 class="fw-bold mb-0"><?php echo $order['item_count']; ?> item(s)</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-tag fs-4 text-primary"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Status</p>
                                    <h6 class="fw-bold mb-0">
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo $status_icon . ucfirst(htmlspecialchars($order['status'])); ?>
                                        </span>
                                    </h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-currency-dollar fs-4 text-success"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Total Amount</p>
                                    <h5 class="fw-bold text-primary mb-0"><?php echo formatPrice($order['total_amount']); ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-box-seam me-2"></i>Ordered Items</h5>
                </div>
                <div class="card-body p-0">
                    <?php if ($items): ?>
                        <?php 
                        $current_store = '';
                        foreach ($items as $item): 
                            if ($current_store !== $item['store_name']):
                                if ($current_store !== '') echo '</div></div>'; // Close previous store section
                                $current_store = $item['store_name'];
                        ?>
                            <div class="mb-0">
                                <div class="d-flex align-items-center p-3 bg-light border-bottom">
                                    <i class="bi bi-shop me-2 text-primary"></i>
                                    <strong class="fw-bold"><?php echo htmlspecialchars($item['store_name']); ?></strong>
                                    <span class="badge bg-light text-dark ms-2">
                                        Sold by <?php echo htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']); ?>
                                    </span>
                                </div>
                                <div class="p-0">
                        <?php endif; ?>
                            
                            <div class="border-bottom p-4">
                                <div class="row align-items-center">
                                    <div class="col-md-2 col-lg-2 mb-3 mb-md-0 text-center">
                                        <div class="bg-light rounded p-2 d-inline-block">
                                            <img src="<?php echo displayImage($item['product_image']); ?>" 
                                                class="rounded" style="width: 80px; height: 80px; object-fit: contain;" 
                                                alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-lg-7 mb-3 mb-md-0">
                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($item['p_name']); ?></h6>
                                        <div class="d-flex flex-wrap">
                                            <div class="me-4 mb-2">
                                                <span class="text-muted">Quantity:</span>
                                                <span class="fw-bold"><?php echo $item['quantity']; ?></span>
                                            </div>
                                            <div class="me-4 mb-2">
                                                <span class="text-muted">Unit Price:</span>
                                                <span class="fw-bold"><?php echo formatPrice($item['unit_price']); ?></span>
                                            </div>
                                            <div class="mb-2">
                                                <span class="text-muted">Subtotal:</span>
                                                <span class="fw-bold text-primary"><?php echo formatPrice($item['quantity'] * $item['unit_price']); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-lg-3 text-md-end">
                                        <a href="product_detail.php?pid=<?php echo $item['pid']; ?>" class="btn btn-outline-primary btn-sm mb-2 mb-md-0 me-2">
                                            <i class="bi bi-eye me-1"></i> View
                                        </a>
                                        <?php if ($order['status'] === 'delivered'): ?>
                                            <?php
                                            // Check if user already reviewed this product
                                            $review_check = $pdo->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
                                            $review_check->execute([$user_id, $item['pid']]);
                                            $already_reviewed = $review_check->fetch();
                                            ?>
                                            <?php if (!$already_reviewed): ?>
                                                <a href="product_detail.php?pid=<?php echo $item['pid']; ?>#review-form" class="btn btn-warning btn-sm">
                                                    <i class="bi bi-star me-1"></i> Review
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle me-1"></i> Reviewed
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                        <?php endforeach; ?>
                        </div></div> <!-- Close last store section -->
                    <?php else: ?>
                        <div class="p-4 text-center">
                            <i class="bi bi-box text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3">No items found for this order.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Order Status Timeline -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Order Timeline</h5>
                </div>
                <div class="card-body p-4">
                    <div class="timeline">
                        <div class="timeline-item <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'active' : ''; ?>">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <h6 class="fw-bold">Order Placed</h6>
                                <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></small>
                                <p class="small mb-0 mt-1 text-success"><i class="bi bi-check-circle-fill me-1"></i>Completed</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'active' : ''; ?>">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <h6 class="fw-bold">Shipped</h6>
                                <?php if ($order['status'] === 'shipped' || $order['status'] === 'delivered'): ?>
                                    <small class="text-muted">Your order has been shipped</small>
                                    <p class="small mb-0 mt-1 text-success"><i class="bi bi-check-circle-fill me-1"></i>Completed</p>
                                <?php else: ?>
                                    <small class="text-muted">Waiting for seller to ship</small>
                                    <p class="small mb-0 mt-1 text-muted"><i class="bi bi-clock me-1"></i>Pending</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $order['status'] === 'delivered' ? 'active' : ''; ?>">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <h6 class="fw-bold">Delivered</h6>
                                <?php if ($order['status'] === 'delivered'): ?>
                                    <small class="text-muted">Order delivered successfully</small>
                                    <p class="small mb-0 mt-1 text-success"><i class="bi bi-check-circle-fill me-1"></i>Completed</p>
                                <?php else: ?>
                                    <small class="text-muted">Pending delivery</small>
                                    <p class="small mb-0 mt-1 text-muted"><i class="bi bi-clock me-1"></i>Pending</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-gear me-2"></i>Actions</h5>
                </div>
                <div class="card-body p-4">
                    <?php if ($order['status'] === 'delivered'): ?>
                        <a href="add_review.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-primary w-100 mb-3 py-2">
                            <i class="bi bi-star-fill me-2"></i>Leave Review
                        </a>
                    <?php endif; ?>
                    
                    <a href="orders.php" class="btn btn-outline-secondary w-100 py-2">
                        <i class="bi bi-arrow-left me-2"></i>Back to My Orders
                    </a>
                    
                    <div class="mt-4 p-3 bg-light rounded">
                        <h6 class="fw-bold mb-2"><i class="bi bi-question-circle me-2"></i>Need Help?</h6>
                        <p class="small mb-0">If you have any questions about your order, please contact our customer support.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 20px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}

.timeline-item {
    position: relative;
    padding-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -16px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #dee2e6;
    border: 2px solid #fff;
}

.timeline-item.active .timeline-marker {
    background: #0d6efd;
}

.timeline-content h6 {
    margin-bottom: 5px;
    font-size: 14px;
}

.timeline-content small {
    color: #6c757d;
    font-size: 12px;
}
</style>

<?php include 'footer.php'; ?>
