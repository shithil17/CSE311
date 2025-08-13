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

// Calculate statistics for dashboard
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
$stats_result = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Ensure we have proper default values if query returns null
$stats = [
    'total_products' => $stats_result['total_products'] ?? 0,
    'low_stock_products' => $stats_result['low_stock_products'] ?? 0,
    'out_of_stock_products' => $stats_result['out_of_stock_products'] ?? 0,
    'total_orders' => $stats_result['total_orders'] ?? 0,
    'pending_orders' => $stats_result['pending_orders'] ?? 0,
    'shipped_orders' => $stats_result['shipped_orders'] ?? 0,
    'delivered_orders' => $stats_result['delivered_orders'] ?? 0,
    'total_revenue' => $stats_result['total_revenue'] ?? 0,
    'total_units_sold' => $stats_result['total_units_sold'] ?? 0
];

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

$page_title = 'Seller Dashboard - ECommerce Store';
include 'header.php';
?>

<style>
    :root {
        --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --gradient-warning: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --gradient-info: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-danger: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        --shadow-soft: 0 8px 30px rgba(0, 0, 0, 0.12);
        --shadow-hover: 0 15px 40px rgba(0, 0, 0, 0.15);
        --border-radius: 20px;
        --glass-bg: rgba(255, 255, 255, 0.25);
        --glass-border: rgba(255, 255, 255, 0.18);
    }

    .dashboard-header {
        background: var(--gradient-primary);
        border-radius: var(--border-radius);
        color: white;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
        position: relative;
        overflow: hidden;
    }

    .dashboard-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        transform: translate(50%, -50%);
    }

    .dashboard-header h2 {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }

    .modern-stat-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 1.5rem;
        box-shadow: var(--shadow-soft);
        border: none;
        transition: all 0.3s ease;
        height: 100%;
        position: relative;
        overflow: hidden;
    }

    .modern-stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-hover);
    }

    .modern-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        border-radius: var(--border-radius) var(--border-radius) 0 0;
    }

    .stat-products::before {
        background: var(--gradient-primary);
    }

    .stat-low-stock::before {
        background: var(--gradient-warning);
    }

    .stat-orders::before {
        background: var(--gradient-success);
    }

    .stat-units::before {
        background: var(--gradient-info);
    }

    .stat-processing::before {
        background: var(--gradient-warning);
    }

    .stat-shipped::before {
        background: var(--gradient-info);
    }

    .stat-delivered::before {
        background: var(--gradient-success);
    }

    .stat-out-stock::before {
        background: var(--gradient-danger);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
        margin-bottom: 1rem;
        box-shadow: var(--shadow-soft);
    }

    .modern-card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: none;
        overflow: hidden;
    }

    .card-header-modern {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.7) 100%);
        backdrop-filter: blur(10px);
        border: none;
        padding: 1.5rem;
        border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    }

    .order-row {
        transition: all 0.3s ease;
        border: none;
    }

    .order-row:hover {
        background: rgba(102, 126, 234, 0.05);
        transform: translateX(5px);
    }

    .product-item {
        transition: all 0.3s ease;
        padding: 1rem;
        border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    }

    .product-item:hover {
        background: rgba(102, 126, 234, 0.05);
    }

    .product-item:last-child {
        border-bottom: none;
    }

    .avatar-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        color: white;
        font-size: 0.875rem;
    }

    .rank-badge {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 600;
        color: white;
    }

    .quick-action-btn {
        background: white;
        border-radius: var(--border-radius);
        padding: 2rem 1.5rem;
        box-shadow: var(--shadow-soft);
        border: none;
        transition: all 0.3s ease;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        text-align: center;
    }

    .quick-action-btn:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-hover);
        color: white;
    }

    .quick-action-btn.btn-add {
        background: var(--gradient-primary);
        color: white;
    }

    .quick-action-btn.btn-orders {
        background: var(--gradient-success);
        color: white;
    }

    .quick-action-btn.btn-products {
        background: var(--gradient-info);
        color: white;
    }

    .quick-action-btn.btn-settings {
        background: var(--gradient-secondary);
        color: white;
    }

    .alert-modern {
        background: linear-gradient(135deg, rgba(255, 193, 7, 0.1) 0%, rgba(255, 193, 7, 0.05) 100%);
        border: 1px solid rgba(255, 193, 7, 0.2);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
    }

    .empty-state {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.7) 100%);
        backdrop-filter: blur(10px);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 3rem 2rem;
        text-align: center;
    }

    .empty-state-icon {
        font-size: 3rem;
        color: #dee2e6;
        margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
        .dashboard-header {
            padding: 1.5rem;
        }

        .dashboard-header h2 {
            font-size: 2rem;
        }

        .quick-action-btn {
            padding: 1.5rem 1rem;
        }
    }
</style>

