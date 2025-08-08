<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'My Orders - ECommerce Store';
include 'header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user's orders with calculated total
$orders_query = "SELECT o.*, 
                 GROUP_CONCAT(CONCAT(p.p_name, ' (', oi.quantity, ')') SEPARATOR ', ') as items,
                 SUM(oi.quantity * oi.unit_price) as total_amount
                 FROM `ORDER` o
                 LEFT JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
                 LEFT JOIN PRODUCT p ON oi.pid = p.pid
                 WHERE o.cust_id = ?
                 GROUP BY o.order_id
                 ORDER BY o.created_at DESC";
$orders_stmt = $conn->prepare($orders_query);
$orders_stmt->bind_param("s", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
?>

<h2>My Orders</h2>

<?php if ($orders_result && $orders_result->num_rows > 0): ?>
    <div class="row">
        <?php while ($order = $orders_result->fetch_assoc()): ?>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Order #<?php echo $order['order_id']; ?></h5>
                        <span class="badge bg-<?php 
                            echo $order['status'] === 'delivered' ? 'success' : 
                                ($order['status'] === 'cancelled' ? 'danger' : 'primary');
                        ?> fs-6"><?php echo ucfirst($order['status']); ?></span>
                    </div>
                    <div class="card-body">
                        <p><strong>Items:</strong> <?php echo htmlspecialchars($order['items']); ?></p>
                        <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                        <p><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                        <p><strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($order['last_updated'])); ?></p>
                        
                        <a href="order_detail.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline-primary btn-sm">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">
        <h4>No orders yet</h4>
        <p>You haven't placed any orders yet.</p>
        <a href="products.php" class="btn btn-primary">Start Shopping</a>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'footer.php';
?>
