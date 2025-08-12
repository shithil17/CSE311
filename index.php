<?php
require_once 'config.php';
require_once 'functions.php';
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
                   ORDER BY avg_rating DESC 
                   LIMIT 6";
$featured_stmt = $pdo->query($featured_query);
$featured_products = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics from database
try {
    // Count total customers
    $customer_count_query = "SELECT COUNT(*) as total_customers FROM CUSTOMER";
    $customer_stmt = $pdo->query($customer_count_query);
    $customer_count = $customer_stmt->fetch(PDO::FETCH_ASSOC)['total_customers'];

    // Count products in stock
    $product_count_query = "SELECT COUNT(*) as total_products FROM PRODUCT WHERE stock > 0";
    $product_stmt = $pdo->query($product_count_query);
    $product_count = $product_stmt->fetch(PDO::FETCH_ASSOC)['total_products'];

    // Count total stores
    $store_count_query = "SELECT COUNT(*) as total_stores FROM STORE";
    $store_stmt = $pdo->query($store_count_query);
    $store_count = $store_stmt->fetch(PDO::FETCH_ASSOC)['total_stores'];

    // Calculate average rating
    $rating_query = "SELECT AVG(rating) as avg_rating FROM REVIEW";
    $rating_stmt = $pdo->query($rating_query);
    $avg_rating_result = $rating_stmt->fetch(PDO::FETCH_ASSOC);
    $avg_rating = $avg_rating_result['avg_rating'] ? number_format($avg_rating_result['avg_rating'], 1) : '0.0';

} catch (Exception $e) {
    // Fallback values in case of database error
    $customer_count = 0;
    $product_count = 0;
    $store_count = 0;
    $avg_rating = '0.0';
}

