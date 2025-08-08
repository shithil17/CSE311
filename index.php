<?php
require_once 'config.php';
$page_title = 'Home - ECommerce Store';
include 'header.php';

$conn = getDBConnection();

// Get featured products (latest 6 products)
$featured_query = "SELECT p.*, s.store_name, u.first_name, u.last_name, 
                   COALESCE(AVG(r.rating), 0) as avg_rating,
                   COUNT(r.rating) as review_count
                   FROM PRODUCT p 
                   JOIN STORE s ON p.store_id = s.store_id
                   JOIN SELLER sel ON s.seller_id = sel.user_id
                   JOIN USERS u ON sel.user_id = u.user_id
                   LEFT JOIN REVIEW r ON p.pid = r.product_id
                   GROUP BY p.pid
                   ORDER BY p.pid DESC 
                   LIMIT 6";
$featured_result = $conn->query($featured_query);
?>

<div class="hero-section bg-primary text-white py-5 mb-5 rounded">
    <div class="container text-center">
        <h1 class="display-4">Welcome to Our Store</h1>
        <p class="lead">Discover amazing products from trusted sellers</p>
        <a href="products.php" class="btn btn-light btn-lg">Shop Now</a>
    </div>
</div>

<section class="featured-products">
    <h2 class="mb-4">Featured Products</h2>
    <div class="row">
        <?php if ($featured_result && $featured_result->num_rows > 0): ?>
            <?php while ($product = $featured_result->fetch_assoc()): ?>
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
                            <div class="d-flex justify-content-between align-items-center">
                                <h4 class="text-primary">$<?php echo number_format($product['price'], 2); ?></h4>
                                <div>
                                    <?php if (isCustomer()): ?>
                                        <a href="add_to_cart.php?pid=<?php echo $product['pid']; ?>" class="btn btn-primary btn-sm">
                                            <i class="bi bi-cart-plus"></i> Add to Cart
                                        </a>
                                        <a href="add_to_wishlist.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-heart"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="product_detail.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-primary btn-sm">View</a>
                                </div>
                            </div>
                            <?php if ($product['stock'] <= 0): ?>
                                <span class="badge bg-danger mt-2">Out of Stock</span>
                            <?php elseif ($product['stock'] <= 10): ?>
                                <span class="badge bg-warning mt-2">Low Stock (<?php echo $product['stock']; ?> left)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <h4>No products available yet</h4>
                    <p>Check back soon for amazing products!</p>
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

<?php
$conn->close();
include 'footer.php';
?>
