<?php
require_once 'config.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Seller Dashboard - ECommerce Store';
include 'header.php';

$conn = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Get seller's stores first
$stores_query = "SELECT store_id, store_name FROM STORE WHERE seller_id = ?";
$stores_stmt = $conn->prepare($stores_query);
$stores_stmt->bind_param("s", $seller_id);
$stores_stmt->execute();
$stores_result = $stores_stmt->get_result();

if ($stores_result->num_rows == 0) {
    echo '<div class="alert alert-warning">
        <h5>No Store Found</h5>
        <p>You need to create a store first before managing products.</p>
        <a href="create_store.php" class="btn btn-primary">Create Store</a>
    </div>';
    include 'footer.php';
    exit;
}

// Get seller statistics (across all stores)
$stats_query = "SELECT 
    COUNT(p.pid) as total_products,
    SUM(p.stock) as total_stock,
    COUNT(CASE WHEN p.stock = 0 THEN 1 END) as out_of_stock,
    COALESCE(SUM(oi.quantity * oi.unit_price), 0) as total_sales
    FROM PRODUCT p
    JOIN STORE s ON p.store_id = s.store_id
    LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
    WHERE s.seller_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("s", $seller_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent orders
$orders_query = "SELECT o.order_id, o.status, o.created_at, 
                 u.first_name, u.last_name, oi.quantity, p.p_name, oi.unit_price
                 FROM `ORDER` o
                 JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
                 JOIN PRODUCT p ON oi.pid = p.pid
                 JOIN STORE s ON p.store_id = s.store_id
                 JOIN USERS u ON o.cust_id = u.user_id
                 WHERE s.seller_id = ?
                 ORDER BY o.created_at DESC
                 LIMIT 10";
$orders_stmt = $conn->prepare($orders_query);
$orders_stmt->bind_param("s", $seller_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

// Get seller's products (across all stores)
$products_query = "SELECT p.*, s.store_name, COALESCE(AVG(r.rating), 0) as avg_rating,
                   COUNT(r.rating) as review_count
                   FROM PRODUCT p
                   JOIN STORE s ON p.store_id = s.store_id
                   LEFT JOIN REVIEW r ON p.pid = r.product_id
                   WHERE s.seller_id = ?
                   GROUP BY p.pid
                   ORDER BY p.pid DESC";
$products_stmt = $conn->prepare($products_query);
$products_stmt->bind_param("s", $seller_id);
$products_stmt->execute();
$products_result = $products_stmt->get_result();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Seller Dashboard</h2>
        <p class="text-muted">Welcome back, <?php echo $_SESSION['first_name']; ?>!</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Total Products</h5>
                        <h2><?php echo $stats['total_products']; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-box-seam fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Total Stock</h5>
                        <h2><?php echo $stats['total_stock']; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-boxes fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Out of Stock</h5>
                        <h2><?php echo $stats['out_of_stock']; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-exclamation-triangle fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Total Sales</h5>
                        <h2>$<?php echo number_format($stats['total_sales'], 2); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-currency-dollar fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Products Management -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>My Products</h5>
                <a href="add_product.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus"></i> Add Product
                </a>
            </div>
            <div class="card-body">
                <?php if ($products_result && $products_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Store</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($product = $products_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($product['p_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)) . '...'; ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($product['store_name']); ?></span>
                                        </td>
                                        <td>$<?php echo number_format($product['price'], 2); ?></td>
                                        <td>
                                            <span class="badge <?php echo $product['stock'] > 10 ? 'bg-success' : ($product['stock'] > 0 ? 'bg-warning' : 'bg-danger'); ?>">
                                                <?php echo $product['stock']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="rating">
                                                <?php
                                                $rating = round($product['avg_rating']);
                                                for ($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $rating ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                                }
                                                ?>
                                            </span>
                                            <br>
                                            <small>(<?php echo $product['review_count']; ?> reviews)</small>
                                        </td>
                                        <td>
                                            <a href="edit_product.php?pid=<?php echo $product['pid']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <a href="delete_product.php?pid=<?php echo $product['pid']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-box-seam display-1 text-muted"></i>
                        <h5 class="mt-3">No Products Yet</h5>
                        <p class="text-muted">Start by adding your first product!</p>
                        <a href="add_product.php" class="btn btn-primary">Add Product</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Orders -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Recent Orders</h5>
            </div>
            <div class="card-body">
                <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <div class="border-bottom pb-2 mb-2">
                            <div class="d-flex justify-content-between">
                                <strong>Order #<?php echo $order['order_id']; ?></strong>
                                <span class="badge bg-<?php 
                                    echo $order['status'] === 'delivered' ? 'success' : 
                                        ($order['status'] === 'cancelled' ? 'danger' : 'primary');
                                ?>"><?php echo ucfirst($order['status']); ?></span>
                            </div>
                            <small class="text-muted">
                                <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?><br>
                                <?php echo htmlspecialchars($order['p_name']); ?> (Qty: <?php echo $order['quantity']; ?>)<br>
                                $<?php echo number_format($order['unit_price'] * $order['quantity'], 2); ?><br>
                                <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                            </small>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted text-center">No orders yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
include 'footer.php';
?>
