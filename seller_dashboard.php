<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Get seller's store
$store = getStoreByUser($seller_id);

if (!$store) {
    $_SESSION['error'] = "You need to create a store first before accessing the dashboard.";
    redirect('create_store.php');
}

$page_title = 'Seller Dashboard - ECommerce Store';
include 'header.php';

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
        o.total_amount as order_total,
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

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-primary text-white p-4 rounded-3 shadow-sm store-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1 fw-bold"><i class="bi bi-shop"></i> <?php echo htmlspecialchars($store['store_name']); ?></h2>
                        <p class="mb-0 fs-5">Welcome back, <?php echo $_SESSION['first_name']; ?>! <span class="badge bg-light text-primary">Seller Dashboard</span></p>
                    </div>
                    <div>
                        <a href="create_store.php" class="btn btn-light btn-lg shadow-sm">
                            <i class="bi bi-pencil-square"></i> Edit Store
                        </a>
                    </div>
                </div>
            </div>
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
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Total Products</h6>
                    <div class="bg-primary text-white p-3 rounded-circle">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $stats['total_products'] ?: 0; ?></h3>
                <p class="text-muted mb-0 small">Items in your inventory</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Low Stock Items</h6>
                    <div class="bg-warning text-white p-3 rounded-circle">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $stats['low_stock_products'] ?: 0; ?></h3>
                <p class="text-muted mb-0 small">Items need restocking</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo ($stats['low_stock_products'] > 0 && $stats['total_products'] > 0) ? min(100, ($stats['low_stock_products'] / $stats['total_products']) * 100) : 0; ?>%" aria-valuenow="<?php echo ($stats['low_stock_products'] > 0 && $stats['total_products'] > 0) ? min(100, ($stats['low_stock_products'] / $stats['total_products']) * 100) : 0; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Total Orders</h6>
                    <div class="bg-success text-white p-3 rounded-circle">
                        <i class="bi bi-cart-check"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $stats['total_orders'] ?: 0; ?></h3>
                <p class="text-muted mb-0 small">Orders received</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Units Sold</h6>
                    <div class="bg-info text-white p-3 rounded-circle">
                        <i class="bi bi-graph-up"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $stats['total_units_sold'] ?: 0; ?></h3>
                <p class="text-muted mb-0 small">Total sales</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Status Overview -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body text-center p-4">
                <div class="icon-circle bg-warning bg-opacity-10 mx-auto mb-3">
                    <i class="bi bi-hourglass-split text-warning"></i>
                </div>
                <div class="display-4 text-warning mb-2 fw-bold"><?php echo $stats['pending_orders'] ?: 0; ?></div>
                <h5 class="fw-bold">Processing</h5>
                <p class="text-muted">Orders to fulfill</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-warning" role="progressbar" 
                        style="width: <?php echo ($stats['total_orders'] > 0) ? ($stats['pending_orders'] / $stats['total_orders']) * 100 : 0; ?>%" 
                        aria-valuenow="<?php echo ($stats['total_orders'] > 0) ? ($stats['pending_orders'] / $stats['total_orders']) * 100 : 0; ?>" 
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body text-center p-4">
                <div class="icon-circle bg-info bg-opacity-10 mx-auto mb-3">
                    <i class="bi bi-truck text-info"></i>
                </div>
                <div class="display-4 text-info mb-2 fw-bold"><?php echo $stats['shipped_orders'] ?: 0; ?></div>
                <h5 class="fw-bold">Shipped</h5>
                <p class="text-muted">Orders in transit</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-info" role="progressbar" 
                        style="width: <?php echo ($stats['total_orders'] > 0) ? ($stats['shipped_orders'] / $stats['total_orders']) * 100 : 0; ?>%" 
                        aria-valuenow="<?php echo ($stats['total_orders'] > 0) ? ($stats['shipped_orders'] / $stats['total_orders']) * 100 : 0; ?>" 
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body text-center p-4">
                <div class="icon-circle bg-success bg-opacity-10 mx-auto mb-3">
                    <i class="bi bi-check-circle text-success"></i>
                </div>
                <div class="display-4 text-success mb-2 fw-bold"><?php echo $stats['delivered_orders'] ?: 0; ?></div>
                <h5 class="fw-bold">Delivered</h5>
                <p class="text-muted">Completed orders</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-success" role="progressbar" 
                        style="width: <?php echo ($stats['total_orders'] > 0) ? ($stats['delivered_orders'] / $stats['total_orders']) * 100 : 0; ?>%" 
                        aria-valuenow="<?php echo ($stats['total_orders'] > 0) ? ($stats['delivered_orders'] / $stats['total_orders']) * 100 : 0; ?>" 
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body text-center p-4">
                <div class="icon-circle bg-danger bg-opacity-10 mx-auto mb-3">
                    <i class="bi bi-x-circle text-danger"></i>
                </div>
                <div class="display-4 text-danger mb-2 fw-bold"><?php echo $stats['out_of_stock_products'] ?: 0; ?></div>
                <h5 class="fw-bold">Out of Stock</h5>
                <p class="text-muted">Products unavailable</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-danger" role="progressbar" 
                        style="width: <?php echo ($stats['total_products'] > 0) ? ($stats['out_of_stock_products'] / $stats['total_products']) * 100 : 0; ?>%" 
                        aria-valuenow="<?php echo ($stats['total_products'] > 0) ? ($stats['out_of_stock_products'] / $stats['total_products']) * 100 : 0; ?>" 
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Orders -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history"></i> Recent Orders</h6>
                <a href="seller_orders.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-eye"></i> View All
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_orders)): ?>
                    <div class="text-center py-5">
                        <div class="empty-state-icon mb-3">
                            <i class="bi bi-inbox" style="font-size: 3rem; color: #adb5bd;"></i>
                        </div>
                        <h6 class="fw-bold">No Recent Orders</h6>
                        <p class="text-muted">Your recent orders will appear here</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Order</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <strong class="fw-bold">#<?php echo substr($order['order_id'], -8); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo date('M j', strtotime($order['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle bg-secondary bg-opacity-10 me-2">
                                                    <span><?php echo strtoupper(substr($order['first_name'], 0, 1)); ?></span>
                                                </div>
                                                <div>
                                                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo $order['item_count']; ?> items</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="fw-bold"><?php echo formatPrice($order['order_total']); ?></td>
                                        <td>
                                            <?php
                                            $status_class = match($order['status']) {
                                                'processing' => 'bg-warning',
                                                'shipped' => 'bg-info',
                                                'delivered' => 'bg-success',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            $status_icon = match($order['status']) {
                                                'processing' => 'hourglass-split',
                                                'shipped' => 'truck',
                                                'delivered' => 'check-circle',
                                                'cancelled' => 'x-circle',
                                                default => 'circle'
                                            };
                                            ?>
                                            <span class="badge rounded-pill <?php echo $status_class; ?> text-capitalize px-3 py-2">
                                                <i class="bi bi-<?php echo $status_icon; ?> me-1"></i>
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
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-trophy"></i> Top Selling Products</h6>
                <a href="seller_products.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-eye"></i> View All
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($top_products)): ?>
                    <div class="text-center py-5">
                        <div class="empty-state-icon mb-3">
                            <i class="bi bi-box-seam" style="font-size: 3rem; color: #adb5bd;"></i>
                        </div>
                        <h6 class="fw-bold">No Products Yet</h6>
                        <p class="text-muted">Your top-selling products will appear here</p>
                        <a href="add_product.php" class="btn btn-primary btn-sm rounded-pill px-4">
                            <i class="bi bi-plus-circle me-1"></i> Add Product
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($top_products as $index => $product): ?>
                        <div class="d-flex align-items-center p-3 <?php echo $index < count($top_products) - 1 ? 'border-bottom' : ''; ?>">
                            <div class="position-relative me-3">
                                <img src="<?php echo displayImage($product['product_image']); ?>" 
                                     class="rounded shadow-sm" style="width: 60px; height: 60px; object-fit: cover;" 
                                     alt="Product">
                                <?php if ($index < 3): ?>
                                <div class="position-absolute top-0 start-0 translate-middle badge rounded-pill bg-<?php echo $index === 0 ? 'warning' : ($index === 1 ? 'secondary' : 'info'); ?>">
                                    <i class="bi bi-trophy-fill"></i> <?php echo $index + 1; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                <div class="d-flex justify-content-between">
                                    <small class="text-muted">
                                        <i class="bi bi-box-seam me-1"></i> <?php echo $product['units_sold']; ?> sold • <?php echo formatPrice($product['price']); ?>
                                    </small>
                                    <small class="fw-bold text-success">
                                        <i class="bi bi-graph-up me-1"></i> <?php echo formatPrice($product['revenue']); ?>
                                    </small>
                                </div>
                                <div class="progress mt-2" style="height: 6px;">
                                    <div class="progress-bar bg-primary" 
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
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
            </div>
            <div class="card-body p-4 quick-actions">
                <div class="row g-4">
                    <div class="col-md-3">
                        <a href="add_product.php" class="btn btn-primary d-flex flex-column align-items-center justify-content-center py-4 h-100 shadow-sm">
                            <div class="icon-circle bg-white text-primary mb-3">
                                <i class="bi bi-plus-circle"></i>
                            </div>
                            <span class="fw-bold">Add New Product</span>
                            <small class="text-white-50 mt-1">Create a new listing</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="seller_orders.php" class="btn btn-success d-flex flex-column align-items-center justify-content-center py-4 h-100 shadow-sm">
                            <div class="icon-circle bg-white text-success mb-3">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <span class="fw-bold">Manage Orders</span>
                            <small class="text-white-50 mt-1"><?php echo $stats['pending_orders']; ?> pending orders</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="seller_products.php" class="btn btn-info text-white d-flex flex-column align-items-center justify-content-center py-4 h-100 shadow-sm">
                            <div class="icon-circle bg-white text-info mb-3">
                                <i class="bi bi-grid"></i>
                            </div>
                            <span class="fw-bold">View Products</span>
                            <small class="text-white-50 mt-1"><?php echo $stats['total_products']; ?> products</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="create_store.php" class="btn btn-secondary d-flex flex-column align-items-center justify-content-center py-4 h-100 shadow-sm">
                            <div class="icon-circle bg-white text-secondary mb-3">
                                <i class="bi bi-gear"></i>
                            </div>
                            <span class="fw-bold">Store Settings</span>
                            <small class="text-white-50 mt-1">Update store details</small>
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