// Format numbers for display
function formatStatNumber($number) {
    if ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K+';
    } else if ($number > 0) {
        return $number . '+';
    } else {
        return '0';
    }
}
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

    .hero-section {
        background: var(--gradient-primary);
        border-radius: var(--border-radius);
        position: relative;
        overflow: hidden;
        min-height: 500px;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80') center/cover;
        opacity: 0.1;
        z-index: 0;
    }

    .hero-content {
        position: relative;
        z-index: 2;
    }

    .btn-hero {
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-soft);
    }

    .btn-hero:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .feature-icon {
        width: 60px;
        height: 60px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.3);
    }

    .product-card {
        border-radius: var(--border-radius);
        transition: all 0.3s ease;
        border: none;
        overflow: hidden;
        background: white;
    }

    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-hover);
    }

    .product-img {
        height: 250px;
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

    .section-title {
        position: relative;
        display: inline-block;
        margin-bottom: 3rem;
    }

    .section-title::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 60px;
        height: 4px;
        background: var(--gradient-primary);
        border-radius: 2px;
    }

    .stats-card {
        background: var(--gradient-success);
        border-radius: var(--border-radius);
        color: white;
        padding: 2rem;
        text-align: center;
        border: none;
        box-shadow: var(--shadow-soft);
    }

    .cta-section {
        background: var(--gradient-secondary);
        border-radius: var(--border-radius);
        color: white;
        box-shadow: var(--shadow-soft);
    }

    .glass-card {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: var(--border-radius);
    }

    .price-tag {
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-weight: 800;
        font-size: 1.5rem;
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

    @media (max-width: 768px) {
        .hero-section {
            min-height: 400px;
        }
        
        .product-card {
            margin-bottom: 2rem;
        }
    }
</style>

<!-- Hero Section -->
<div class="hero-section mb-5">
    <div class="container hero-content py-5">
        <div class="row align-items-center min-vh-50">
            <div class="col-lg-6 text-white text-center text-lg-start mb-5 mb-lg-0">
                <h1 class="display-3 fw-bold mb-4 animate__animated animate__fadeInUp">
                    Discover Amazing 
                    <span style="background: linear-gradient(45deg, #ffd700, #ffed4e); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Products</span>
                </h1>
                <p class="lead mb-4 opacity-90">Shop from trusted sellers across multiple stores with our secure platform and exceptional customer service.</p>
                
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start mb-4">
                    <a href="products.php" class="btn btn-light btn-hero">
                        <i class="bi bi-bag me-2"></i>Shop Now
                    </a>
                    <a href="#featured-products" class="btn btn-outline-light btn-hero">
                        <i class="bi bi-star me-2"></i>Featured Items
                    </a>
                </div>

                <div class="row g-4 mt-3">
                    <div class="col-md-4">
                        <div class="d-flex align-items-center justify-content-center justify-content-lg-start">
                            <div class="feature-icon me-3">
                                <i class="bi bi-truck fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Fast Delivery</div>
                                <small class="opacity-75">Within 24 hours</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center justify-content-center justify-content-lg-start">
                            <div class="feature-icon me-3">
                                <i class="bi bi-shield-check fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Secure Payment</div>
                                <small class="opacity-75">100% Protected</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center justify-content-center justify-content-lg-start">
                            <div class="feature-icon me-3">
                                <i class="bi bi-award fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Top Quality</div>
                                <small class="opacity-75">Verified products</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="position-relative">
                    <div class="glass-card p-4">
                        <img src="https://images.unsplash.com/photo-1607082349566-187342175e2f?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" 
                             class="img-fluid rounded-3 shadow-lg" 
                             alt="Shopping Experience"
                             style="border-radius: 12px;">
                        <div class="floating-badge">
                            <i class="bi bi-fire me-1"></i>HOT DEALS
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<<!-- Featured Products Section -->
<section id="featured-products" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title fw-bold display-5">Featured Products</h2>
            <p class="lead text-muted">Discover our handpicked selection of top-rated products</p>
        </div>
        
        <div class="row g-4">
            <?php if ($featured_products): ?>
                <?php foreach ($featured_products as $product): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="product-card card h-100 shadow-sm">
                            <div class="position-relative overflow-hidden">
                                <img src="<?php echo displayImage($product['product_image']); ?>" 
                                     class="card-img-top product-img" 
                                     alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                                     
                                <?php if ($product['avg_rating'] >= 4.5): ?>
                                    <div class="position-absolute top-0 start-0 m-3">
                                        <span class="badge-modern badge bg-success">
                                            <i class="bi bi-award me-1"></i> Top Rated
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($product['stock'] <= 5): ?>
                                    <div class="position-absolute top-0 end-0 m-3">
                                        <span class="badge-modern badge bg-warning text-dark">
                                            <i class="bi bi-exclamation-triangle me-1"></i> Low Stock
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded-circle p-2 me-2" style="width: 35px; height: 35px;">
                                            <i class="bi bi-shop text-primary"></i>
                                        </div>
                                        <small class="text-muted fw-medium"><?php echo htmlspecialchars($product['store_name']); ?></small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                                        <span class="ms-2 text-muted small">(<?php echo $product['review_count']; ?>)</span>
                                    </div>
                                </div>
                                
                                <h5 class="card-title fw-bold mb-2 text-truncate"><?php echo htmlspecialchars($product['p_name']); ?></h5>
                                <p class="card-text text-muted small mb-3"><?php echo truncateText($product['description'], 85); ?></p>
                                
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="price-tag"><?php echo formatPrice($product['price']); ?></div>
                                    <span class="badge bg-info bg-opacity-10 text-info px-3 py-2">
                                        <i class="bi bi-box me-1"></i><?php echo $product['stock']; ?> left
                                    </span>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <?php if (isCustomer()): ?>
                                        <div class="d-flex gap-2">
                                            <form method="POST" action="add_to_cart.php" class="flex-grow-1">
                                                <input type="hidden" name="product_id" value="<?php echo $product['pid']; ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="btn btn-primary w-100 btn-hero">
                                                    <i class="bi bi-cart-plus me-2"></i>Add to Cart
                                                </button>
                                            </form>
                                            <form method="POST" action="add_to_wishlist.php">
                                                <input type="hidden" name="product_id" value="<?php echo $product['pid']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-hero">
                                                    <i class="bi bi-heart"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <a href="product_detail.php?pid=<?php echo $product['pid']; ?>" class="btn btn-primary btn-hero">
                                            <i class="bi bi-eye me-2"></i>View Details
                                        </a>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($product['tags']): ?>
                                    <div class="mt-3">
                                        <?php foreach (array_slice(explode(',', $product['tags']), 0, 3) as $tag): ?>
                                            <span class="badge bg-light text-dark me-1 mb-1 px-3 py-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="bi bi-box-seam display-1 text-muted opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">No products available yet</h4>
                        <p class="text-muted mb-4">Be the first to discover amazing products when they arrive!</p>
                        <?php if (isSeller()): ?>
                            <a href="add_product.php" class="btn btn-primary btn-hero">
                                <i class="bi bi-plus-circle me-2"></i>Add Your First Product
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($featured_products && count($featured_products) >= 6): ?>
            <div class="text-center mt-5">
                <a href="products.php" class="btn btn-outline-primary btn-lg btn-hero">
                    <i class="bi bi-grid me-2"></i>View All Products
                    <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-md-3 col-6">
                <div class="stats-card h-100">
                    <i class="bi bi-people display-4 mb-3"></i>
                    <h3 class="fw-bold mb-2"><?php echo formatStatNumber($customer_count); ?></h3>
                    <p class="mb-0">Happy Customers</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stats-card h-100">
                    <i class="bi bi-box-seam display-4 mb-3"></i>
                    <h3 class="fw-bold mb-2"><?php echo formatStatNumber($product_count); ?></h3>
                    <p class="mb-0">Products Available</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stats-card h-100">
                    <i class="bi bi-shop display-4 mb-3"></i>
                    <h3 class="fw-bold mb-2"><?php echo formatStatNumber($store_count); ?></h3>
                    <p class="mb-0">Trusted Stores</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stats-card h-100">
                    <i class="bi bi-star-fill display-4 mb-3"></i>
                    <h3 class="fw-bold mb-2"><?php echo $avg_rating; ?></h3>
                    <p class="mb-0">Average Rating</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!isLoggedIn()): ?>
<!-- Call to Action Section -->
<section class="py-5 mt-5">
    <div class="container">
        <div class="cta-section text-center py-5 px-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="display-5 fw-bold mb-4">Join Our Growing Community</h2>
                    <p class="lead mb-4 opacity-90">
                        Whether you're looking to discover amazing products or build your business, 
                        we've got you covered with our modern, secure platform.
                    </p>
                    
                    <div class="row g-3 justify-content-center mb-4">
                        <div class="col-md-6">
                            <div class="glass-card p-4 h-100">
                                <i class="bi bi-bag-heart display-6 mb-3"></i>
                                <h5 class="fw-bold mb-2">Shop as Customer</h5>
                                <p class="small opacity-75">Browse thousands of products from verified sellers</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="glass-card p-4 h-100">
                                <i class="bi bi-shop display-6 mb-3"></i>
                                <h5 class="fw-bold mb-2">Sell as Merchant</h5>
                                <p class="small opacity-75">Start your online business and reach customers worldwide</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex flex-wrap gap-3 justify-content-center">
                        <a href="register.php" class="btn btn-light btn-hero">
                            <i class="bi bi-person-plus me-2"></i>Register Now
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-hero">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'footer.php'; ?>
