<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Create/Manage Store - ECommerce Store';
include 'header.php';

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
            <div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <div class="card-body">
                    <h2><i class="bi bi-shop"></i> <?php echo htmlspecialchars($existing_store['store_name']); ?></h2>
                    <p class="mb-1">Seller: <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></p>
                    <p class="mb-0">Total Products: <?php echo count($products); ?></p>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>My Products</h4>
                <div>
                    <a href="add_product.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Product
                    </a>
                    <a href="seller_orders.php" class="btn btn-success">
                        <i class="bi bi-box-seam"></i> Manage Orders
                    </a>
                </div>
            </div>

            <?php if ($products): ?>
                <div class="row">
                    <?php foreach ($products as $product): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="row g-0">
                                    <div class="col-4">
                                        <img src="<?php echo displayImage($product['product_image']); ?>"
                                            class="img-fluid rounded-start h-100" style="object-fit: cover;"
                                            alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                                    </div>
                                    <div class="col-8">
                                        <div class="card-body p-3">
                                            <h6 class="card-title"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                            <p class="card-text small"><?php echo truncateText($product['description'], 60); ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span
                                                    class="fw-bold text-primary"><?php echo formatPrice($product['price']); ?></span>
                                                <span
                                                    class="badge <?php echo $product['stock'] > 10 ? 'bg-success' : ($product['stock'] > 0 ? 'bg-warning' : 'bg-danger'); ?>">
                                                    Stock: <?php echo $product['stock']; ?>
                                                </span>
                                            </div>
                                            <div class="mt-2">
                                                <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                                                <small class="text-muted">(<?php echo $product['review_count']; ?>)</small>
                                            </div>
                                            <div class="mt-2">
                                                <a href="edit_product.php?pid=<?php echo $product['pid']; ?>"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <a href="product_detail.php?pid=<?php echo $product['pid']; ?>"
                                                    class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-eye"></i> View
                                                </a>
                                                <a href="delete_product.php?pid=<?php echo $product['pid']; ?>"
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Are you sure you want to delete this product?')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="bi bi-box-seam display-1 text-muted"></i>
                    <h5 class="mt-3">No Products Yet</h5>
                    <p>Start by adding your first product to your store!</p>
                    <a href="add_product.php" class="btn btn-primary">Add Product</a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-warning">
                <h5><i class="bi bi-exclamation-triangle"></i> Store Required</h5>
                <p>You need to create a store before you can add products. Please create your store using the form on the
                    right.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><?php echo $existing_store ? 'Update Store' : 'Create Store'; ?></h5>
            </div>
            <div class="card-body">
                <?php echo $message; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label for="store_name" class="form-label">Store Name *</label>
                        <input type="text" class="form-control" id="store_name" name="store_name" required
                            maxlength="100"
                            value="<?php echo $existing_store ? htmlspecialchars($existing_store['store_name']) : ''; ?>"
                            placeholder="Enter your store name">
                        <div class="form-text">Choose a unique name for your store</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $existing_store ? '<i class="bi bi-pencil"></i> Update Store' : '<i class="bi bi-plus-circle"></i> Create Store'; ?>
                        </button>
                    </div>
                </form>

                <?php if ($existing_store): ?>
                    <div class="mt-3 p-3 bg-light rounded">
                        <h6>Store Information</h6>
                        <p class="mb-1"><strong>Store ID:</strong> <?php echo $existing_store['store_id']; ?></p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge bg-success">Active</span></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($existing_store): ?>
            <div class="card mt-3">
                <div class="card-header">
                    <h6>Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="add_product.php" class="btn btn-success btn-sm">
                            <i class="bi bi-plus-circle"></i> Add Product
                        </a>
                        <a href="seller_orders.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-box-seam"></i> Manage Orders
                        </a>
                        <a href="seller_dashboard.php" class="btn btn-secondary btn-sm">
                            <i class="bi bi-graph-up"></i> View Dashboard
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>