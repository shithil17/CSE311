<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$page_title = 'Manage Orders - ECommerce Store';
include 'header.php';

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

// Get orders for seller's products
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

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-box-seam"></i> Manage Orders</h2>
    <a href="create_store.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Store
    </a>
</div>

<!-- Status Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card text-white bg-warning">
            <div class="card-body text-center">
                <h5><?php echo $status_counts['processing'] ?? 0; ?></h5>
                <p class="mb-0">Processing</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-info">
            <div class="card-body text-center">
                <h5><?php echo $status_counts['shipped'] ?? 0; ?></h5>
                <p class="mb-0">Shipped</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success">
            <div class="card-body text-center">
                <h5><?php echo $status_counts['delivered'] ?? 0; ?></h5>
                <p class="mb-0">Delivered</p>
            </div>
        </div>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="alert alert-info text-center">
        <h4>No Orders Yet</h4>
        <p>You haven't received any orders for your products yet.</p>
        <a href="create_store.php" class="btn btn-primary">Manage Products</a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h5>Order List</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Order Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong>#<?php echo htmlspecialchars($order['order_id']); ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $order['item_count']; ?> items</span>
                                </td>
                                <td><?php echo formatPrice($order['total_amount']); ?></td>
                                <td>
                                    <?php
                                    $status_class = match ($order['status']) {
                                        'processing' => 'bg-warning',
                                        'shipped' => 'bg-info',
                                        'delivered' => 'bg-success',
                                        'cancelled' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#orderModal<?php echo $order['order_id']; ?>">
                                            <i class="bi bi-eye"></i> View
                                        </button>

                                        <?php if ($order['status'] == 'processing'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                <input type="hidden" name="status" value="shipped">
                                                <button type="submit" name="update_status" class="btn btn-sm btn-info"
                                                    onclick="return confirm('Mark this order as shipped?')">
                                                    <i class="bi bi-truck"></i> Ship
                                                </button>
                                            </form>
                                        <?php elseif ($order['status'] == 'shipped'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                <input type="hidden" name="status" value="delivered">
                                                <button type="submit" name="update_status" class="btn btn-sm btn-success"
                                                    onclick="return confirm('Mark this order as delivered?')">
                                                    <i class="bi bi-check-circle"></i> Deliver
                                                </button>
                                            </form>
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
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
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

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <p class="mb-1"><strong>Name:</strong>
                                <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                            <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                            <p class="mb-0"><strong>Order Date:</strong>
                                <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Order Status</h6>
                            <?php
                            $status_class = match ($order['status']) {
                                'processing' => 'bg-warning',
                                'shipped' => 'bg-info',
                                'delivered' => 'bg-success',
                                'cancelled' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $status_class; ?> fs-6">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>

                    <h6>Ordered Items</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Subtotal</th>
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
                                                <img src="<?php echo displayImage($item['product_image']); ?>" class="me-2"
                                                    style="width: 40px; height: 40px; object-fit: cover;" alt="Product">
                                                <?php echo htmlspecialchars($item['p_name']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo formatPrice($item['unit_price']); ?></td>
                                        <td><?php echo formatPrice($item_total); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <?php
                                $discount_amount = $items_subtotal - $order['total_amount'];
                                if ($discount_amount > 0): ?>
                                    <tr>
                                        <th colspan="3">Subtotal</th>
                                        <th><?php echo formatPrice($items_subtotal); ?></th>
                                    </tr>
                                    <tr class="text-success">
                                        <th colspan="3">Customer Discount (Points)</th>
                                        <th>-<?php echo formatPrice($discount_amount); ?></th>
                                    </tr>
                                <?php endif; ?>
                                <tr class="table-active">
                                    <th colspan="3">Final Total</th>
                                    <th><?php echo formatPrice($order['total_amount']); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <?php if ($order['status'] == 'processing'): ?>
                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                            <input type="hidden" name="status" value="shipped">
                            <button type="submit" name="update_status" class="btn btn-info"
                                onclick="return confirm('Mark this order as shipped?')">
                                <i class="bi bi-truck"></i> Mark as Shipped
                            </button>
                        </form>
                    <?php elseif ($order['status'] == 'shipped'): ?>
                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                            <input type="hidden" name="status" value="delivered">
                            <button type="submit" name="update_status" class="btn btn-success"
                                onclick="return confirm('Mark this order as delivered?')">
                                <i class="bi bi-check-circle"></i> Mark as Delivered
                            </button>
                        </form>
                    <?php endif; ?>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include 'footer.php'; ?>