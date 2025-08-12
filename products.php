<?php
require_once 'config.php';
require_once 'functions.php';
$page_title = 'Products - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'latest';

$where_clause = "WHERE p.stock > 0";
$params = [];

if ($search) {
    $where_clause .= " AND (p.p_name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param];
}

// Sort options
switch ($sort) {
    case 'price_low':
        $order_by = "ORDER BY p.price ASC";
        break;
    case 'price_high':
        $order_by = "ORDER BY p.price DESC";
        break;
    case 'rating':
        $order_by = "ORDER BY avg_rating DESC";
        break;
    case 'latest':
    default:
        $order_by = "ORDER BY p.pid DESC";
        break;
}

$query = "SELECT p.*, s.store_name, u.first_name, u.last_name, 
          COALESCE(AVG(r.rating), 0) as avg_rating,
          COUNT(r.rating) as review_count
          FROM PRODUCT p 
          JOIN STORE s ON p.store_id = s.store_id
          JOIN SELLER sel ON s.seller_id = sel.user_id
          JOIN USERS u ON sel.user_id = u.user_id
          LEFT JOIN REVIEW r ON p.pid = r.product_id
          $where_clause
          GROUP BY p.pid, p.p_name, p.description, p.stock, p.price, p.tags, p.store_id, p.product_image, s.store_name, u.first_name, u.last_name
          $order_by";

