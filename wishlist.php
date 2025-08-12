<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle remove from wishlist
if (isset($_GET['remove'])) {
    $pid = sanitize($_GET['remove']);
    $remove_stmt = $pdo->prepare("DELETE FROM WISHLIST WHERE customer_id = ? AND product_id = ?");
    
    if ($remove_stmt->execute([$user_id, $pid])) {
        $_SESSION['success'] = "Product removed from wishlist!";
    } else {
        $_SESSION['error'] = "Failed to remove product from wishlist.";
    }
    redirect('wishlist.php');
}

$page_title = 'My Wishlist - ECommerce Store';
include 'header.php';

// Get wishlist items
$wishlist_query = "SELECT w.*, p.*, s.store_name, u.first_name, u.last_name,
                   AVG(r.rating) as avg_rating,
                   COUNT(r.rating) as review_count
                   FROM WISHLIST w
                   JOIN PRODUCT p ON w.product_id = p.pid
                   JOIN STORE s ON p.store_id = s.store_id
                   JOIN SELLER sel ON s.seller_id = sel.user_id
                   JOIN USERS u ON sel.user_id = u.user_id
                   LEFT JOIN REVIEW r ON p.pid = r.product_id
                   WHERE w.customer_id = ?
                   GROUP BY w.product_id, w.customer_id, p.pid, p.p_name, p.description, p.stock, p.price, p.tags, p.store_id, p.product_image, s.store_name, u.first_name, u.last_name
                   ORDER BY p.p_name";
$wishlist_stmt = $pdo->prepare($wishlist_query);
$wishlist_stmt->execute([$user_id]);
$wishlist_items = $wishlist_stmt->fetchAll();
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0"><i class="bi bi-heart-fill me-2 text-danger"></i>My Wishlist</h2>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Wishlist</li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if ($wishlist_items && count($wishlist_items) > 0): ?>
    <div class="row">
        <?php foreach ($wishlist_items as $item): ?>
            <div class="col-md-4 mb-4">
                <div class="card product-card h-100 border-0 shadow-sm">
                    <div class="position-relative">
                        <img src="<?php echo displayImage($item['product_image']); ?>" 
                             class="card-img-top p-3" style="height: 200px; object-fit: contain;" 
                             alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                        <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 rounded-circle p-2"
                                onclick="if(confirm('Remove from wishlist?')) window.location='wishlist.php?remove=<?php echo $item['pid']; ?>';">
                            <i class="bi bi-x-lg"></i>
                        </button>
                        <?php if ($item['stock'] > 0): ?>
                            <span class="badge bg-success position-absolute top-0 start-0 m-3">In Stock</span>
                        <?php else: ?>
                            <span class="badge bg-danger position-absolute top-0 start-0 m-3">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title fw-bold mb-0"><?php echo htmlspecialchars($item['p_name']); ?></h5>
                            <h5 class="text-primary fw-bold mb-0"><?php echo formatPrice($item['price']); ?></h5>
                        </div>
                        
                        <div class="mb-2">
                            <div class="d-flex align-items-center mb-1">
                                <div class="text-warning me-1">
                                    <?php
                                    $rating = round($item['avg_rating']);
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $rating ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                    }
                                    ?>
                                </div>
                                <small class="text-muted">(<?php echo $item['review_count']; ?>)</small>
                            </div>
                        </div>
                        
                        <p class="card-text text-muted small mb-3"><?php echo htmlspecialchars(substr($item['description'], 0, 80)) . '...'; ?></p>
                        
                        <div class="d-flex align-items-center mb-3 small">
                            <span class="badge bg-light text-dark me-2"><i class="bi bi-shop me-1"></i><?php echo htmlspecialchars($item['store_name']); ?></span>
                            <span class="badge bg-light text-dark"><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($item['first_name']); ?></span>
                        </div>
                        
                        <div class="mt-auto d-grid gap-2">
                            <?php if ($item['stock'] > 0): ?>
                                <a href="add_to_cart.php?pid=<?php echo $item['pid']; ?>" class="btn btn-primary">
                                    <i class="bi bi-cart-plus me-1"></i> Add to Cart
                                </a>
                            <?php endif; ?>
                            <a href="product_detail.php?pid=<?php echo $item['pid']; ?>" class="btn btn-outline-primary">
                                <i class="bi bi-eye me-1"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm text-center py-5">
                <div class="card-body p-5">
                    <div class="mb-4">
                        <i class="bi bi-heart display-1 text-danger opacity-50"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Your wishlist is empty</h3>
                    <p class="text-muted mb-4">Save products you love for later!</p>
                    <a href="products.php" class="btn btn-primary btn-lg px-5 py-2">
                        <i class="bi bi-grid me-2"></i> Browse Products
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>

<?php include 'footer.php'; ?>
