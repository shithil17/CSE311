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
?>

<style>
    :root {
        --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --gradient-warning: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --gradient-info: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-danger: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        --shadow-soft: 0 8px 30px rgba(0,0,0,0.12);
        --shadow-hover: 0 15px 40px rgba(0,0,0,0.15);
        --border-radius: 20px;
        --glass-bg: rgba(255, 255, 255, 0.25);
        --glass-border: rgba(255, 255, 255, 0.18);
    }

    .products-header {
        background: var(--gradient-primary);
        border-radius: var(--border-radius);
        color: white;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
        position: relative;
        overflow: hidden;
    }

    .products-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        transform: translate(50%, -50%);
    }

    .products-header h2 {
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

    .stat-products::before { background: var(--gradient-primary); }
    .stat-low-stock::before { background: var(--gradient-warning); }
    .stat-out-stock::before { background: var(--gradient-danger); }
    .stat-revenue::before { background: var(--gradient-success); }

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

    .search-filter-card {
        background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
        backdrop-filter: blur(10px);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: 1px solid rgba(255,255,255,0.3);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .modern-product-card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: none;
        transition: all 0.3s ease;
        height: 100%;
        overflow: hidden;
    }

    .modern-product-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-hover);
    }

    .product-image-container {
        position: relative;
        overflow: hidden;
        border-radius: var(--border-radius) var(--border-radius) 0 0;
    }

    .product-image-container img {
        transition: transform 0.3s ease;
    }

    .modern-product-card:hover .product-image-container img {
        transform: scale(1.05);
    }

    .stock-badge {
        position: absolute;
        top: 1rem;
        right: 1rem;
        padding: 0.5rem 1rem;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.75rem;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.3);
    }

    .stock-high { background: rgba(34, 197, 94, 0.9); color: white; }
    .stock-low { background: rgba(251, 191, 36, 0.9); color: white; }
    .stock-out { background: rgba(239, 68, 68, 0.9); color: white; }

    .btn-modern {
        border-radius: 50px;
        padding: 8px 20px;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-soft);
        border: none;
    }

    .btn-modern:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .product-stats {
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        border-radius: 15px;
        padding: 1rem;
        margin-bottom: 1rem;
    }

    .tag-badge {
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        color: #667eea;
        border: 1px solid rgba(102, 126, 234, 0.2);
        border-radius: 50px;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .empty-state {
        background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
        backdrop-filter: blur(10px);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-soft);
        border: 1px solid rgba(255,255,255,0.3);
        padding: 3rem 2rem;
        text-align: center;
    }

    .empty-state-icon {
        font-size: 4rem;
        color: #dee2e6;
        margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
        .products-header {
            padding: 1.5rem;
        }
        
        .products-header h2 {
            font-size: 2rem;
        }

        .btn-group .btn {
            padding: 0.5rem;
            font-size: 0.875rem;
        }
    }
</style>

<?php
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

