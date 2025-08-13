<?php
require_once 'config.php';
require_once 'functions.php';

$page_title = 'Product Details - ECommerce Store';

$pid = isset($_GET['pid']) ? sanitize($_GET['pid']) : (isset($_GET['id']) ? sanitize($_GET['id']) : '');

if (empty($pid)) {
    redirect('products.php');
}

try {
    $pdo = getDBConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get product details
$product_query = "SELECT p.*, s.store_name, u.first_name, u.last_name, u.email,
                  COALESCE(AVG(r.rating), 0) as avg_rating,
                  COUNT(r.rating) as review_count
                  FROM PRODUCT p
                  JOIN STORE s ON p.store_id = s.store_id
                  JOIN SELLER sel ON s.seller_id = sel.user_id
                  JOIN USERS u ON sel.user_id = u.user_id
                  LEFT JOIN REVIEW r ON p.pid = r.product_id
                  WHERE p.pid = ?
                  GROUP BY p.pid, p.p_name, p.description, p.stock, p.price, p.tags, p.store_id, p.product_image, s.store_name, u.first_name, u.last_name, u.email";

try {
    $product_stmt = $pdo->prepare($product_query);
    $product_stmt->execute([$pid]);
    $product = $product_stmt->fetch();
} catch (Exception $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    redirect('products.php');
}

if (!$product) {
    $_SESSION['error'] = "Product not found.";
    redirect('products.php');
}

// Get reviews
$reviews_query = "SELECT r.*, u.first_name, u.last_name 
                  FROM REVIEW r
                  JOIN USERS u ON r.customer_id = u.user_id
                  WHERE r.product_id = ?
                  ORDER BY r.rating DESC";
$reviews_stmt = $pdo->prepare($reviews_query);
$reviews_stmt->execute([$pid]);
$reviews = $reviews_stmt->fetchAll();

// Check if user already reviewed
$user_reviewed = false;
$user_can_review = false;
if (isLoggedIn() && isCustomer()) {
    $user_review_check = $pdo->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
    $user_review_check->execute([$_SESSION['user_id'], $pid]);
    $user_reviewed = $user_review_check->fetch() ? true : false;

    // Check if user has purchased this product
    $purchase_check = $pdo->prepare("
        SELECT COUNT(*) as purchase_count 
        FROM `ORDER` o 
        JOIN ORDER_ITEM oi ON o.order_id = oi.order_id 
        WHERE o.cust_id = ? AND oi.pid = ? AND o.status IN ('shipped', 'delivered')
    ");
    $purchase_check->execute([$_SESSION['user_id'], $pid]);
    $purchase_result = $purchase_check->fetch();
    $user_can_review = $purchase_result['purchase_count'] > 0;
}

include 'header.php';
?>

<link rel="stylesheet" href="css/product_detail.css">

<div class="container-fluid">
    <div class="row mt-4">
        <div class="col-lg-20">
            <div class="product-detail-container">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="product-image-wrapper">
                            <div class="position-relative">
                                <img src="<?php echo displayImage($product['product_image']); ?>" 
                                     class="img-fluid product-detail-img w-100"
                                     alt="<?php echo htmlspecialchars($product['p_name']); ?>"
                                     style="height: 450px; object-fit: contain;">
                                
                                <?php if ($product['avg_rating'] >= 4.5): ?>
                                    <div class="top-rated-badge">
                                        <i class="bi bi-award me-1"></i>Top Rated
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge badge-modern badge-gradient">
                                    <i class="bi bi-shop me-1"></i><?php echo htmlspecialchars($product['store_name']); ?>
                                </span>
                                <?php if ($product['stock'] > 0): ?>
                                    <span class="badge badge-modern" style="background: var(--gradient-success); color: white;">
                                        <i class="bi bi-check-circle me-1"></i>In Stock (<?php echo $product['stock']; ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-modern bg-danger">
                                        <i class="bi bi-x-circle me-1"></i>Out of Stock
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <h1 class="fw-bold mb-3 text-white"><?php echo htmlspecialchars($product['p_name']); ?></h1>
                            
                            <div class="d-flex align-items-center mb-4">
                                <div class="me-3"><?php echo renderStars($product['avg_rating'] ?: 0); ?></div>
                                <span class="text-white-50"><?php echo $product['review_count'] ?: 0; ?> reviews</span>
                                <a href="#reviews" class="ms-3 text-white text-decoration-underline">See all reviews</a>
                            </div>
                            
                            <div class="price-display mb-4"><?php echo formatPrice($product['price']); ?></div>
                            
                            <div class="mb-4">
                                <h6 class="fw-bold mb-2 text-white-50">DESCRIPTION</h6>
                                <p class="mb-0 text-white"><?php echo htmlspecialchars($product['description']); ?></p>
                            </div>
                            
                            <?php if ($product['tags']): ?>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-2 text-white-50">TAGS</h6>
                                    <div>
                                        <?php foreach (explode(',', $product['tags']) as $tag): ?>
                                            <span class="tag-modern"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="seller-info mb-4">
                                <h6 class="fw-bold mb-2 text-white-50">SELLER</h6>
                                <p class="mb-0 text-white">
                                    <i class="bi bi-person-circle me-2"></i>
                                    <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>
                                </p>
                            </div>
                            
                            <?php if (isCustomer() && $product['stock'] > 0): ?>
                                <div class="d-flex gap-3 mt-auto">
                                    <a href="add_to_cart.php?pid=<?php echo $product['pid']; ?>" 
                                       class="btn btn-gradient btn-modern flex-grow-1">
                                        <i class="bi bi-cart-plus me-2"></i>Add to Cart
                                    </a>
                                    <a href="add_to_wishlist.php?pid=<?php echo $product['pid']; ?>"
                                       class="btn btn-light btn-modern">
                                        <i class="bi bi-heart text-danger"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <div class="col-lg-4">
        <!-- Add Review -->
        <?php if (isCustomer()): ?>
            <?php if (!$user_reviewed && $user_can_review): ?>
                <div class="glass-card p-4 mb-4" id="review-form">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                             style="width: 60px; height: 60px; background: var(--gradient-secondary);">
                            <i class="bi bi-star-fill text-white fs-4"></i>
                        </div>
                        <h5 class="fw-bold text-white">Write a Review</h5>
                        <p class="text-white-50 small mb-0">Share your experience with other customers</p>
                    </div>
                    
                    <form action="add_review.php" method="POST">
                        <input type="hidden" name="pid" value="<?php echo $product['pid']; ?>">
                        <div class="mb-3">
                            <label class="form-label fw-medium text-white">Your Rating <span class="text-warning">*</span></label>
                            <select name="rating" class="form-select" required style="border-radius: 15px;">
                                <option value="">Select your rating</option>
                                <option value="5">★★★★★ Excellent</option>
                                <option value="4">★★★★☆ Good</option>
                                <option value="3">★★★☆☆ Average</option>
                                <option value="2">★★☆☆☆ Poor</option>
                                <option value="1">★☆☆☆☆ Terrible</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium text-white">Your Review</label>
                            <textarea name="review_text" class="form-control" rows="4" maxlength="500"
                                placeholder="Share your honest experience with this product..."
                                style="border-radius: 15px;"></textarea>
                            <div class="form-text text-white-50">
                                <i class="bi bi-info-circle me-1"></i>Optional - Maximum 500 characters
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gradient btn-modern w-100 py-3 mt-2">
                            <i class="bi bi-send me-2"></i>Submit Review
                        </button>
                    </form>
                </div>
            <?php elseif ($user_reviewed): ?>
                <div class="glass-card p-4 mb-4">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                             style="width: 60px; height: 60px; background: var(--gradient-success);">
                            <i class="bi bi-check-circle-fill text-white fs-4"></i>
                        </div>
                        <h5 class="fw-bold text-white">Review Submitted</h5>
                        <p class="text-white-50 small mb-0">Thank you for your valuable feedback!</p>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <a href="#reviews" class="btn btn-light btn-modern flex-grow-1">
                            <i class="bi bi-eye me-1"></i>View Your Review
                        </a>
                        <button type="button" class="btn btn-outline-light btn-modern"
                            onclick="deleteReview('<?php echo $pid; ?>')" title="Delete to write new review">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="mt-3 small text-white-50 text-center">
                        <i class="bi bi-info-circle me-1"></i>Delete your review to write a new one
                    </div>
                </div>
            <?php elseif (!$user_can_review): ?>
                <div class="glass-card p-4 mb-4">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                             style="width: 60px; height: 60px; background: var(--gradient-warning);">
                            <i class="bi bi-info-circle-fill text-white fs-4"></i>
                        </div>
                        <h5 class="fw-bold text-white">Purchase Required</h5>
                        <p class="text-white-50 small mb-0">Only verified purchasers can review this product</p>
                    </div>
                    
                    <a href="products.php" class="btn btn-light btn-modern w-100">
                        <i class="bi bi-grid me-1"></i>Browse More Products
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Reviews Section -->
<div class="row mt-5" id="reviews">
    <div class="col-12">
        <div class="review-section">
            <div class="p-4">
                <div class="row align-items-center mb-4">
                    <div class="col-md-8">
                        <h3 class="fw-bold mb-0">
                            <i class="bi bi-chat-square-text-fill me-3" style="color: var(--gradient-primary);"></i>
                            Customer Reviews
                        </h3>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <span class="badge badge-modern badge-gradient fs-6 px-3 py-2">
                            <?php echo $product['review_count'] ?: 0; ?> Reviews
                        </span>
                    </div>
                </div>
                
                <?php if ($product['avg_rating']): ?>
                    <div class="rating-summary mb-4">
                        <div class="row align-items-center">
                            <div class="col-md-4 text-center">
                                <div class="display-2 fw-bold mb-2"><?php echo number_format($product['avg_rating'], 1); ?></div>
                                <div class="mb-2"><?php echo renderStars($product['avg_rating']); ?></div>
                                <p class="mb-0">Average Rating</p>
                            </div>
                            <div class="col-md-8">
                                <h5 class="fw-bold mb-3">Based on <?php echo $product['review_count']; ?> customer reviews</h5>
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-award fs-2"></i>
                                    <div>
                                        <p class="mb-1 fw-semibold">Quality Guaranteed</p>
                                        <p class="mb-0 small">Verified customer feedback</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($reviews && count($reviews) > 0): ?>
                    <div class="row">
                        <?php foreach ($reviews as $index => $review): ?>
                            <div class="col-md-6 mb-4">
                                <div class="review-card p-4 h-100">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="review-avatar me-3">
                                            <?php echo strtoupper(substr($review['first_name'], 0, 1)); ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h6>
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="me-2"><?php echo renderStars($review['rating']); ?></div>
                                                <span class="badge badge-modern bg-success text-white"><?php echo $review['rating']; ?>/5</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <span class="badge bg-success bg-opacity-10 text-success small">
                                                    <i class="bi bi-check-circle-fill me-1"></i>Verified Purchase
                                                </span>
                                                <?php if (isLoggedIn() && isCustomer() && $review['customer_id'] === $_SESSION['user_id']): ?>
                                                    <button type="button" class="btn btn-outline-danger btn-sm ms-auto"
                                                        onclick="deleteReview('<?php echo $review['product_id']; ?>')"
                                                        title="Delete your review">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($review['comment'])): ?>
                                        <div class="review-content p-3 rounded" style="background: #f8f9fa;">
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="bi bi-chat-square-dots" style="font-size: 4rem; color: #dee2e6;"></i>
                        </div>
                        <h4 class="text-muted mb-3">No reviews yet</h4>
                        <p class="text-muted mb-4">Be the first to share your experience with this product!</p>
                        <?php if (isCustomer() && $user_can_review && !$user_reviewed): ?>
                            <a href="#review-form" class="btn btn-gradient btn-modern px-5 py-3">
                                <i class="bi bi-pencil me-2"></i>Write First Review
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Hidden form for deleting reviews -->
<form id="deleteReviewForm" method="POST" action="delete_review.php" style="display: none;">
    <input type="hidden" name="pid" id="deleteReviewPid" value="">
    <input type="hidden" name="delete_review" value="1">
</form>

<script>
    function deleteReview(productId) {
        confirmDeleteReview(productId);
    }
</script>

<?php include 'footer.php'; ?>