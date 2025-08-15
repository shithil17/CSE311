<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = sanitize($_POST['order_id']);
    $new_status = sanitize($_POST['status']);

    // Verify this order belongs to the seller's products
    $verify_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM `ORDER` o
        JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
        JOIN PRODUCT p ON oi.pid = p.pid
        JOIN STORE s ON p.store_id = s.store_id
        WHERE o.order_id = ? AND s.seller_id = ?
    ");
    $verify_stmt->execute([$order_id, $seller_id]);

    if ($verify_stmt->fetchColumn() > 0) {
        try {
            $update_stmt = $pdo->prepare("UPDATE `ORDER` SET status = ? WHERE order_id = ?");
            if ($update_stmt->execute([$new_status, $order_id])) {
                $_SESSION['success'] = "Order status updated successfully!";
            } else {
                $_SESSION['error'] = "Failed to update order status.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Unauthorized action.";
    }

    redirect('seller_orders.php');
}

// Handle status updates via URL parameters (for modal confirmations)
if (isset($_GET['action']) && isset($_GET['order_id'])) {
    $action = sanitize($_GET['action']);
    $order_id = sanitize($_GET['order_id']);

    $new_status = '';
    if ($action === 'ship') {
        $new_status = 'shipped';
    } elseif ($action === 'deliver') {
        $new_status = 'delivered';
    }

    if ($new_status) {
        // Verify this order belongs to the seller's products
        $verify_stmt = $pdo->prepare("
            SELECT COUNT(*) FROM `ORDER` o
            JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
            JOIN PRODUCT p ON oi.pid = p.pid
            JOIN STORE s ON p.store_id = s.store_id
            WHERE o.order_id = ? AND s.seller_id = ?
        ");
        $verify_stmt->execute([$order_id, $seller_id]);

        if ($verify_stmt->fetchColumn() > 0) {
            try {
                $update_stmt = $pdo->prepare("UPDATE `ORDER` SET status = ? WHERE order_id = ?");
                if ($update_stmt->execute([$new_status, $order_id])) {
                    $_SESSION['success'] = "Order status updated successfully!";
                } else {
                    $_SESSION['error'] = "Failed to update order status.";
                }
            } catch (Exception $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "Unauthorized action.";
        }
    }

    redirect('seller_orders.php');
}

$page_title = 'Manage Orders - ECommerce Store';
include 'header.php';
?>

<link rel="stylesheet" href="css/seller_orders.css">

<div class="container-fluid px-4">
    <!-- Modern Header -->
    <div class="orders-header">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2><i class="bi bi-clipboard-check me-3"></i>Order Management</h2>
                <p class="mb-0 opacity-90 fs-5">Process, ship, and track all your customer orders in one place</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="seller_dashboard.php" class="btn btn-light btn-modern me-2">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
                <a href="seller_products.php" class="btn btn-outline-light btn-modern">
                    <i class="bi bi-box-seam me-2"></i>Products
                </a>
            </div>
        </div>
    </div>

    <?php
    // Database queries for orders and status counts
    $pdo = getDBConnection();
    $seller_id = $_SESSION['user_id'];

    $orders_query = "
        SELECT DISTINCT 
            o.order_id, 
            o.status, 
            o.created_at,
            u.first_name, 
            u.last_name, 
            u.email,
            o.total_amount,
            COUNT(oi.pid) as item_count
        FROM `ORDER` o
        JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
        JOIN PRODUCT p ON oi.pid = p.pid
        JOIN STORE s ON p.store_id = s.store_id
        JOIN CUSTOMER c ON o.cust_id = c.user_id
        JOIN USERS u ON c.user_id = u.user_id
        WHERE s.seller_id = ? AND o.status != 'incart'
        GROUP BY o.order_id, o.status, o.created_at, u.first_name, u.last_name, u.email, o.total_amount
        ORDER BY o.created_at DESC
    ";

    $orders_stmt = $pdo->prepare($orders_query);
    $orders_stmt->execute([$seller_id]);
    $orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get status counts
    $status_counts_query = "
        SELECT 
            o.status,
            COUNT(DISTINCT o.order_id) as count
        FROM `ORDER` o
        JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
        JOIN PRODUCT p ON oi.pid = p.pid
        JOIN STORE s ON p.store_id = s.store_id
        WHERE s.seller_id = ? AND o.status != 'incart'
        GROUP BY o.status
    ";

    $status_stmt = $pdo->prepare($status_counts_query);
    $status_stmt->execute([$seller_id]);
    $status_counts = [];
    while ($row = $status_stmt->fetch(PDO::FETCH_ASSOC)) {
        $status_counts[$row['status']] = $row['count'];
    }
    ?>

    <!-- Modern Status Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="modern-stat-card stat-processing">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Processing Orders</h6>
                        <p class="text-muted small mb-0">Awaiting shipment</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-warning);">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #fa709a;"><?php echo $status_counts['processing'] ?? 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-warning); width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="modern-stat-card stat-shipped">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Shipped Orders</h6>
                        <p class="text-muted small mb-0">In transit</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-info);">
                        <i class="bi bi-truck"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #667eea;"><?php echo $status_counts['shipped'] ?? 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-info); width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="modern-stat-card stat-delivered">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Delivered Orders</h6>
                        <p class="text-muted small mb-0">Completed successfully</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-success);">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #4facfe;"><?php echo $status_counts['delivered'] ?? 0; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-success); width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="bi bi-inbox"></i>
            </div>
            <h3 class="fw-bold">No Orders Yet</h3>
            <p class="text-muted mb-4">You haven't received any orders for your products yet. Once customers place orders,
                they'll appear here.</p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="seller_products.php" class="btn btn-primary btn-modern">
                    <i class="bi bi-box-seam me-2"></i>Manage Products
                </a>
                <a href="seller_dashboard.php" class="btn btn-outline-primary btn-modern">
                    <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Modern Orders Table -->
        <div class="modern-card orders-table">
            <div class="table-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-1">Order Management</h5>
                        <p class="text-white-50 small mb-0">Process, ship, and track all your customer orders</p>
                    </div>
                    <div class="input-group" style="width: 300px;">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" placeholder="Search orders..."
                            id="orderSearch">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="py-3 fw-bold">Order ID</th>
                            <th class="py-3 fw-bold">Customer</th>
                            <th class="py-3 fw-bold">Items</th>
                            <th class="py-3 fw-bold">Total</th>
                            <th class="py-3 fw-bold">Status</th>
                            <th class="py-3 fw-bold">Order Date</th>
                            <th class="py-3 fw-bold text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong class="text-primary">#<?php echo htmlspecialchars($order['order_id']); ?></strong>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="customer-avatar me-3" style="background: var(--gradient-primary);">
                                            <?php echo strtoupper(substr($order['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold">
                                                <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                            </div>
                                            <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?php echo $order['item_count']; ?>
                                        items</span>
                                </td>
                                <td><span class="fw-bold"><?php echo formatPrice($order['total_amount']); ?></span></td>
                                <td>
                                    <?php
                                    $status = $order['status'];
                                    $status_class = 'bg-secondary';
                                    $status_icon = 'bi-circle';

                                    switch ($status) {
                                        case 'processing':
                                            $status_class = 'status-badge' . ' ' . 'bg-warning text-dark';
                                            $status_icon = 'bi-hourglass-split';
                                            break;
                                        case 'shipped':
                                            $status_class = 'status-badge' . ' ' . 'bg-info text-white';
                                            $status_icon = 'bi-truck';
                                            break;
                                        case 'delivered':
                                            $status_class = 'status-badge' . ' ' . 'bg-success text-white';
                                            $status_icon = 'bi-check-circle';
                                            break;
                                        case 'cancelled':
                                            $status_class = 'status-badge' . ' ' . 'bg-danger text-white';
                                            $status_icon = 'bi-x-circle';
                                            break;
                                    }
                                    ?>
                                    <span class="<?php echo $status_class; ?>">
                                        <i class="bi <?php echo $status_icon; ?> me-1"></i>
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td class="text-center">
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-sm btn-primary btn-modern" data-bs-toggle="modal"
                                            data-bs-target="#orderModal<?php echo $order['order_id']; ?>">
                                            <i class="bi bi-eye me-1"></i> View
                                        </button>

                                        <?php if ($order['status'] == 'processing'): ?>
                                            <button type="button" class="btn btn-sm btn-info btn-modern ms-1"
                                                onclick="confirmMarkShipped('<?php echo $order['order_id']; ?>')">
                                                <i class="bi bi-truck me-1"></i> Ship
                                            </button>
                                        <?php elseif ($order['status'] == 'shipped'): ?>
                                            <button type="button" class="btn btn-sm btn-success btn-modern ms-1"
                                                onclick="confirmMarkDelivered('<?php echo $order['order_id']; ?>')">
                                                <i class="bi bi-check-circle me-1"></i> Deliver
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Modern Order Detail Modals -->
    <?php foreach ($orders as $order): ?>
        <div class="modal fade modal-modern" id="orderModal<?php echo $order['order_id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header modal-header-gradient">
                        <h5 class="modal-title text-black fw-bold">
                            <i class="bi bi-bag-check me-2"></i>Order #<?php echo htmlspecialchars($order['order_id']); ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <?php
                        // Get order items for this specific order
                        $items_query = "
                        SELECT oi.*, p.p_name, p.product_image
                        FROM ORDER_ITEM oi
                        JOIN PRODUCT p ON oi.pid = p.pid
                        JOIN STORE s ON p.store_id = s.store_id
                        WHERE oi.order_id = ? AND s.seller_id = ?
                    ";
                        $items_stmt = $pdo->prepare($items_query);
                        $items_stmt->execute([$order['order_id'], $seller_id]);
                        $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <div class="modern-stat-card h-100">
                                    <h6 class="fw-bold mb-3">
                                        <i class="bi bi-person me-2 text-primary"></i>Customer Information
                                    </h6>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="customer-avatar me-3" style="background: var(--gradient-primary);">
                                            <?php echo strtoupper(substr($order['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="mb-0 fw-bold">
                                                <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                            </p>
                                            <p class="mb-0 text-muted small">
                                                <?php echo htmlspecialchars($order['email']); ?></p>
                                        </div>
                                    </div>
                                    <p class="mb-0 small">
                                        <i class="bi bi-calendar me-2 text-primary"></i>
                                        <strong>Order Date:</strong>
                                        <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="modern-stat-card h-100">
                                    <h6 class="fw-bold mb-3">
                                        <i class="bi bi-info-circle me-2 text-primary"></i>Order Status
                                    </h6>
                                    <?php
                                    $status = $order['status'];
                                    $status_class = 'bg-secondary';
                                    $status_icon = 'bi-circle';
                                    $status_text = 'Status unknown';

                                    switch ($status) {
                                        case 'processing':
                                            $status_class = 'bg-warning text-dark';
                                            $status_icon = 'bi-hourglass-split';
                                            $status_text = 'Order is being processed and prepared for shipping';
                                            break;
                                        case 'shipped':
                                            $status_class = 'bg-info text-white';
                                            $status_icon = 'bi-truck';
                                            $status_text = 'Order has been shipped and is on its way';
                                            break;
                                        case 'delivered':
                                            $status_class = 'bg-success text-white';
                                            $status_icon = 'bi-check-circle';
                                            $status_text = 'Order has been delivered successfully';
                                            break;
                                        case 'cancelled':
                                            $status_class = 'bg-danger text-white';
                                            $status_icon = 'bi-x-circle';
                                            $status_text = 'Order has been cancelled';
                                            break;
                                    }
                                    ?>
                                    <div class="mb-3">
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <i class="bi <?php echo $status_icon; ?> me-1"></i>
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </div>
                                    <p class="small text-muted mb-0"><?php echo $status_text; ?></p>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-box me-2 text-primary"></i>Ordered Items
                        </h6>
                        <div class="modern-stat-card">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="border-0 fw-bold">Product</th>
                                            <th class="border-0 fw-bold text-center">Quantity</th>
                                            <th class="border-0 fw-bold text-end">Unit Price</th>
                                            <th class="border-0 fw-bold text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $items_subtotal = 0;
                                        foreach ($items as $item):
                                            $item_total = $item['quantity'] * $item['unit_price'];
                                            $items_subtotal += $item_total;
                                            ?>
                                            <tr>
                                                <td class="border-0">
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo displayImage($item['product_image']); ?>"
                                                            class="me-3 rounded shadow-sm"
                                                            style="width: 50px; height: 50px; object-fit: cover;" alt="Product">
                                                        <div>
                                                            <p class="mb-0 fw-bold">
                                                                <?php echo htmlspecialchars($item['p_name']); ?></p>
                                                            <p class="mb-0 text-muted small">Product ID:
                                                                <?php echo $item['pid']; ?></p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="border-0 text-center fw-bold"><?php echo $item['quantity']; ?></td>
                                                <td class="border-0 text-end"><?php echo formatPrice($item['unit_price']); ?>
                                                </td>
                                                <td class="border-0 text-end fw-bold"><?php echo formatPrice($item_total); ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="border-top">
                                        <?php
                                        $discount_amount = $items_subtotal - $order['total_amount'];
                                        if ($discount_amount > 0): ?>
                                            <tr>
                                                <th colspan="3" class="text-end border-0">Subtotal:</th>
                                                <th class="text-end border-0"><?php echo formatPrice($items_subtotal); ?></th>
                                            </tr>
                                            <tr class="text-success">
                                                <th colspan="3" class="text-end border-0">Customer Discount (Points):</th>
                                                <th class="text-end border-0">-<?php echo formatPrice($discount_amount); ?></th>
                                            </tr>
                                        <?php endif; ?>
                                        <tr>
                                            <th colspan="3" class="text-end border-0">Final Total:</th>
                                            <th class="text-end border-0 fs-5 text-primary">
                                                <?php echo formatPrice($order['total_amount']); ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <?php if ($order['status'] == 'processing'): ?>
                            <button type="button" class="btn btn-info btn-modern"
                                onclick="confirmMarkShipped('<?php echo $order['order_id']; ?>')">
                                <i class="bi bi-truck me-2"></i> Mark as Shipped
                            </button>
                        <?php elseif ($order['status'] == 'shipped'): ?>
                            <button type="button" class="btn btn-success btn-modern"
                                onclick="confirmMarkDelivered('<?php echo $order['order_id']; ?>')">
                                <i class="bi bi-check-circle me-2"></i> Mark as Delivered
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline-secondary btn-modern" data-bs-dismiss="modal">
                            <i class="bi bi-x me-2"></i>Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php include 'footer.php'; ?>