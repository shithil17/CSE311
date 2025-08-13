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

<!-- Store Header -->
<div class="store-header p-4 mb-4 bg-white shadow-sm rounded">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold mb-2"><i class="bi bi-box-seam"></i> Order Management</h2>
            <p class="text-muted mb-0">Process, ship, and track all your customer orders in one place</p>
        </div>
        <div>
            <a href="create_store.php" class="btn btn-outline-primary btn-lg shadow-sm">
                <i class="bi bi-shop me-2"></i> Back to Store
            </a>
        </div>
    </div>
</div>

<!-- Status Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Processing Orders</h6>
                    <div class="icon-circle bg-warning text-white">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $status_counts['processing'] ?? 0; ?></h3>
                <p class="text-muted mb-0 small">Orders awaiting shipment</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Shipped Orders</h6>
                    <div class="icon-circle bg-info text-white">
                        <i class="bi bi-truck"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $status_counts['shipped'] ?? 0; ?></h3>
                <p class="text-muted mb-0 small">Orders in transit</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Delivered Orders</h6>
                    <div class="icon-circle bg-success text-white">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $status_counts['delivered'] ?? 0; ?></h3>
                <p class="text-muted mb-0 small">Completed orders</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="empty-state p-5 text-center">
        <div class="empty-state-icon mb-4">
            <i class="bi bi-inbox"></i>
        </div>
        <h3>No Orders Yet</h3>
        <p class="text-muted mb-4">You haven't received any orders for your products yet.</p>
        <a href="create_store.php" class="btn btn-primary btn-lg"><i class="bi bi-box-seam me-2"></i>Manage Products</a>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white p-4 border-0">
            <h5 class="fw-bold mb-0">Order List</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="py-3">Order ID</th>
                            <th class="py-3">Customer</th>
                            <th class="py-3">Items</th>
                            <th class="py-3">Total</th>
                            <th class="py-3">Status</th>
                            <th class="py-3">Order Date</th>
                            <th class="py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong class="text-primary">#<?php echo htmlspecialchars($order['order_id']); ?></strong></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle bg-primary text-white me-2">
                                            <?php echo strtoupper(substr($order['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark"><?php echo $order['item_count']; ?> items</span>
                                </td>
                                <td><span class="fw-bold"><?php echo formatPrice($order['total_amount']); ?></span></td>
                                <td>
                                    <?php
                                    $status_class = match ($order['status']) {
                                        'processing' => 'bg-warning',
                                        'shipped' => 'bg-info',
                                        'delivered' => 'bg-success',
                                        'cancelled' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    $status_icon = match ($order['status']) {
                                        'processing' => '<i class="bi bi-hourglass-split me-1"></i>',
                                        'shipped' => '<i class="bi bi-truck me-1"></i>',
                                        'delivered' => '<i class="bi bi-check-circle me-1"></i>',
                                        'cancelled' => '<i class="bi bi-x-circle me-1"></i>',
                                        default => ''
                                    };
                                    ?>
                                    <span class="badge <?php echo $status_class; ?> px-3 py-2">
                                        <?php echo $status_icon . ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                            data-bs-target="#orderModal<?php echo $order['order_id']; ?>">
                                            <i class="bi bi-eye me-1"></i> View
                                        </button>

                                        <?php if ($order['status'] == 'processing'): ?>
                                            <button type="button" class="btn btn-sm btn-info ms-1"
                                                onclick="confirmMarkShipped('<?php echo $order['order_id']; ?>')">
                                                <i class="bi bi-truck me-1"></i> Ship
                                            </button>
                                        <?php elseif ($order['status'] == 'shipped'): ?>
                                            <button type="button" class="btn btn-sm btn-success"
                                                onclick="confirmMarkDelivered('<?php echo $order['order_id']; ?>')">
                                                <i class="bi bi-check-circle"></i> Deliver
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
    </div>
<?php endif; ?>

<!-- Order Detail Modals -->
<?php foreach ($orders as $order): ?>
    <div class="modal fade" id="orderModal<?php echo $order['order_id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-bag-check me-2"></i>Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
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
                            <div class="card border-0 bg-light h-100">
                                <div class="card-body p-3">
                                    <h6 class="card-title fw-bold mb-3"><i class="bi bi-person me-2"></i>Customer Information</h6>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="avatar-circle bg-primary text-white me-3">
                                            <?php echo strtoupper(substr($order['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="mb-0 fw-bold"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                                            <p class="mb-0 text-muted small"><?php echo htmlspecialchars($order['email']); ?></p>
                                        </div>
                                    </div>
                                    <p class="mb-0 small"><i class="bi bi-calendar me-2"></i><strong>Order Date:</strong>
                                        <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 bg-light h-100">
                                <div class="card-body p-3">
                                    <h6 class="card-title fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Order Status</h6>
                                    <?php
                                    $status_class = match ($order['status']) {
                                        'processing' => 'bg-warning',
                                        'shipped' => 'bg-info',
                                        'delivered' => 'bg-success',
                                        'cancelled' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    $status_icon = match ($order['status']) {
                                        'processing' => '<i class="bi bi-hourglass-split me-1"></i>',
                                        'shipped' => '<i class="bi bi-truck me-1"></i>',
                                        'delivered' => '<i class="bi bi-check-circle me-1"></i>',
                                        'cancelled' => '<i class="bi bi-x-circle me-1"></i>',
                                        default => ''
                                    };
                                    $status_text = match ($order['status']) {
                                        'processing' => 'Order is being processed and prepared for shipping',
                                        'shipped' => 'Order has been shipped and is on its way',
                                        'delivered' => 'Order has been delivered successfully',
                                        'cancelled' => 'Order has been cancelled',
                                        default => 'Status unknown'
                                    };
                                    ?>
                                    <div class="mb-3">
                                        <span class="badge <?php echo $status_class; ?> px-3 py-2 fs-6">
                                            <?php echo $status_icon . ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                    <p class="small text-muted mb-0"><?php echo $status_text; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3"><i class="bi bi-box me-2"></i>Ordered Items</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-hover">
                            <thead class="bg-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end">Subtotal</th>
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
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo displayImage($item['product_image']); ?>" class="me-3 rounded"
                                                    style="width: 50px; height: 50px; object-fit: cover;" alt="Product">
                                                <div>
                                                    <p class="mb-0 fw-bold"><?php echo htmlspecialchars($item['p_name']); ?></p>
                                                    <p class="mb-0 text-muted small">Product ID: <?php echo $item['pid']; ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-bold"><?php echo $item['quantity']; ?></td>
                                        <td class="text-end"><?php echo formatPrice($item['unit_price']); ?></td>
                                        <td class="text-end fw-bold"><?php echo formatPrice($item_total); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="border-top">
                                <?php
                                $discount_amount = $items_subtotal - $order['total_amount'];
                                if ($discount_amount > 0): ?>
                                    <tr>
                                        <th colspan="3" class="text-end">Subtotal:</th>
                                        <th class="text-end"><?php echo formatPrice($items_subtotal); ?></th>
                                    </tr>
                                    <tr class="text-success">
                                        <th colspan="3" class="text-end">Customer Discount (Points):</th>
                                        <th class="text-end">-<?php echo formatPrice($discount_amount); ?></th>
                                    </tr>
                                <?php endif; ?>
                                <tr>
                                    <th colspan="3" class="text-end">Final Total:</th>
                                    <th class="text-end fs-5 text-primary"><?php echo formatPrice($order['total_amount']); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <?php if ($order['status'] == 'processing'): ?>
                        <button type="button" class="btn btn-info"
                            onclick="confirmMarkShipped('<?php echo $order['order_id']; ?>')">
                            <i class="bi bi-truck me-2"></i> Mark as Shipped
                        </button>
                    <?php elseif ($order['status'] == 'shipped'): ?>
                        <button type="button" class="btn btn-success"
                            onclick="confirmMarkDelivered('<?php echo $order['order_id']; ?>')">
                            <i class="bi bi-check-circle me-2"></i> Mark as Delivered
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x me-2"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include 'footer.php'; ?>