<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$page_title = 'Seller Dashboard - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Get seller's store
$store = getStoreByUser($seller_id);

if (!$store) {
    $_SESSION['error'] = "You need to create a store first before accessing the dashboard.";
    redirect('create_store.php');
}

// Get dashboard statistics
$stats_query = "
    SELECT 
        COUNT(DISTINCT p.pid) as total_products,
        COUNT(DISTINCT CASE WHEN p.stock <= 5 AND p.stock > 0 THEN p.pid END) as low_stock_products,
        COUNT(DISTINCT CASE WHEN p.stock = 0 THEN p.pid END) as out_of_stock_products,
        COUNT(DISTINCT o.order_id) as total_orders,
        COUNT(DISTINCT CASE WHEN o.status = 'processing' THEN o.order_id END) as pending_orders,
        COUNT(DISTINCT CASE WHEN o.status = 'shipped' THEN o.order_id END) as shipped_orders,
        COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.order_id END) as delivered_orders,
        COALESCE(SUM(CASE WHEN o.status IN ('shipped', 'delivered') THEN oi.quantity * oi.unit_price END), 0) as total_revenue,
        COALESCE(SUM(CASE WHEN o.status IN ('shipped', 'delivered') THEN oi.quantity END), 0) as total_units_sold
    FROM STORE s
    LEFT JOIN PRODUCT p ON s.store_id = p.store_id
    LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
    LEFT JOIN `ORDER` o ON oi.order_id = o.order_id AND o.status != 'incart'
    WHERE s.seller_id = ?
    GROUP BY s.store_id
";

