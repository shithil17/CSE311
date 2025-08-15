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

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>My Orders</h2>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">My Orders</li>
                </ol>
            </nav>
            <p class="text-muted">Track your order status and view order history</p>
        </div>
    </div>

    <?php if ($orders && count($orders) > 0): ?>
        <div class="row">
            <?php foreach ($orders as $order): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0">Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
                            <?php 
                                $status_class = match($order['status']) {
                                    'processing' => 'bg-warning text-dark',
                                    'shipped' => 'bg-info text-dark',
                                    'delivered' => 'bg-success',
                                    'cancelled' => 'bg-danger',
                                    default => 'bg-primary'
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
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-box fs-4 text-primary"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Items</p>
                                    <h5 class="fw-bold mb-0"><?php echo $order['item_count'] ?: 0; ?> item(s)</h5>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-currency-dollar fs-4 text-success"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Total</p>
                                    <h5 class="fw-bold mb-0"><?php echo formatPrice($order['total_amount'] ?: 0); ?></h5>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-center mb-4">
                                <div class="bg-light rounded-circle p-3 me-3">
                                    <i class="bi bi-calendar-date fs-4 text-info"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0">Order Date</p>
                                    <h5 class="fw-bold mb-0"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></h5>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-primary">
                                    <i class="bi bi-eye me-2"></i>View Order Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-5 text-center">
                <div class="mb-4">
                    <i class="bi bi-bag-x text-muted" style="font-size: 5rem;"></i>
                </div>
                <h4 class="fw-bold mb-3">No Orders Yet</h4>
                <p class="text-muted mb-4">You haven't placed any orders yet. Start shopping to see your orders here!</p>
                <a href="products.php" class="btn btn-primary btn-lg px-4">
                    <i class="bi bi-shop me-2"></i>Browse Products
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>