$stmt = $pdo->prepare($query);
if ($params) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    :root {
        --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --shadow-soft: 0 8px 30px rgba(0,0,0,0.12);
        --shadow-hover: 0 15px 40px rgba(0,0,0,0.15);
        --border-radius: 16px;
    }

    .search-section {
        background: var(--gradient-primary);
        border-radius: var(--border-radius);
        color: white;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
    }

    .search-input {
        border-radius: 50px;
        border: none;
        padding: 12px 20px;
        font-size: 1rem;
        box-shadow: var(--shadow-soft);
        transition: all 0.3s ease;
    }

    .search-input:focus {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
        border: none;
        outline: none;
    }

    .btn-search {
        border-radius: 50px;
        padding: 12px 30px;
        font-weight: 600;
        letter-spacing: 0.5px;
        box-shadow: var(--shadow-soft);
        transition: all 0.3s ease;
    }

    .btn-search:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .product-card {
        border-radius: var(--border-radius);
        transition: all 0.3s ease;
        border: none;
        overflow: hidden;
        background: white;
        height: 100%;
    }

    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-hover);
    }

    .product-img {
        height: 280px;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .product-card:hover .product-img {
        transform: scale(1.05);
    }

    .badge-modern {
        padding: 8px 16px;
        border-radius: 50px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    .price-tag {
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-weight: 800;
        font-size: 1.4rem;
    }

    .filters-section {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: var(--border-radius);
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: var(--shadow-soft);
    }

    .results-badge {
        background: var(--gradient-success);
        color: white;
        border-radius: 50px;
        padding: 8px 20px;
        font-weight: 600;
    }

    .store-badge {
        background: var(--gradient-secondary);
        color: white;
        border-radius: 50px;
        padding: 4px 12px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .floating-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: var(--gradient-secondary);
        color: white;
        border-radius: 50px;
        padding: 5px 12px;
        font-size: 0.8rem;
        font-weight: 600;
        box-shadow: var(--shadow-soft);
    }

    .btn-modern {
        border-radius: 50px;
        padding: 8px 20px;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-soft);
    }

    .btn-modern:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .no-products-section {
        background: var(--gradient-primary);
        border-radius: var(--border-radius);
        color: white;
        padding: 3rem 2rem;
        text-align: center;
        box-shadow: var(--shadow-soft);
    }

    @media (max-width: 768px) {
        .product-card {
            margin-bottom: 2rem;
        }
        
        .search-section {
            padding: 1.5rem;
        }
    }
</style>

<!-- Search and Filter Section -->
<div class="search-section p-4 mb-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 mb-3 mb-lg-0">
                <h4 class="fw-bold mb-3">
                    <i class="bi bi-search me-2"></i>Find Your Perfect Product
                </h4>
                <form method="GET" class="d-flex">
                    <div class="input-group flex-grow-1">
                        <input type="text" class="form-control search-input" 
                               name="search" placeholder="Search products, brands, or categories..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-light btn-search ms-2">
                            <i class="bi bi-search me-2"></i>Search
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-lg-4">
                <form method="GET" class="d-flex align-items-center">
                    <?php if ($search): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>
                    <label for="sortSelect" class="me-3 fw-semibold text-nowrap">
                        <i class="bi bi-sort-down me-1"></i>Sort by:
                    </label>
                    <select id="sortSelect" name="sort" class="form-select search-input" onchange="this.form.submit()">
                        <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                    </select>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($search): ?>
<div class="filters-section p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div class="d-flex align-items-center mb-2 mb-md-0">
            <i class="bi bi-funnel me-2 text-primary"></i>
            <span class="fw-semibold">Search results for:</span>
            <strong class="ms-2"><?php echo htmlspecialchars($search); ?></strong>
            <span class="results-badge ms-3"><?php echo count($products); ?> products found</span>
        </div>
        <a href="products.php" class="btn btn-outline-secondary btn-modern">
            <i class="bi bi-x-lg me-1"></i>Clear filters
        </a>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <?php if ($products && count($products) > 0): ?>
        <?php foreach ($products as $product): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card product-card h-100">
                    <div class="position-relative overflow-hidden">
                        <img src="<?php echo displayImage($product['product_image']); ?>" 
                             class="card-img-top product-img" 
                             alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                             
                        <?php if ($product['avg_rating'] >= 4.5): ?>
                            <div class="floating-badge">
                                <i class="bi bi-award me-1"></i>Top Rated
                            </div>
                        <?php endif; ?>
                        
                        <div class="position-absolute top-0 start-0 m-3">
                            <span class="store-badge">
                                <i class="bi bi-shop me-1"></i><?php echo htmlspecialchars($product['store_name']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <?php echo renderStars($product['avg_rating']); ?>
                                <span class="ms-2 small text-muted">(<?php echo $product['review_count']; ?>)</span>
                            </div>
                            <span class="badge badge-modern bg-info">
                                <i class="bi bi-box-seam me-1"></i><?php echo $product['stock']; ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($product['p_name']); ?></h5>
                        <p class="text-muted small mb-0">by <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></p>
                        
                        <p class="card-text my-3 flex-grow-1"><?php echo truncateText($product['description'], 80); ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="price-tag mb-0"><?php echo formatPrice($product['price']); ?></h4>
                        </div>
                        
                        <div class="d-flex gap-2 mt-auto">
                            <?php if (isCustomer()): ?>
                                <a href="add_to_cart.php?pid=<?php echo $product['pid']; ?>" class="btn btn-primary btn-modern flex-fill">
                                    <i class="bi bi-cart-plus me-1"></i>Add to Cart
                                </a>
                                <a href="add_to_wishlist.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-danger btn-modern">
                                    <i class="bi bi-heart"></i>
                                </a>
                            <?php endif; ?>
                            <a href="product_detail.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-primary btn-modern flex-fill">
                                <i class="bi bi-eye me-1"></i>Details
                            </a>
                        </div>
                        
                        <?php if ($product['tags']): ?>
                            <div class="mt-3">
                                <?php foreach (array_slice(explode(',', $product['tags']), 0, 3) as $tag): ?>
                                    <span class="badge bg-light text-dark me-1 mb-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="no-products-section">
                <div class="mb-4">
                    <i class="bi bi-emoji-frown display-1 mb-3"></i>
                    <h3 class="fw-bold mb-3">No Products Found</h3>
                    <?php if ($search): ?>
                        <p class="mb-4 fs-5">We couldn't find any products matching "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="products.php" class="btn btn-light btn-modern px-4 py-2">
                                <i class="bi bi-grid me-2"></i>View All Products
                            </a>
                            <button onclick="history.back()" class="btn btn-outline-light btn-modern px-4 py-2">
                                <i class="bi bi-arrow-left me-2"></i>Go Back
                            </button>
                        </div>
                    <?php else: ?>
                        <p class="mb-4 fs-5">No products are currently available. Check back soon!</p>
                        <a href="index.php" class="btn btn-light btn-modern px-4 py-2">
                            <i class="bi bi-house me-2"></i>Return Home
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