$stats_stmt = $pdo->prepare($stats_query);
$stats_stmt->execute([$seller_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent orders
$recent_orders_query = "
    SELECT DISTINCT
        o.order_id, 
        o.status, 
        o.created_at,
        u.first_name, 
        u.last_name,
        SUM(oi.quantity * oi.unit_price) as order_total,
        COUNT(oi.pid) as item_count
    FROM `ORDER` o
    JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
    JOIN PRODUCT p ON oi.pid = p.pid
    JOIN STORE s ON p.store_id = s.store_id
    JOIN CUSTOMER c ON o.cust_id = c.user_id
    JOIN USERS u ON c.user_id = u.user_id
    WHERE s.seller_id = ? AND o.status != 'incart'
    GROUP BY o.order_id, o.status, o.created_at, u.first_name, u.last_name
    ORDER BY o.created_at DESC
    LIMIT 5
";

$recent_orders_stmt = $pdo->prepare($recent_orders_query);
$recent_orders_stmt->execute([$seller_id]);
$recent_orders = $recent_orders_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top selling products
$top_products_query = "
    SELECT 
        p.pid,
        p.p_name,
        p.price,
        p.stock,
        p.product_image,
        COALESCE(SUM(CASE WHEN o.status IN ('shipped', 'delivered') THEN oi.quantity END), 0) as units_sold,
        COALESCE(SUM(CASE WHEN o.status IN ('shipped', 'delivered') THEN oi.quantity * oi.unit_price END), 0) as revenue
    FROM PRODUCT p
    JOIN STORE s ON p.store_id = s.store_id
    LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
    LEFT JOIN `ORDER` o ON oi.order_id = o.order_id
    WHERE s.seller_id = ?
    GROUP BY p.pid, p.p_name, p.price, p.stock, p.product_image
    ORDER BY units_sold DESC
    LIMIT 5
";

$top_products_stmt = $pdo->prepare($top_products_query);
$top_products_stmt->execute([$seller_id]);
$top_products = $top_products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly revenue data for chart (last 6 months)
$monthly_revenue_query = "
    SELECT 
        DATE_FORMAT(o.created_at, '%Y-%m') as month,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) as revenue
    FROM `ORDER` o
    JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
    JOIN PRODUCT p ON oi.pid = p.pid
    JOIN STORE s ON p.store_id = s.store_id
    WHERE s.seller_id = ? 
        AND o.status IN ('shipped', 'delivered')
        AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
    ORDER BY month ASC
";

$monthly_revenue_stmt = $pdo->prepare($monthly_revenue_query);
$monthly_revenue_stmt->execute([$seller_id]);
$monthly_revenue = $monthly_revenue_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="bi bi-speedometer2"></i> Seller Dashboard</h2>
        <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</p>
    </div>
    <div>
        <a href="add_product.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Product
        </a>
        <a href="create_store.php" class="btn btn-outline-secondary">
            <i class="bi bi-shop"></i> Manage Store
        </a>
    </div>
</div>

<!-- Store Info -->
<div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4><i class="bi bi-shop"></i> <?php echo htmlspecialchars($store['store_name']); ?></h4>
                <p class="mb-0">Store ID: <?php echo $store['store_id']; ?></p>
            </div>
            <div class="text-end">
                <h3><?php echo formatPrice($stats['total_revenue'] ?: 0); ?></h3>
                <p class="mb-0">Total Revenue</p>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body text-center">
                <i class="bi bi-box-seam fs-1"></i>
                <h4><?php echo $stats['total_products'] ?: 0; ?></h4>
                <p class="mb-0">Total Products</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body text-center">
                <i class="bi bi-cart-check fs-1"></i>
                <h4><?php echo $stats['total_orders'] ?: 0; ?></h4>
                <p class="mb-0">Total Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body text-center">
                <i class="bi bi-graph-up fs-1"></i>
                <h4><?php echo $stats['total_units_sold'] ?: 0; ?></h4>
                <p class="mb-0">Units Sold</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body text-center">
                <i class="bi bi-exclamation-triangle fs-1"></i>
                <h4><?php echo $stats['low_stock_products'] ?: 0; ?></h4>
                <p class="mb-0">Low Stock</p>
            </div>
        </div>
    </div>
</div>

<!-- Order Status Overview -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <h5 class="text-warning"><?php echo $stats['pending_orders'] ?: 0; ?></h5>
                <p class="mb-0">Processing Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <h5 class="text-info"><?php echo $stats['shipped_orders'] ?: 0; ?></h5>
                <p class="mb-0">Shipped Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <h5 class="text-success"><?php echo $stats['delivered_orders'] ?: 0; ?></h5>
                <p class="mb-0">Delivered Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-danger">
            <div class="card-body text-center">
                <h5 class="text-danger"><?php echo $stats['out_of_stock_products'] ?: 0; ?></h5>
                <p class="mb-0">Out of Stock</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Orders -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6><i class="bi bi-clock-history"></i> Recent Orders</h6>
                <a href="seller_orders.php" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_orders)): ?>
                    <div class="text-center text-muted">
                        <i class="bi bi-inbox display-1"></i>
                        <p>No orders yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo substr($order['order_id'], -8); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo date('M j', strtotime($order['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                            <br>
                                            <small class="text-muted"><?php echo $order['item_count']; ?> items</small>
                                        </td>
                                        <td><?php echo formatPrice($order['order_total']); ?></td>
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
                                            <span class="badge <?php echo $status_class; ?> text-capitalize">
                                                <?php echo $order['status']; ?>
                                            </span>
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

    <!-- Top Selling Products -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6><i class="bi bi-trophy"></i> Top Selling Products</h6>
                <a href="seller_products.php" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($top_products)): ?>
                    <div class="text-center text-muted">
                        <i class="bi bi-box-seam display-1"></i>
                        <p>No products yet</p>
                        <a href="add_product.php" class="btn btn-primary btn-sm">Add Product</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($top_products as $index => $product): ?>
                        <div class="d-flex align-items-center mb-3 <?php echo $index < count($top_products) - 1 ? 'border-bottom pb-3' : ''; ?>">
                            <div class="me-3">
                                <img src="<?php echo displayImage($product['product_image']); ?>" 
                                     class="rounded" style="width: 50px; height: 50px; object-fit: cover;" 
                                     alt="Product">
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                <div class="d-flex justify-content-between">
                                    <small class="text-muted">
                                        <?php echo $product['units_sold']; ?> sold • <?php echo formatPrice($product['price']); ?>
                                    </small>
                                    <small class="fw-bold text-success">
                                        <?php echo formatPrice($product['revenue']); ?>
                                    </small>
                                </div>
                                <div class="progress" style="height: 4px;">
                                    <div class="progress-bar bg-success" 
                                         style="width: <?php echo min(100, ($product['units_sold'] / max(1, $top_products[0]['units_sold'])) * 100); ?>%"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6><i class="bi bi-lightning"></i> Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="add_product.php" class="btn btn-outline-primary w-100">
                            <i class="bi bi-plus-circle"></i><br>
                            Add New Product
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="seller_orders.php" class="btn btn-outline-success w-100">
                            <i class="bi bi-box-seam"></i><br>
                            Manage Orders
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="seller_products.php" class="btn btn-outline-info w-100">
                            <i class="bi bi-grid"></i><br>
                            View All Products
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="create_store.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-shop"></i><br>
                            Store Settings
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alerts and Notifications -->
<?php if (($stats['low_stock_products'] ?: 0) > 0 || ($stats['pending_orders'] ?: 0) > 0): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-warning">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Attention Required</h6>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <?php if (($stats['pending_orders'] ?: 0) > 0): ?>
                            <li>You have <strong><?php echo $stats['pending_orders']; ?></strong> orders waiting to be processed. <a href="seller_orders.php">Manage Orders</a></li>
                        <?php endif; ?>
                        <?php if (($stats['low_stock_products'] ?: 0) > 0): ?>
                            <li>You have <strong><?php echo $stats['low_stock_products']; ?></strong> products with low stock (≤5 units). <a href="seller_products.php?stock=low">View Products</a></li>
                        <?php endif; ?>
                        <?php if (($stats['out_of_stock_products'] ?: 0) > 0): ?>
                            <li>You have <strong><?php echo $stats['out_of_stock_products']; ?></strong> products out of stock. <a href="seller_products.php?stock=out">View Products</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>