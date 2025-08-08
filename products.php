<?php
require_once 'config.php';
$page_title = 'Products - ECommerce Store';
include 'header.php';

$conn = getDBConnection();

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'latest';

$where_clause = "WHERE p.stock > 0";
$params = [];
$types = "";

if ($search) {
    $where_clause .= " AND (p.p_name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= "sss";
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
          GROUP BY p.pid
          $order_by";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <form method="GET" class="d-flex">
            <input type="text" class="form-control me-2" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
    <div class="col-md-4">
        <form method="GET">
            <?php if ($search): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            <?php endif; ?>
            <select name="sort" class="form-select" onchange="this.form.submit()">
                <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
            </select>
        </form>
    </div>
</div>

<div class="row">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($product = $result->fetch_assoc()): ?>
            <div class="col-md-4 mb-4">
                <div class="card product-card h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['p_name']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                        <div class="mb-2">
                            <span class="rating">
                                <?php
                                $rating = round($product['avg_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $rating ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                }
                                ?>
                            </span>
                            <small class="text-muted">(<?php echo $product['review_count']; ?> reviews)</small>
                        </div>
                        <p class="text-muted">Store: <?php echo htmlspecialchars($product['store_name']); ?></p>
                        <p class="text-muted">Seller: <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></p>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h4 class="text-primary">$<?php echo number_format($product['price'], 2); ?></h4>
                            <span class="badge bg-info">Stock: <?php echo $product['stock']; ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if (isCustomer()): ?>
                                <a href="add_to_cart.php?pid=<?php echo $product['pid']; ?>" class="btn btn-primary btn-sm flex-fill">
                                    <i class="bi bi-cart-plus"></i> Add to Cart
                                </a>
                                <a href="add_to_wishlist.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-heart"></i>
                                </a>
                            <?php endif; ?>
                            <a href="product_detail.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-primary btn-sm">View</a>
                        </div>
                        <?php if ($product['tags']): ?>
                            <div class="mt-2">
                                <?php foreach (explode(',', $product['tags']) as $tag): ?>
                                    <span class="badge bg-secondary me-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info text-center">
                <h4>No products found</h4>
                <?php if ($search): ?>
                    <p>No products match your search for "<?php echo htmlspecialchars($search); ?>"</p>
                    <a href="products.php" class="btn btn-primary">View All Products</a>
                <?php else: ?>
                    <p>No products available at the moment.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$conn->close();
include 'footer.php';
?>
