<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$page_title = 'My Products - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Get seller's store
$store = getStoreByUser($seller_id);
if (!$store) {
    $_SESSION['error'] = "You need to create a store first.";
    redirect('create_store.php');
}

// Handle product deletion
if (isset($_GET['delete']) && $_GET['delete']) {
    $product_id = sanitize($_GET['delete']);

    // Verify product belongs to seller
    $verify_stmt = $pdo->prepare("
        SELECT p.pid FROM PRODUCT p 
        JOIN STORE s ON p.store_id = s.store_id 
        WHERE p.pid = ? AND s.seller_id = ?
    ");
    $verify_stmt->execute([$product_id, $seller_id]);

    if ($verify_stmt->fetch()) {
        try {
            // Check if product has orders
            $orders_check = $pdo->prepare("
                SELECT COUNT(*) FROM ORDER_ITEM oi 
                JOIN `ORDER` o ON oi.order_id = o.order_id 
                WHERE oi.pid = ? AND o.status != 'incart'
            ");
            $orders_check->execute([$product_id]);
            $has_orders = $orders_check->fetchColumn() > 0;

            if ($has_orders) {
                $_SESSION['error'] = "Cannot delete product with existing orders.";
            } else {
                $delete_stmt = $pdo->prepare("DELETE FROM PRODUCT WHERE pid = ?");
                if ($delete_stmt->execute([$product_id])) {
                    $_SESSION['success'] = "Product deleted successfully!";
                } else {
                    $_SESSION['error'] = "Failed to delete product.";
                }
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Product not found or unauthorized.";
    }

    redirect('seller_products.php');
}

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$filter_stock = isset($_GET['stock']) ? sanitize($_GET['stock']) : '';

$where_conditions = ["s.seller_id = ?"];
$params = [$seller_id];

if (!empty($search)) {
    $where_conditions[] = "(p.p_name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($filter_stock === 'low') {
    $where_conditions[] = "p.stock <= 5";
} elseif ($filter_stock === 'out') {
    $where_conditions[] = "p.stock = 0";
} elseif ($filter_stock === 'available') {
    $where_conditions[] = "p.stock > 0";
}

// Get products with reviews and order counts
$products_query = "
    SELECT 
        p.*,
        AVG(r.rating) as avg_rating,
        COUNT(DISTINCT r.customer_id) as review_count,
        COALESCE(SUM(oi.quantity), 0) as total_sold
    FROM PRODUCT p
    JOIN STORE s ON p.store_id = s.store_id
    LEFT JOIN REVIEW r ON p.pid = r.product_id
    LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
    LEFT JOIN `ORDER` o ON oi.order_id = o.order_id AND o.status IN ('shipped', 'delivered')
    WHERE " . implode(' AND ', $where_conditions) . "
    GROUP BY p.pid
    ORDER BY p.pid DESC
";

$products_stmt = $pdo->prepare($products_query);
$products_stmt->execute($params);
$products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_products = count($products);
$low_stock_count = 0;
$out_of_stock_count = 0;
$total_revenue = 0;

foreach ($products as $product) {
    if ($product['stock'] <= 5 && $product['stock'] > 0)
        $low_stock_count++;
    if ($product['stock'] == 0)
        $out_of_stock_count++;
    $total_revenue += $product['total_sold'] * $product['price'];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-box-seam"></i> My Products</h2>
    <div>
        <a href="add_product.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Product
        </a>
        <a href="create_store.php" class="btn btn-outline-secondary">
            <i class="bi bi-shop"></i> Store
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body text-center">
                <h5><?php echo $total_products; ?></h5>
                <p class="mb-0">Total Products</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body text-center">
                <h5><?php echo $low_stock_count; ?></h5>
                <p class="mb-0">Low Stock</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-danger">
            <div class="card-body text-center">
                <h5><?php echo $out_of_stock_count; ?></h5>
                <p class="mb-0">Out of Stock</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body text-center">
                <h5><?php echo formatPrice($total_revenue); ?></h5>
                <p class="mb-0">Total Revenue</p>
            </div>
        </div>
    </div>
</div>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <input type="text" class="form-control" name="search" placeholder="Search products..."
                    value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="stock">
                    <option value="">All Stock Levels</option>
                    <option value="available" <?php echo $filter_stock === 'available' ? 'selected' : ''; ?>>In Stock
                    </option>
                    <option value="low" <?php echo $filter_stock === 'low' ? 'selected' : ''; ?>>Low Stock (≤5)</option>
                    <option value="out" <?php echo $filter_stock === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (empty($products)): ?>
    <div class="alert alert-info text-center">
        <i class="bi bi-box-seam display-1 text-muted"></i>
        <h4 class="mt-3">
            <?php echo !empty($search) || !empty($filter_stock) ? 'No products match your search' : 'No products yet'; ?>
        </h4>
        <p>
            <?php if (!empty($search) || !empty($filter_stock)): ?>
                <a href="seller_products.php" class="btn btn-secondary">Clear Filters</a>
            <?php else: ?>
                Start by adding your first product!
                <br><a href="add_product.php" class="btn btn-primary mt-2">Add Product</a>
            <?php endif; ?>
        </p>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($products as $product): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <img src="<?php echo displayImage($product['product_image']); ?>" class="card-img-top"
                        style="height: 200px; object-fit: cover;" alt="<?php echo htmlspecialchars($product['p_name']); ?>">

                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                        <p class="card-text text-muted small flex-grow-1">
                            <?php echo truncateText($product['description'], 80); ?>
                        </p>

                        <div class="mb-2">
                            <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                            <small class="text-muted">(<?php echo $product['review_count']; ?> reviews)</small>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="text-primary fs-5"><?php echo formatPrice($product['price']); ?></strong>
                            <span
                                class="badge <?php echo $product['stock'] > 10 ? 'bg-success' : ($product['stock'] > 0 ? 'bg-warning' : 'bg-danger'); ?>">
                                Stock: <?php echo $product['stock']; ?>
                            </span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted">
                                <i class="bi bi-graph-up"></i> Sold: <?php echo $product['total_sold']; ?> units
                                <br>
                                <i class="bi bi-currency-dollar"></i> Revenue:
                                <?php echo formatPrice($product['total_sold'] * $product['price']); ?>
                            </small>
                        </div>

                        <div class="d-grid gap-2 mt-auto">
                            <div class="btn-group">
                                <a href="edit_product.php?pid=<?php echo $product['pid']; ?>"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="product_detail.php?pid=<?php echo $product['pid']; ?>"
                                    class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-eye"></i> View
                                </a>
                                <a href="seller_products.php?delete=<?php echo $product['pid']; ?>"
                                    class="btn btn-outline-danger btn-sm"
                                    onclick="return confirm('Are you sure you want to delete this product? This action cannot be undone.')">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </div>
                        </div>

                        <?php if ($product['tags']): ?>
                            <div class="mt-2">
                                <?php foreach (explode(',', $product['tags']) as $tag): ?>
                                    <span class="badge bg-light text-dark me-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>