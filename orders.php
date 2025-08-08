<?php

require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'My Orders - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    // Fixed orders query - using created_at instead of non-existent order_date
    $orders_query = "
        SELECT 
            o.order_id,
            o.status,
            o.created_at,
            o.last_updated,
            COUNT(oi.pid) as item_count,
            o.total_amount
        FROM `ORDER` o
        LEFT JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
        WHERE o.cust_id = ? AND o.status != 'incart'
        GROUP BY o.order_id, o.status, o.created_at, o.last_updated, o.total_amount
        ORDER BY o.created_at DESC
    ";
    
    $orders_stmt = $pdo->prepare($orders_query);
    $orders_stmt->execute([$user_id]);
    $orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error loading orders: " . $e->getMessage() . "</div>";
    $orders = [];
}
?>

<h2><i class="bi bi-bag"></i> My Orders</h2>
<p class="text-muted">Track your order status and view order history</p>

<?php if ($orders && count($orders) > 0): ?>
    <div class="row">
        <?php foreach ($orders as $order): ?>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
                        <span class="badge bg-<?php 
                            echo $order['status'] === 'delivered' ? 'success' : 
                                ($order['status'] === 'cancelled' ? 'danger' : 'primary');
                        ?> fs-6"><?php echo ucfirst(htmlspecialchars($order['status'])); ?></span>
                    </div>
                    <div class="card-body">
                        <p><strong>Items:</strong> <?php echo $order['item_count'] ?: 0; ?> item(s)</p>
                        <p><strong>Total:</strong> <?php echo formatPrice($order['total_amount'] ?: 0); ?></p>
                        <p><strong>Date:</strong> <?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                        <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline-primary btn-sm">View Details</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">
        <h4>No orders yet</h4>
        <p>You haven't placed any orders yet. Start shopping!</p>
        <a href="products.php" class="btn btn-primary">Browse Products</a>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>