<div class="container-fluid px-4">
    <!-- Modern Header -->
    <div class="products-header">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2><i class="bi bi-box-seam me-3"></i>Product Management</h2>
                <p class="mb-0 opacity-90 fs-5">Manage your inventory, track sales, and optimize your product catalog</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="add_product.php" class="btn btn-light btn-modern me-2">
                    <i class="bi bi-plus-circle me-2"></i>Add Product
                </a>
                <a href="seller_dashboard.php" class="btn btn-outline-light btn-modern">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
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
                <h2 class="fw-bold mb-3" style="color: #667eea;"><?php echo $total_products; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-primary); width: 100%;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-low-stock">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Low Stock</h6>
                        <p class="text-muted small mb-0">Need restocking</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-warning);">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #fa709a;"><?php echo $low_stock_count; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-warning); width: <?php echo ($low_stock_count > 0 && $total_products > 0) ? min(100, ($low_stock_count / $total_products) * 100) : 0; ?>%;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-out-stock">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Out of Stock</h6>
                        <p class="text-muted small mb-0">Items unavailable</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-danger);">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #ff9a9e;"><?php echo $out_of_stock_count; ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-danger); width: <?php echo ($out_of_stock_count > 0 && $total_products > 0) ? min(100, ($out_of_stock_count / $total_products) * 100) : 0; ?>%;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="modern-stat-card stat-revenue">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Total Revenue</h6>
                        <p class="text-muted small mb-0">From all products</p>
                    </div>
                    <div class="stat-icon" style="background: var(--gradient-success);">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-3" style="color: #4facfe;"><?php echo formatPrice($total_revenue); ?></h2>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar" style="background: var(--gradient-success); width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Search and Filter -->
    <div class="search-filter-card">
        <div class="row g-3">
            <div class="col-lg-8">
                <form action="" method="GET" class="d-flex">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search text-primary"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0" 
                               placeholder="Search products by name, description or tags..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary btn-modern px-4">
                            <i class="bi bi-search me-1"></i>Search
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="seller_products.php" class="btn btn-outline-secondary btn-modern ms-2">
                                <i class="bi bi-x-circle me-1"></i>Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-lg-4">
                <form action="" method="GET">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-funnel text-primary"></i>
                        </span>
                        <select name="stock" class="form-select border-start-0">
                            <option value="">All Stock Levels</option>
                            <option value="available" <?php echo $filter_stock === 'available' ? 'selected' : ''; ?>>In Stock</option>
                            <option value="low" <?php echo $filter_stock === 'low' ? 'selected' : ''; ?>>Low Stock (≤5)</option>
                            <option value="out" <?php echo $filter_stock === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-modern px-3">Filter</button>
                        <?php if (!empty($filter_stock)): ?>
                            <a href="seller_products.php" class="btn btn-outline-secondary btn-modern ms-2">
                                <i class="bi bi-x-circle me-1"></i>Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <h3 class="fw-bold">
                <?php echo !empty($search) || !empty($filter_stock) ? 'No products match your search' : 'No products yet'; ?>
            </h3>
            <p class="text-muted mb-4">
                <?php if (!empty($search) || !empty($filter_stock)): ?>
                    Try adjusting your search criteria or filters to find what you're looking for.
                <?php else: ?>
                    Start building your product catalog! Add your first product to get started.
                <?php endif; ?>
            </p>
            <div class="d-flex gap-3 justify-content-center">
                <?php if (!empty($search) || !empty($filter_stock)): ?>
                    <a href="seller_products.php" class="btn btn-primary btn-modern">
                        <i class="bi bi-x-circle me-2"></i>Clear Filters
                    </a>
                <?php else: ?>
                    <a href="add_product.php" class="btn btn-primary btn-modern">
                        <i class="bi bi-plus-circle me-2"></i>Add Your First Product
                    </a>
                    <a href="seller_dashboard.php" class="btn btn-outline-primary btn-modern">
                        <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($products as $product): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="modern-product-card">
                        <div class="product-image-container">
                            <img src="<?php echo displayImage($product['product_image']); ?>" 
                                 class="w-100" style="height: 220px; object-fit: cover;" 
                                 alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                            <span class="stock-badge <?php echo $product['stock'] > 10 ? 'stock-high' : ($product['stock'] > 0 ? 'stock-low' : 'stock-out'); ?>">
                                <?php echo $product['stock'] > 0 ? 'Stock: ' . $product['stock'] : 'Out of Stock'; ?>
                            </span>
                        </div>

                        <div class="p-4">
                            <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($product['p_name']); ?></h5>
                            <p class="text-muted small mb-3">
                                <?php echo truncateText($product['description'], 80); ?>
                            </p>

                            <div class="d-flex align-items-center mb-3">
                                <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                                <small class="text-muted ms-2">(<?php echo $product['review_count']; ?> reviews)</small>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="fw-bold text-primary mb-0"><?php echo formatPrice($product['price']); ?></h4>
                            </div>

                            <div class="product-stats">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <div class="fw-bold text-primary"><?php echo $product['total_sold']; ?></div>
                                        <small class="text-muted">Sold</small>
                                    </div>
                                    <div class="col-6">
                                        <div class="fw-bold text-success"><?php echo formatPrice($product['total_sold'] * $product['price']); ?></div>
                                        <small class="text-muted">Revenue</small>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <div class="btn-group" role="group">
                                    <a href="edit_product.php?pid=<?php echo $product['pid']; ?>"
                                       class="btn btn-primary btn-modern">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </a>
                                    <a href="product_detail.php?pid=<?php echo $product['pid']; ?>"
                                       class="btn btn-outline-primary btn-modern">
                                        <i class="bi bi-eye me-1"></i>View
                                    </a>
                                    <button type="button"
                                            class="btn btn-outline-danger btn-modern"
                                            onclick="confirmDeleteProduct('<?php echo $product['pid']; ?>')">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>
                                </div>
                            </div>

                            <?php if ($product['tags']): ?>
                                <div class="mt-3">
                                    <?php foreach (explode(',', $product['tags']) as $tag): ?>
                                        <span class="tag-badge me-1 mb-1 d-inline-block"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>