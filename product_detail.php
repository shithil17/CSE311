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

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <img src="<?php echo displayImage($product['product_image']); ?>" 
                             class="img-fluid rounded" 
                             alt="<?php echo htmlspecialchars($product['p_name']); ?>"
                             style="width: 100%; height: 300px; object-fit: cover;">
                    </div>
                    <div class="col-md-6">
                        <h2><?php echo htmlspecialchars($product['p_name']); ?></h2>
                        <div class="mb-3">
                            <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                            <span class="text-muted">(<?php echo $product['review_count'] ?: 0; ?> reviews)</span>
                        </div>
                        <h3 class="text-primary"><?php echo formatPrice($product['price']); ?></h3>
                        
                        <div class="mb-3">
                            <?php if ($product['stock'] > 0): ?>
                                <span class="badge bg-success fs-6">In Stock (<?php echo $product['stock']; ?> available)</span>
                            <?php else: ?>
                                <span class="badge bg-danger fs-6">Out of Stock</span>
                            <?php endif; ?>
                        </div>
                        
                        <p class="mb-3"><?php echo htmlspecialchars($product['description']); ?></p>
                        
                        <?php if ($product['tags']): ?>
                            <div class="mb-3">
                                <strong>Tags:</strong><br>
                                <?php foreach (explode(',', $product['tags']) as $tag): ?>
                                    <span class="badge bg-secondary me-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <strong>Store:</strong> <?php echo htmlspecialchars($product['store_name']); ?><br>
                            <strong>Seller:</strong> <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>
                        </div>
                        
                        <?php if (isCustomer() && $product['stock'] > 0): ?>
                            <div class="d-flex gap-2 mb-3">
                                <a href="add_to_cart.php?pid=<?php echo $product['pid']; ?>" class="btn btn-primary">
                                    <i class="bi bi-cart-plus"></i> Add to Cart
                                </a>
                                <a href="add_to_wishlist.php?pid=<?php echo $product['pid']; ?>" class="btn btn-outline-danger">
                                    <i class="bi bi-heart"></i> Add to Wishlist
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Add Review -->
        <?php if (isCustomer()): ?>
            <?php if (!$user_reviewed && $user_can_review): ?>
                <div class="card mb-4" id="review-form">
                    <div class="card-header">
                        <h5><i class="bi bi-star"></i> Write a Review</h5>
                    </div>
                    <div class="card-body">
                        <form action="add_review.php" method="POST">
                            <input type="hidden" name="pid" value="<?php echo $product['pid']; ?>">
                            <div class="mb-3">
                                <label class="form-label">Rating *</label>
                                <select name="rating" class="form-select" required>
                                    <option value="">Choose rating...</option>
                                    <option value="5">★★★★★ Excellent</option>
                                    <option value="4">★★★★☆ Good</option>
                                    <option value="3">★★★☆☆ Average</option>
                                    <option value="2">★★☆☆☆ Poor</option>
                                    <option value="1">★☆☆☆☆ Terrible</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Review</label>
                                <textarea name="review_text" class="form-control" rows="4" maxlength="500" 
                                          placeholder="Share your experience with this product..."></textarea>
                                <div class="form-text">Optional - Maximum 500 characters</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-send"></i> Submit Review
                            </button>
                        </form>
                    </div>
                </div>
            <?php elseif ($user_reviewed): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-check-circle text-success"></i> Your Review</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-success">You have already reviewed this product. Thank you for your feedback!</p>
                        <div class="d-flex gap-2">
                            <a href="#reviews" class="btn btn-outline-primary btn-sm">View Your Review</a>
                            <button type="button" class="btn btn-outline-danger btn-sm" 
                                    onclick="deleteReview('<?php echo $pid; ?>')" 
                                    title="Delete your review to write a new one">
                                <i class="bi bi-trash"></i> Delete Review
                            </button>
                        </div>
                        <small class="text-muted d-block mt-2">You can delete your review to write a new one.</small>
                    </div>
                </div>
            <?php elseif (!$user_can_review): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> Review This Product</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">You can only review products you have purchased and received.</p>
                        <a href="products.php" class="btn btn-outline-primary btn-sm">Browse More Products</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Reviews Section -->
<div class="row mt-4" id="reviews">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-chat-square-text"></i> Customer Reviews (<?php echo $product['review_count'] ?: 0; ?>)</h5>
                <?php if ($product['avg_rating']): ?>
                    <div class="d-flex align-items-center mt-2">
                        <div class="me-2"><?php echo renderStars($product['avg_rating']); ?></div>
                        <span class="h6 mb-0"><?php echo number_format($product['avg_rating'], 1); ?> out of 5</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($reviews && count($reviews) > 0): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="border-bottom pb-3 mb-3 last:border-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></strong>
                                    <div class="rating mt-1">
                                        <?php echo renderStars($review['rating']); ?>
                                        <span class="ms-2 text-muted">(<?php echo $review['rating']; ?>/5)</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <small class="text-muted me-2">
                                        Verified Purchase
                                    </small>
                                    <?php if (isLoggedIn() && isCustomer() && $review['customer_id'] === $_SESSION['user_id']): ?>
                                        <button type="button" class="btn btn-outline-danger btn-sm" 
                                                onclick="deleteReview('<?php echo $review['product_id']; ?>')" 
                                                title="Delete your review">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($review['comment'])): ?>
                                <div class="mt-2">
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-chat-square-dots display-4 text-muted"></i>
                        <p class="text-muted mt-2">No reviews yet. Be the first to review this product!</p>
                        <?php if (isCustomer() && $user_can_review && !$user_reviewed): ?>
                            <a href="#review-form" class="btn btn-primary">Write First Review</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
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
    if (confirm('Are you sure you want to delete your review? This action cannot be undone.')) {
        document.getElementById('deleteReviewPid').value = productId;
        document.getElementById('deleteReviewForm').submit();
    }
}
</script>

<?php include 'footer.php'; ?>
