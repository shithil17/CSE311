<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'My Wishlist - ECommerce Store';
include 'header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle remove from wishlist
if (isset($_GET['remove'])) {
    $pid = sanitize($_GET['remove']);
    $remove_stmt = $conn->prepare("DELETE FROM WISHLIST WHERE customer_id = ? AND product_id = ?");
    $remove_stmt->bind_param("ss", $user_id, $pid);
    
    if ($remove_stmt->execute()) {
        $_SESSION['success'] = "Product removed from wishlist!";
    } else {
        $_SESSION['error'] = "Failed to remove product from wishlist.";
    }
    redirect('wishlist.php');
}

// Get wishlist items
$wishlist_query = "SELECT w.*, p.*, s.store_name, u.first_name, u.last_name,
                   COALESCE(AVG(r.rating), 0) as avg_rating,
                   COUNT(r.rating) as review_count
                   FROM WISHLIST w
                   JOIN PRODUCT p ON w.product_id = p.pid
                   JOIN STORE s ON p.store_id = s.store_id
                   JOIN SELLER sel ON s.seller_id = sel.user_id
                   JOIN USERS u ON sel.user_id = u.user_id
                   LEFT JOIN REVIEW r ON p.pid = r.product_id
                   WHERE w.customer_id = ?
                   GROUP BY w.product_id
                   ORDER BY w.customer_id DESC";
$wishlist_stmt = $conn->prepare($wishlist_query);
$wishlist_stmt->bind_param("s", $user_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result();
?>

<h2>My Wishlist</h2>

<?php if ($wishlist_result && $wishlist_result->num_rows > 0): ?>
    <div class="row">
        <?php while ($item = $wishlist_result->fetch_assoc()): ?>
            <div class="col-md-4 mb-4">
                <div class="card product-card h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($item['p_name']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars(substr($item['description'], 0, 100)) . '...'; ?></p>
                        <div class="mb-2">
                            <span class="rating">
                                <?php
                                $rating = round($item['avg_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $rating ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                }
                                ?>
                            </span>
                            <small class="text-muted">(<?php echo $item['review_count']; ?> reviews)</small>
                        </div>
                        <p class="text-muted">Store: <?php echo htmlspecialchars($item['store_name']); ?></p>
                        <p class="text-muted">Seller: <?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></p>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h4 class="text-primary">$<?php echo number_format($item['price'], 2); ?></h4>
                            <?php if ($item['stock'] > 0): ?>
                                <span class="badge bg-success">In Stock</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Out of Stock</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2 mb-2">
                            <?php if ($item['stock'] > 0): ?>
                                <a href="add_to_cart.php?pid=<?php echo $item['pid']; ?>" class="btn btn-primary btn-sm flex-fill">
                                    <i class="bi bi-cart-plus"></i> Add to Cart
                                </a>
                            <?php endif; ?>
                            <a href="product_detail.php?pid=<?php echo $item['pid']; ?>" class="btn btn-outline-primary btn-sm">View</a>
                        </div>
                        <a href="wishlist.php?remove=<?php echo $item['pid']; ?>" 
                           class="btn btn-outline-danger btn-sm w-100"
                           onclick="return confirm('Remove from wishlist?')">
                            <i class="bi bi-heart-fill"></i> Remove from Wishlist
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">
        <h4>Your wishlist is empty</h4>
        <p>Save products you love for later!</p>
        <a href="products.php" class="btn btn-primary">Browse Products</a>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'footer.php';
?>