<div class="container-fluid px-4">
    <!-- Modern Dashboard Header -->
    <div class="dashboard-header">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2><i class="bi bi-shop me-3"></i><?php echo htmlspecialchars($store['store_name']); ?></h2>
                <p class="mb-0 opacity-90 fs-5">Welcome back, <?php echo $_SESSION['first_name']; ?>! Manage your store
                    and track performance</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <div class="d-flex justify-content-lg-end justify-content-start gap-2">
                    <span class="badge bg-light text-primary px-3 py-2 fs-6">
                        <i
                            class="bi bi-currency-dollar me-1"></i><?php echo formatPrice($stats['total_revenue'] ?: 0); ?>
                    </span>
                    <a href="create_store.php" class="btn btn-light btn-modern">
                        <i class="bi bi-gear me-2"></i>Store Settings
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-products">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Total Products</h6>
                        <p class="text-muted small mb-0">Items in inventory</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-primary);">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #667eea;"><?php echo $stats['total_products'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-primary); width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-low-stock">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Low Stock Items</h6>
                        <p class="text-muted small mb-0">Need restocking</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-warning);">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #fa709a;"><?php echo $stats['low_stock_products'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar"
                        style="background: var(--gradient-warning); width: <?php echo ($stats['low_stock_products'] > 0 && $stats['total_products'] > 0) ? min(100, ($stats['low_stock_products'] / $stats['total_products']) * 100) : 0; ?>%;">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-orders">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Total Orders</h6>
                        <p class="text-muted small mb-0">Orders received</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-success);">
                        <i class="bi bi-cart-check"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #4facfe;"><?php echo $stats['total_orders'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-success); width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-units">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Units Sold</h6>
                        <p class="text-muted small mb-0">Total sales</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-info);">
                        <i class="bi bi-graph-up"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #667eea;"><?php echo $stats['total_units_sold'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-info); width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Status Overview -->
    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-processing">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Processing Orders</h6>
                        <p class="text-muted small mb-0">Orders to fulfill</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-warning);">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #fa709a;"><?php echo $stats['pending_orders'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar"
                        style="background: var(--gradient-warning); width: <?php echo ($stats['total_orders'] > 0) ? ($stats['pending_orders'] / $stats['total_orders']) * 100 : 0; ?>%;">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-shipped">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Shipped Orders</h6>
                        <p class="text-muted small mb-0">Orders in transit</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-info);">
                        <i class="bi bi-truck"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #667eea;"><?php echo $stats['shipped_orders'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar"
                        style="background: var(--gradient-info); width: <?php echo ($stats['total_orders'] > 0) ? ($stats['shipped_orders'] / $stats['total_orders']) * 100 : 0; ?>%;">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-delivered">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Delivered Orders</h6>
                        <p class="text-muted small mb-0">Completed orders</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-success);">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #4facfe;"><?php echo $stats['delivered_orders'] ?: 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar"
                        style="background: var(--gradient-success); width: <?php echo ($stats['total_orders'] > 0) ? ($stats['delivered_orders'] / $stats['total_orders']) * 100 : 0; ?>%;">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-out-stock">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Out of Stock</h6>
                        <p class="text-muted small mb-0">Products unavailable</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-danger);">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #ff9a9e;"><?php echo $stats['out_of_stock_products'] ?: 0; ?>
                </h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar"
                        style="background: var(--gradient-danger); width: <?php echo ($stats['total_products'] > 0) ? ($stats['out_of_stock_products'] / $stats['total_products']) * 100 : 0; ?>%;">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Orders -->
        <div class="col-lg-6">
            <div class="modern-card">
                <div class="card-header-modern">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-clock-history me-2 text-primary"></i>Recent Orders
                        </h6>
                        <a href="seller_orders.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="bi bi-eye me-1"></i>View All
                        </a>
                    </div>
                </div>
                <div class="p-0">
                    <?php if (empty($recent_orders)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="bi bi-inbox"></i>
                            </div>
                            <h6 class="fw-bold">No Recent Orders</h6>
                            <p class="text-muted mb-0">Your recent orders will appear here once customers start placing
                                orders</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <div class="order-row d-flex align-items-center p-3">
                                <div class="avatar-circle me-3" style="background: var(--gradient-primary);">
                                    <?php echo strtoupper(substr($order['first_name'], 0, 1)); ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <h6 class="mb-0 fw-bold">#<?php echo substr($order['order_id'], -8); ?></h6>
                                        <small
                                            class="text-muted"><?php echo date('M j', strtotime($order['created_at'])); ?></small>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                                • <?php echo $order['item_count']; ?> items
                                            </small>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span
                                                class="fw-bold text-success"><?php echo formatPrice($order['order_total']); ?></span>
                                            <?php
                                            $status_class = match ($order['status']) {
                                                'processing' => 'bg-warning',
                                                'shipped' => 'bg-info',
                                                'delivered' => 'bg-success',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $status_class; ?> px-2 py-1 rounded-pill">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Selling Products -->
        <div class="col-lg-6">
            <div class="modern-card">
                <div class="card-header-modern">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-trophy me-2 text-primary"></i>Top Selling Products
                        </h6>
                        <a href="seller_products.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="bi bi-eye me-1"></i>View All
                        </a>
                    </div>
                </div>
                <div class="p-0">
                    <?php if (empty($top_products)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <h6 class="fw-bold">No Products Yet</h6>
                            <p class="text-muted mb-3">Your top-selling products will appear here</p>
                            <a href="add_product.php" class="btn btn-primary btn-sm rounded-pill px-4">
                                <i class="bi bi-plus-circle me-1"></i>Add Product
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($top_products as $index => $product): ?>
                            <div class="product-item d-flex align-items-center">
                                <div class="position-relative me-3">
                                    <img src="<?php echo displayImage($product['product_image']); ?>" class="rounded shadow-sm"
                                        style="width: 60px; height: 60px; object-fit: cover;" alt="Product">
                                    <?php if ($index < 3): ?>
                                        <div
                                            class="position-absolute top-0 start-0 translate-middle rank-badge <?php echo $index === 0 ? 'bg-warning' : ($index === 1 ? 'bg-secondary' : 'bg-info'); ?>">
                                            <?php echo $index + 1; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">
                                            <i class="bi bi-box-seam me-1"></i><?php echo $product['units_sold']; ?> sold •
                                            <?php echo formatPrice($product['price']); ?>
                                        </small>
                                        <small class="fw-bold text-success">
                                            <i class="bi bi-graph-up me-1"></i><?php echo formatPrice($product['revenue']); ?>
                                        </small>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar"
                                            style="background: var(--gradient-primary); width: <?php echo min(100, ($product['units_sold'] / max(1, $top_products[0]['units_sold'])) * 100); ?>%;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Quick Actions -->
    <div class="row g-4 mt-4">
        <div class="col-12">
            <h5 class="fw-bold mb-4">
                <i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions
            </h5>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="add_product.php" class="quick-action-btn btn-add">
                <div class="stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                    <i class="bi bi-plus-circle"></i>
                </div>
                <h6 class="fw-bold mb-2">Add New Product</h6>
                <small class="opacity-90">Create a new listing</small>
            </a>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="seller_orders.php" class="quick-action-btn btn-orders">
                <div class="stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                    <i class="bi bi-box-seam"></i>
                </div>
                <h6 class="fw-bold mb-2">Manage Orders</h6>
                <small class="opacity-90"><?php echo $stats['pending_orders']; ?> pending orders</small>
            </a>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="seller_products.php" class="quick-action-btn btn-products">
                <div class="stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                    <i class="bi bi-grid"></i>
                </div>
                <h6 class="fw-bold mb-2">View Products</h6>
                <small class="opacity-90"><?php echo $stats['total_products']; ?> products</small>
            </a>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="create_store.php" class="quick-action-btn btn-settings">
                <div class="stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                    <i class="bi bi-gear"></i>
                </div>
                <h6 class="fw-bold mb-2">Store Settings</h6>
                <small class="opacity-90">Update store details</small>
            </a>
        </div>
    </div>

    <!-- Modern Alerts and Notifications -->
    <?php if (($stats['low_stock_products'] ?: 0) > 0 || ($stats['pending_orders'] ?: 0) > 0 || ($stats['out_of_stock_products'] ?: 0) > 0): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert-modern p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="stat-icon me-3"
                            style="background: var(--gradient-warning); width: 50px; height: 50px; font-size: 1.25rem;">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1 text-warning">Attention Required</h6>
                            <p class="mb-0 text-muted">Some items need your immediate attention</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <?php if (($stats['pending_orders'] ?: 0) > 0): ?>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center p-3 bg-white rounded">
                                    <i class="bi bi-hourglass-split text-warning me-3 fs-4"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo $stats['pending_orders']; ?> orders processing</div>
                                        <small class="text-muted">
                                            <a href="seller_orders.php" class="text-decoration-none">Manage Orders →</a>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (($stats['low_stock_products'] ?: 0) > 0): ?>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center p-3 bg-white rounded">
                                    <i class="bi bi-exclamation-triangle text-warning me-3 fs-4"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo $stats['low_stock_products']; ?> low stock items</div>
                                        <small class="text-muted">
                                            <a href="seller_products.php?stock=low" class="text-decoration-none">View Products
                                                →</a>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (($stats['out_of_stock_products'] ?: 0) > 0): ?>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center p-3 bg-white rounded">
                                    <i class="bi bi-x-circle text-danger me-3 fs-4"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo $stats['out_of_stock_products']; ?> out of stock</div>
                                        <small class="text-muted">
                                            <a href="seller_products.php?stock=out" class="text-decoration-none">Restock Now
                                                →</a>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div><?php include 'footer.php'; ?>