<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Create/Manage Store - ECommerce Store';
include 'header.php';

// Add custom CSS for modern UI
?>
<style>
.store-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.product-card {
    transition: transform 0.3s, box-shadow 0.3s;
    border-radius: 8px;
    overflow: hidden;
    height: 100%;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.action-buttons .btn {
    margin-right: 5px;
    border-radius: 20px;
    padding: 5px 12px;
}

.quick-actions .btn {
    border-radius: 8px;
    margin-bottom: 10px;
    padding: 10px;
    font-weight: 500;
}
</style>
<?php

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Check if seller already has a store
$stmt = $pdo->prepare("SELECT * FROM STORE WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$existing_store = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $store_name = sanitize($_POST['store_name']);

    if (empty($store_name)) {
        $message = showMessage('Store name is required.', 'danger');
    } else {
        if ($existing_store) {
            // Update existing store
            try {
                $stmt = $pdo->prepare("UPDATE STORE SET store_name = ? WHERE store_id = ?");
                if ($stmt->execute([$store_name, $existing_store['store_id']])) {
                    $message = showMessage('Store updated successfully!', 'success');
                    $existing_store['store_name'] = $store_name;
                } else {
                    $message = showMessage('Failed to update store. Please try again.', 'danger');
                }
            } catch (Exception $e) {
                $message = showMessage('Error: ' . $e->getMessage(), 'danger');
            }
        } else {
            // Check if store name already exists
            $check_stmt = $pdo->prepare("SELECT store_id FROM STORE WHERE store_name = ?");
            $check_stmt->execute([$store_name]);

            if ($check_stmt->fetch()) {
                $message = showMessage('Store name already exists! Please choose a different name.', 'danger');
            } else {
                // Create new store
                try {
                    $store_id = generateId('store_');
                    $stmt = $pdo->prepare("INSERT INTO STORE (store_id, seller_id, store_name) VALUES (?, ?, ?)");
                    if ($stmt->execute([$store_id, $seller_id, $store_name])) {
                        $message = showMessage('Store created successfully!', 'success');
                        $existing_store = ['store_id' => $store_id, 'store_name' => $store_name, 'seller_id' => $seller_id];
                    } else {
                        $message = showMessage('Failed to create store. Please try again.', 'danger');
                    }
                } catch (Exception $e) {
                    $message = showMessage('Error: ' . $e->getMessage(), 'danger');
                }
            }
        }
    }
}

// Get store products if store exists
$products = [];
if ($existing_store) {
    $stmt = $pdo->prepare("
        SELECT p.*, AVG(r.rating) as avg_rating, COUNT(r.rating) as review_count
        FROM PRODUCT p
        LEFT JOIN REVIEW r ON p.pid = r.product_id
        WHERE p.store_id = ?
        GROUP BY p.pid
        ORDER BY p.pid DESC
    ");
    $stmt->execute([$existing_store['store_id']]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="row">
    <div class="col-md-8">
        <?php if ($existing_store): ?>
            <div class="store-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1 text-white"><i class="bi bi-shop"></i> <?php echo htmlspecialchars($existing_store['store_name']); ?></h2>
                        <p class="mb-1 text-white"><i class="bi bi-person"></i> Seller: <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></p>
                        <p class="mb-0 text-white"><i class="bi bi-box-seam"></i> Total Products: <?php echo count($products); ?></p>
                    </div>
                    <div>
                        <a href="seller_dashboard.php" class="btn btn-light btn-lg shadow-sm">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-grid"></i> My Products</h4>
                <div>
                    <a href="add_product.php" class="btn btn-primary shadow-sm">
                        <i class="bi bi-plus-circle"></i> Add Product
                    </a>
                    <a href="seller_orders.php" class="btn btn-success shadow-sm">
                        <i class="bi bi-box-seam"></i> Manage Orders
                    </a>
                </div>
            </div>

            <?php if ($products): ?>
                <div class="row">
                    <?php foreach ($products as $product): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card product-card h-100">
                                <div class="row g-0 h-100">
                                    <div class="col-4">
                                        <img src="<?php echo displayImage($product['product_image']); ?>"
                                            class="img-fluid rounded-start h-100" style="object-fit: cover;"
                                            alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                                    </div>
                                    <div class="col-8">
                                        <div class="card-body p-3 d-flex flex-column h-100">
                                            <h6 class="card-title fw-bold"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                            <p class="card-text small text-muted"><?php echo truncateText($product['description'], 60); ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span
                                                    class="fw-bold text-primary fs-5"><?php echo formatPrice($product['price']); ?></span>
                                                <span
                                                    class="badge <?php echo $product['stock'] > 10 ? 'bg-success' : ($product['stock'] > 0 ? 'bg-warning' : 'bg-danger'); ?>">
                                                    <i class="bi bi-box"></i> <?php echo $product['stock']; ?>
                                                </span>
                                            </div>
                                            <div class="mt-2">
                                                <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                                                <small class="text-muted">(<?php echo $product['review_count']; ?> reviews)</small>
                                            </div>
                                            <div class="mt-auto pt-2 action-buttons">
                                                <a href="edit_product.php?pid=<?php echo $product['pid']; ?>"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <a href="product_detail.php?pid=<?php echo $product['pid']; ?>"
                                                    class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-eye"></i> View
                                                </a>
                                                <a href="seller_products.php?delete=<?php echo $product['pid']; ?>"
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Are you sure you want to delete this product? This action cannot be undone.')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center mt-3">
                    <a href="seller_products.php" class="btn btn-outline-primary btn-lg shadow-sm">
                        <i class="bi bi-grid-3x3-gap"></i> View All Products
                    </a>
                </div>
            <?php else: ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-box-seam display-1 text-muted mb-3"></i>
                        <h4>No Products Yet</h4>
                        <p class="text-muted">Start by adding your first product to your store!</p>
                        <a href="add_product.php" class="btn btn-primary btn-lg mt-2 shadow-sm">
                            <i class="bi bi-plus-circle"></i> Add Your First Product
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body text-center py-5">
                    <i class="bi bi-shop display-1 text-warning mb-3"></i>
                    <h4>Store Required</h4>
                    <p class="text-muted">You need to create a store before you can add products.</p>
                    <p>Please create your store using the form on the right.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <?php if ($existing_store): ?>
                        <i class="bi bi-pencil-square"></i> Update Store
                    <?php else: ?>
                        <i class="bi bi-shop-window"></i> Create Your Store
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <?php echo $message; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label for="store_name" class="form-label fw-bold">Store Name *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shop"></i></span>
                            <input type="text" class="form-control form-control-lg" id="store_name" name="store_name" required
                                maxlength="100"
                                value="<?php echo $existing_store ? htmlspecialchars($existing_store['store_name']) : ''; ?>"
                                placeholder="Enter your store name">
                        </div>
                        <div class="form-text">Choose a unique name that represents your brand</div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <?php if ($existing_store): ?>
                                <i class="bi bi-check2-circle"></i> Update Store
                            <?php else: ?>
                                <i class="bi bi-plus-circle"></i> Create Store
                            <?php endif; ?>
                        </button>
                    </div>
                </form>

                <?php if ($existing_store): ?>
                    <div class="mt-4 p-3 bg-light rounded-3 border">
                        <h6 class="fw-bold"><i class="bi bi-info-circle"></i> Store Information</h6>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><strong>Store ID:</strong></span>
                            <span class="badge bg-secondary"><?php echo $existing_store['store_id']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span><strong>Status:</strong></span>
                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Active</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($existing_store): ?>
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h6>
                </div>
                <div class="card-body p-4 quick-actions">
                    <div class="d-grid gap-3">
                        <a href="add_product.php" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Add New Product
                        </a>
                        <a href="seller_products.php" class="btn btn-info text-white">
                            <i class="bi bi-grid"></i> Manage Products
                        </a>
                        <a href="seller_orders.php" class="btn btn-primary">
                            <i class="bi bi-box-seam"></i> Manage Orders
                        </a>
                        <a href="seller_dashboard.php" class="btn btn-secondary">
                            <i class="bi bi-graph-up"></i> View Dashboard
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>