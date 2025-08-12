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
    $_SESSION['error'] = "You need to create a store first.";
    redirect('create_store.php');
}

// Handle product deletion
if (isset($_GET['delete']) && $_GET['delete']) {
    $product_id = sanitize($_GET['delete']);

    // Verify the product belongs to this seller
    $verify_stmt = $pdo->prepare("SELECT p.pid FROM PRODUCT p JOIN STORE s ON p.store_id = s.store_id WHERE p.pid = ? AND s.seller_id = ?");
    $verify_stmt->execute([$product_id, $seller_id]);
    
    if ($verify_stmt->fetch()) {
        $delete_stmt = $pdo->prepare("DELETE FROM PRODUCT WHERE pid = ?");
        $delete_stmt->execute([$product_id]);
        $_SESSION['success'] = "Product deleted successfully!";
    } else {
        $_SESSION['error'] = "Product not found or you don't have permission to delete it.";
    }
    
    redirect('seller_products.php');
}

$page_title = 'My Products - ECommerce Store';
include 'header.php';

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

<div class="store-header p-4 mb-4 bg-white shadow-sm rounded">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold mb-2"><i class="bi bi-box-seam"></i> My Products</h2>
            <p class="text-muted mb-0">Manage your product inventory, track sales, and update product details</p>
        </div>
        <div class="d-flex">
            <a href="add_product.php" class="btn btn-primary btn-lg me-2 shadow-sm">
                <i class="bi bi-plus-circle me-2"></i> Add New Product
            </a>
            <a href="create_store.php" class="btn btn-outline-secondary btn-lg shadow-sm">
                <i class="bi bi-shop me-2"></i> Manage Store
            </a>
        </div>
    </div>
</div>

<!-- Product Statistics -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Total Products</h6>
                    <div class="icon-circle bg-primary text-white">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $total_products; ?></h3>
                <p class="text-muted mb-0 small">Items in your inventory</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Low Stock</h6>
                    <div class="icon-circle bg-warning text-white">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $low_stock_count; ?></h3>
                <p class="text-muted mb-0 small">Items need restocking</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo ($low_stock_count > 0 && $total_products > 0) ? min(100, ($low_stock_count / $total_products) * 100) : 0; ?>%" aria-valuenow="<?php echo ($low_stock_count > 0 && $total_products > 0) ? min(100, ($low_stock_count / $total_products) * 100) : 0; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Out of Stock</h6>
                    <div class="icon-circle bg-danger text-white">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo $out_of_stock_count; ?></h3>
                <p class="text-muted mb-0 small">Items unavailable</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo ($out_of_stock_count > 0 && $total_products > 0) ? min(100, ($out_of_stock_count / $total_products) * 100) : 0; ?>%" aria-valuenow="<?php echo ($out_of_stock_count > 0 && $total_products > 0) ? min(100, ($out_of_stock_count / $total_products) * 100) : 0; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card h-100 border-0 shadow-sm stats-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-bold">Total Revenue</h6>
                    <div class="icon-circle bg-success text-white">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bold"><?php echo formatPrice($total_revenue); ?></h3>
                <p class="text-muted mb-0 small">From all products</p>
                <div class="progress mt-3" style="height: 5px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search and Filter -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row">
            <div class="col-md-8 mb-3 mb-md-0">
                <form action="" method="GET" class="d-flex">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search products by name, description or tags..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary px-4">Search</button>
                        <?php if (!empty($search)): ?>
                            <a href="seller_products.php" class="btn btn-outline-secondary ms-2">
                                <i class="bi bi-x-circle me-1"></i>Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-md-4">
                <form action="" method="GET" class="d-flex">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-funnel"></i>
                        </span>
                        <select name="stock" class="form-select border-start-0 ps-0">
                            <option value="">All Stock Levels</option>
                            <option value="available" <?php echo $filter_stock === 'available' ? 'selected' : ''; ?>>In Stock</option>
                            <option value="low" <?php echo $filter_stock === 'low' ? 'selected' : ''; ?>>Low Stock (≤5)</option>
                            <option value="out" <?php echo $filter_stock === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                        <button type="submit" class="btn btn-secondary px-3">Filter</button>
                        <?php if (!empty($filter_stock)): ?>
                            <a href="seller_products.php" class="btn btn-outline-secondary ms-2">
                                <i class="bi bi-x-circle me-1"></i>Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if (empty($products)): ?>
    <div class="alert alert-info text-center p-5">
        <i class="bi bi-box-seam display-1 text-muted mb-3"></i>
        <h4 class="mt-3 fw-bold">
            <?php echo !empty($search) || !empty($filter_stock) ? 'No products match your search' : 'No products yet'; ?>
        </h4>
        <p class="mb-4">
            <?php if (!empty($search) || !empty($filter_stock)): ?>
                <a href="seller_products.php" class="btn btn-secondary btn-lg"><i class="bi bi-x-circle me-2"></i>Clear Filters</a>
            <?php else: ?>
                Start by adding your first product!
                <br><a href="add_product.php" class="btn btn-primary btn-lg mt-3"><i class="bi bi-plus-circle me-2"></i>Add Product</a>
            <?php endif; ?>
        </p>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($products as $product): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-sm hover-effect">
                    <div class="position-relative">
                        <img src="<?php echo displayImage($product['product_image']); ?>" class="card-img-top"
                            style="height: 220px; object-fit: cover;" alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                        <span class="position-absolute top-0 end-0 m-2 badge <?php echo $product['stock'] > 10 ? 'bg-success' : ($product['stock'] > 0 ? 'bg-warning' : 'bg-danger'); ?>">
                            <?php echo $product['stock'] > 0 ? 'Stock: ' . $product['stock'] : 'Out of Stock'; ?>
                        </span>
                    </div>

                    <div class="card-body d-flex flex-column p-4">
                        <h5 class="card-title fw-bold"><?php echo htmlspecialchars($product['p_name']); ?></h5>
                        <p class="card-text text-muted small flex-grow-1">
                            <?php echo truncateText($product['description'], 80); ?>
                        </p>

                        <div class="mb-3">
                            <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                            <small class="text-muted ms-1">(<?php echo $product['review_count']; ?> reviews)</small>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong class="text-primary fs-4"><?php echo formatPrice($product['price']); ?></strong>
                        </div>

                        <div class="mb-3 p-2 bg-light rounded">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">
                                    <i class="bi bi-graph-up"></i> Sold: <strong><?php echo $product['total_sold']; ?></strong>
                                </span>
                                <span class="text-muted">
                                    <i class="bi bi-currency-dollar"></i> Revenue: <strong><?php echo formatPrice($product['total_sold'] * $product['price']); ?></strong>
                                </span>
                            </div>
                        </div>

                        <div class="d-grid gap-2 mt-auto">
                            <div class="btn-group">
                                <a href="edit_product.php?pid=<?php echo $product['pid']; ?>"
                                    class="btn btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="product_detail.php?pid=<?php echo $product['pid']; ?>"
                                    class="btn btn-outline-secondary">
                                    <i class="bi bi-eye"></i> View
                                </a>
                                <a href="seller_products.php?delete=<?php echo $product['pid']; ?>"
                                    class="btn btn-outline-danger"
                                    onclick="return confirm('Are you sure you want to delete this product? This action cannot be undone.')">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </div>
                        </div>

                        <?php if ($product['tags']): ?>
                            <div class="mt-3">
                                <?php foreach (explode(',', $product['tags']) as $tag): ?>
                                    <span class="badge bg-light text-dark me-1 p-2"><?php echo htmlspecialchars(trim($tag)); ?></span>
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