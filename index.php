<?php
require_once 'config.php';
$page_title = 'Home - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();

// Get featured products (latest 6 products)
$featured_query = "SELECT p.*, s.store_name, u.first_name, u.last_name,
                   COALESCE(AVG(r.rating), 0) as avg_rating,
                   COUNT(r.rating) as review_count
                   FROM PRODUCT p 
                   JOIN STORE s ON p.store_id = s.store_id
                   JOIN SELLER sel ON s.seller_id = sel.user_id
                   JOIN USERS u ON sel.user_id = u.user_id
                   LEFT JOIN REVIEW r ON p.pid = r.product_id
                   WHERE p.stock > 0
                   GROUP BY p.pid, p.p_name, p.description, p.stock, p.price, p.tags, p.store_id, p.product_image, s.store_name, u.first_name, u.last_name
                   ORDER BY p.pid DESC 
                   LIMIT 6";
$featured_stmt = $pdo->query($featured_query);
$featured_products = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="hero-section bg-primary text-white py-5 mb-5 rounded">
    <div class="container text-center">
        <h1 class="display-4">Welcome to Our Store</h1>
        <p class="lead">Discover amazing products from trusted sellers across multiple stores</p>
        <a href="products.php" class="btn btn-light btn-lg">Shop Now</a>
    </div>
</div>

<section class="featured-products">
    <h2 class="mb-4">Featured Products</h2>
    <div class="row">
        <?php if ($featured_products): ?>
            <?php foreach ($featured_products as $product): ?>
                <div class="col-md-4 mb-4">
                    <div class="card product-card h-100">
                        <img src="<?php echo displayImage($product['product_image']); ?>" 
                             class="card-img-top product-img" 
                             alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['p_name']); ?></h5>
                            <p class="card-text"><?php echo truncateText($product['description'], 100); ?></p>
                            
                            <div class="mb-2">
                                <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                                <small class="text-muted">(<?php echo $product['review_count']; ?> reviews)</small>
                            </div>
                            
                            <p class="text-muted">
                                <i class="bi bi-shop"></i> <?php echo htmlspecialchars($product['store_name']); ?>
                                <br>
                                <small>by <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></small>
                            </p>
                            
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h4 class="text-primary"><?php echo formatPrice($product['price']); ?></h4>
                                <span class="badge bg-info">Stock: <?php echo $product['stock']; ?></span>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <?php if (isCustomer()): ?>
                                    <form method="POST" action="add_to_cart.php" class="flex-fill">
                                        <input type="hidden" name="product_id" value="<?php echo $product['pid']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-primary btn-sm w-100">
                                            <i class="bi bi-cart-plus"></i> Add to Cart
                                        </button>
                                    </form>
                                    <form method="POST" action="add_to_wishlist.php">
                                        <input type="hidden" name="product_id" value="<?php echo $product['pid']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-heart"></i>
                                        </button>
                                    </form>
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
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <h4>No products available yet</h4>
                    <p>Check back soon for amazing products!</p>
                    <?php if (isSeller()): ?>
                        <a href="add_product.php" class="btn btn-primary">Add Your First Product</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!isLoggedIn()): ?>
<section class="cta-section bg-light py-5 mt-5 rounded">
    <div class="container text-center">
        <h3>Join Our Community</h3>
        <p class="lead">Sign up as a customer to shop or as a seller to start your business!</p>
        <a href="register.php" class="btn btn-primary me-2">Register Now</a>
        <a href="login.php" class="btn btn-outline-primary">Login</a>
    </div>
</section>
<?php endif; ?>

<?php include 'footer.php'; ?>
