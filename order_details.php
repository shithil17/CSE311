<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'Order Details - ECommerce Store';
include 'header.php';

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

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-receipt"></i> Order Details</h2>
    <a href="orders.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Orders
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Order Summary Card -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
                    <?php
                    $status_class = match($order['status']) {
                        'processing' => 'bg-warning',
                        'shipped' => 'bg-info',
                        'delivered' => 'bg-success',
                        default => 'bg-secondary'
                    };
                    ?>
                    <span class="badge <?php echo $status_class; ?> fs-6">
                        <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                        <p><strong>Total Items:</strong> <?php echo $order['item_count']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Status:</strong> 
                            <span class="badge <?php echo $status_class; ?>">
                                <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                            </span>
                        </p>
                        <p><strong>Total Amount:</strong> <span class="h5 text-primary"><?php echo formatPrice($order['total_amount']); ?></span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Ordered Items</h5>
            </div>
            <div class="card-body">
                <?php if ($items): ?>
                    <?php 
                    $current_store = '';
                    foreach ($items as $item): 
                        if ($current_store !== $item['store_name']):
                            if ($current_store !== '') echo '</div></div>'; // Close previous store section
                            $current_store = $item['store_name'];
                    ?>
                        <div class="mb-4">
                            <div class="d-flex align-items-center mb-3 p-2 bg-light rounded">
                                <i class="bi bi-shop me-2"></i>
                                <strong><?php echo htmlspecialchars($item['store_name']); ?></strong>
                                <small class="text-muted ms-2">
                                    Sold by <?php echo htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']); ?>
                                </small>
                            </div>
                            <div class="row">
                    <?php endif; ?>
                        
                        <div class="col-12 mb-3">
                            <div class="d-flex align-items-center p-3 border rounded">
                                <img src="<?php echo displayImage($item['product_image']); ?>" 
                                     class="me-3" style="width: 80px; height: 80px; object-fit: cover;" 
                                     alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['p_name']); ?></h6>
                                    <p class="text-muted mb-1">Quantity: <?php echo $item['quantity']; ?></p>
                                    <p class="mb-0">
                                        <strong>Unit Price:</strong> <?php echo formatPrice($item['unit_price']); ?>
                                        <span class="ms-3"><strong>Subtotal:</strong> <?php echo formatPrice($item['quantity'] * $item['unit_price']); ?></span>
                                    </p>
                                </div>
                                <div>
                                    <a href="product_detail.php?pid=<?php echo $item['pid']; ?>" class="btn btn-outline-primary btn-sm">
                                        View Product
                                    </a>
                                    <?php if ($order['status'] === 'delivered'): ?>
                                        <?php
                                        // Check if user already reviewed this product
                                        $review_check = $pdo->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
                                        $review_check->execute([$user_id, $item['pid']]);
                                        $already_reviewed = $review_check->fetch();
                                        ?>
                                        <?php if (!$already_reviewed): ?>
                                            <a href="product_detail.php?pid=<?php echo $item['pid']; ?>#review-form" class="btn btn-warning btn-sm ms-1">
                                                <i class="bi bi-star"></i> Review
                                            </a>
                                        <?php else: ?>
                                            <span class="btn btn-sm btn-outline-success ms-1 disabled">
                                                <i class="bi bi-check"></i> Reviewed
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                    <?php endforeach; ?>
                    </div></div> <!-- Close last store section -->
                <?php else: ?>
                    <p class="text-muted">No items found for this order.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Order Status Timeline -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Order Status</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'active' : ''; ?>">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <h6>Order Placed</h6>
                            <small><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></small>
                        </div>
                    </div>
                    
                    <div class="timeline-item <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'active' : ''; ?>">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <h6>Shipped</h6>
                            <small><?php echo $order['status'] === 'shipped' || $order['status'] === 'delivered' ? 'Your order has been shipped' : 'Waiting for seller to ship'; ?></small>
                        </div>
                    </div>
                    
                    <div class="timeline-item <?php echo $order['status'] === 'delivered' ? 'active' : ''; ?>">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <h6>Delivered</h6>
                            <small><?php echo $order['status'] === 'delivered' ? 'Order delivered successfully' : 'Pending delivery'; ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <?php if ($order['status'] === 'delivered'): ?>
                    <a href="add_review.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-primary btn-sm mb-2 w-100">
                        <i class="bi bi-star"></i> Leave Review
                    </a>
                <?php endif; ?>
                
                <a href="orders.php" class="btn btn-outline-secondary btn-sm w-100 mt-2">
                    <i class="bi bi-list"></i> View All Orders
                </a>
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
