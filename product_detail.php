<?php
require_once 'config.php';
$page_title = 'Product Details - ECommerce Store';

$pid = isset($_GET['pid']) ? sanitize($_GET['pid']) : '';

if (empty($pid)) {
    redirect('products.php');
}

$conn = getDBConnection();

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
                  GROUP BY p.pid";
$product_stmt = $conn->prepare($product_query);
$product_stmt->bind_param("s", $pid);
$product_stmt->execute();
$product_result = $product_stmt->get_result();

if ($product_result->num_rows == 0) {
    $_SESSION['error'] = "Product not found.";
    redirect('products.php');
}

$product = $product_result->fetch_assoc();

// Get reviews
$reviews_query = "SELECT r.*, u.first_name, u.last_name 
                  FROM REVIEW r
                  JOIN USERS u ON r.customer_id = u.user_id
                  WHERE r.product_id = ?
                  ORDER BY r.customer_id DESC";
$reviews_stmt = $conn->prepare($reviews_query);
$reviews_stmt->bind_param("s", $pid);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();

// Check if user already reviewed
$user_reviewed = false;
if (isLoggedIn()) {
    $user_review_check = $conn->prepare("SELECT * FROM REVIEW WHERE customer_id = ? AND product_id = ?");
    $user_review_check->bind_param("ss", $_SESSION['user_id'], $pid);
    $user_review_check->execute();
    $user_reviewed = $user_review_check->get_result()->num_rows > 0;
}

include 'header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="bg-light p-4 rounded text-center" style="min-height: 300px;">
                            <i class="bi bi-image display-1 text-muted"></i>
                            <p class="text-muted mt-3">Product Image</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h2><?php echo htmlspecialchars($product['p_name']); ?></h2>
                        <div class="mb-3">
                            <span class="rating">
                                <?php
                                $rating = round($product['avg_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $rating ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                }
                                ?>
                            </span>
                            <span class="text-muted">(<?php echo $product['review_count']; ?> reviews)</span>
                        </div>
                        <h3 class="text-primary">$<?php echo number_format($product['price'], 2); ?></h3>
                        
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
        <?php if (isCustomer() && !$user_reviewed): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Write a Review</h5>
                </div>
                <div class="card-body">
                    <form action="add_review.php" method="POST">
                        <input type="hidden" name="pid" value="<?php echo $product['pid']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <select name="rating" class="form-select" required>
                                <option value="">Choose rating...</option>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Good</option>
                                <option value="3">3 - Average</option>
                                <option value="2">2 - Poor</option>
                                <option value="1">1 - Terrible</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Review</label>
                            <textarea name="review_text" class="form-control" rows="3" maxlength="200"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Review</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Reviews Section -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5>Customer Reviews (<?php echo $product['review_count']; ?>)</h5>
            </div>
            <div class="card-body">
                <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                    <?php while ($review = $reviews_result->fetch_assoc()): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></strong>
                                    <div class="rating">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $review['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo date('M j, Y'); ?></small>
                            </div>
                            <?php if ($review['comment']): ?>
                                <p class="mt-2 mb-0"><?php echo htmlspecialchars($review['comment']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted text-center">No reviews yet. Be the first to review this product!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
include 'footer.php';
?>
