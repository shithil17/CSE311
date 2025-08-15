<?php
require_once 'config.php';
require_once 'functions.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
$message = '';

// Handle store approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_store']) && isset($_POST['store_id'])) {
        $store_id = $_POST['store_id'];
        try {
            $stmt = $pdo->prepare("UPDATE STORE SET is_approved = TRUE, approved_by = ? WHERE store_id = ?");
            $stmt->execute([$_SESSION['user_id'], $store_id]);
            $message = showMessage('Store approved successfully!', 'success');
        } catch (Exception $e) {
            $message = showMessage('Error approving store: ' . $e->getMessage(), 'danger');
        }
    } elseif (isset($_POST['reject_store']) && isset($_POST['store_id'])) {
        $store_id = $_POST['store_id'];
        try {
            $stmt = $pdo->prepare("UPDATE STORE SET is_approved = FALSE, approved_by = NULL WHERE store_id = ?");
            $stmt->execute([$store_id]);
            $message = showMessage('Store approval revoked!', 'warning');
        } catch (Exception $e) {
            $message = showMessage('Error rejecting store: ' . $e->getMessage(), 'danger');
        }
    }
}

// Get all stores with seller information
$stmt = $pdo->prepare("
    SELECT s.store_id, s.store_name, s.seller_id, s.is_approved, s.approved_by,
           u.first_name, u.last_name, u.email, sel.company_name,
           admin_u.first_name as approved_by_name,
           COUNT(DISTINCT p.pid) as product_count,
           COUNT(DISTINCT o.order_id) as order_count
    FROM STORE s
    JOIN SELLER sel ON s.seller_id = sel.user_id
    JOIN USERS u ON sel.user_id = u.user_id
    LEFT JOIN ADMIN a ON s.approved_by = a.user_id
    LEFT JOIN USERS admin_u ON a.user_id = admin_u.user_id
    LEFT JOIN PRODUCT p ON s.store_id = p.store_id
    LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
    LEFT JOIN `ORDER` o ON oi.order_id = o.order_id AND o.status != 'incart'
    GROUP BY s.store_id, s.store_name, s.seller_id, s.is_approved, s.approved_by, u.first_name, u.last_name, u.email, sel.company_name, admin_u.first_name
    ORDER BY s.store_name ASC
");
$stmt->execute();
$stores = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get detailed store information for modals
$storeDetails = [];
$storeProducts = [];

foreach ($stores as $store) {
    // Get store details with additional info
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.country, u.city, 
               sel.company_name, admin_u.first_name as approved_by_name
        FROM STORE s
        JOIN SELLER sel ON s.seller_id = sel.user_id
        JOIN USERS u ON sel.user_id = u.user_id
        LEFT JOIN ADMIN a ON s.approved_by = a.user_id
        LEFT JOIN USERS admin_u ON a.user_id = admin_u.user_id
        WHERE s.store_id = ?
    ");
    $stmt->execute([$store['store_id']]);
    $storeDetails[$store['store_id']] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get products for this store
    $stmt = $pdo->prepare("
        SELECT p.pid, p.p_name, p.description, p.price, p.stock, p.product_image,
               COUNT(DISTINCT oi.order_id) as sales_count
        FROM PRODUCT p
        LEFT JOIN ORDER_ITEM oi ON p.pid = oi.pid
        LEFT JOIN `ORDER` o ON oi.order_id = o.order_id AND o.status != 'incart'
        WHERE p.store_id = ?
        GROUP BY p.pid, p.p_name, p.description, p.price, p.stock, p.product_image
        ORDER BY p.p_name ASC
    ");
    $stmt->execute([$store['store_id']]);
    $storeProducts[$store['store_id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = 'Manage Stores - ECommerce Store';
include 'header.php';
?>

<link rel="stylesheet" href="css/admin_dashboard.css">

<div class="container-fluid px-4">
    <div class="row">
        <!-- Modern Sidebar -->
        <div class="col-md-3 col-lg-2">
            <div class="admin-sidebar">
                <div class="card-header text-white">
                    <h6 class="mb-0"><i class="bi bi-gear-fill me-2"></i>Admin Panel</h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="admin_dashboard.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    
                    <?php if (isSuperAdmin()): ?>
                        <a href="add_admin.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-person-plus-fill me-2"></i>Add Admin
                        </a>
                        <a href="manage_admins.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-shield-lock me-2"></i>Manage Admins
                        </a>
                    <?php endif; ?>
                    
                    <a href="manage_sellers.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-shop me-2"></i>Manage Sellers
                    </a>
                    <a href="manage_stores.php" class="list-group-item list-group-item-action active">
                        <i class="bi bi-building me-2"></i>Manage Stores
                    </a>
                    <a href="manage_warehouses.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-truck me-2"></i>Manage Warehouses
                    </a>
                    
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-building me-2" style="color: var(--admin-gradient-secondary);"></i>Manage Stores</h2>
                    <p class="text-muted mb-0">Monitor and manage online stores and their activities</p>
                </div>
            </div>

            <?php echo $message; ?>

            <div class="admin-modern-card">
                <div class="admin-card-header-modern d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-building me-2" style="color: #7c3aed;"></i>Stores (<?php echo count($stores); ?>)</h5>
                    <small class="text-muted">Active Online Stores</small>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($stores)): ?>
                        <div class="admin-empty-state">
                            <div class="admin-empty-state-icon">
                                <i class="bi bi-building"></i>
                            </div>
                            <h4 class="text-muted mt-3">No Stores Found</h4>
                            <p class="text-muted">Stores will appear here when sellers create them.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Store</th>
                                        <th>Store Name</th>
                                        <th>Owner</th>
                                        <th>Company</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Products</th>
                                        <th>Orders</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stores as $store): ?>
                                        <tr class="admin-user-row">
                                            <td>
                                                <div class="admin-avatar-circle" style="background: var(--admin-gradient-secondary);">
                                                    <i class="bi bi-shop"></i>
                                                </div>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($store['store_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($store['store_id']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($store['first_name'] . ' ' . $store['last_name']); ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($store['company_name'] ?: 'Not specified'); ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($store['email']); ?>
                                            </td>
                                            <td>
                                                <?php if ($store['is_approved']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>Approved
                                                    </span>
                                                    <?php if ($store['approved_by_name']): ?>
                                                        <br><small class="text-muted">by <?php echo htmlspecialchars($store['approved_by_name']); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="bi bi-clock me-1"></i>Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info rounded-pill"><?php echo $store['product_count']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success rounded-pill"><?php echo $store['order_count']; ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Store" 
                                                            style="border-top-right-radius:0;border-bottom-right-radius:0;"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#storeModal<?php echo $store['store_id']; ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <?php if (!$store['is_approved']): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="store_id" value="<?php echo $store['store_id']; ?>">
                                                            <button type="submit" name="approve_store" class="btn btn-sm btn-outline-success" title="Approve Store" style="border-radius:0;">
                                                                <i class="bi bi-check-circle"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="store_id" value="<?php echo $store['store_id']; ?>">
                                                            <button type="submit" name="reject_store" class="btn btn-sm btn-outline-danger" title="Revoke Approval" style="border-radius:0;">
                                                                <i class="bi bi-x-circle"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <button type="button" class="btn btn-sm btn-outline-primary" title="View Products" 
                                                            style="border-top-left-radius:0;border-bottom-left-radius:0;"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#productsModal<?php echo $store['store_id']; ?>">
                                                        <i class="bi bi-box-seam"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Store Details Modals -->
<?php foreach ($stores as $store): ?>
    <?php $details = $storeDetails[$store['store_id']]; ?>
    <div class="modal fade" id="storeModal<?php echo $store['store_id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header text-white" style="background: var(--admin-gradient-secondary);">
                    <h5 class="modal-title">
                        <i class="bi bi-shop me-2"></i>Store Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <div class="card border-light">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="bi bi-shop me-2"></i>Store Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Store ID:</strong> <code><?php echo htmlspecialchars($details['store_id']); ?></code></p>
                                            <p><strong>Store Name:</strong> <?php echo htmlspecialchars($details['store_name']); ?></p>
                                            <p><strong>Status:</strong> 
                                                <?php if ($details['is_approved']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>Approved
                                                    </span>
                                                    <?php if ($details['approved_by_name']): ?>
                                                        <br><small class="text-muted">by <?php echo htmlspecialchars($details['approved_by_name']); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="bi bi-clock me-1"></i>Pending Approval
                                                    </span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Products:</strong> <span class="badge bg-info rounded-pill"><?php echo $store['product_count']; ?></span></p>
                                            <p><strong>Orders:</strong> <span class="badge bg-success rounded-pill"><?php echo $store['order_count']; ?></span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-12">
                            <div class="card border-light">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="bi bi-person me-2"></i>Owner Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Owner:</strong> <?php echo htmlspecialchars($details['first_name'] . ' ' . $details['last_name']); ?></p>
                                            <p><strong>Company:</strong> <?php echo htmlspecialchars($details['company_name'] ?: 'Not specified'); ?></p>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($details['email']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Phone:</strong> <?php echo $details['phone'] ? htmlspecialchars($details['phone']) : 'Not provided'; ?></p>
                                            <p><strong>Location:</strong> 
                                                <?php if ($details['city'] || $details['country']): ?>
                                                    <?php echo htmlspecialchars(trim($details['city'] . ', ' . $details['country'], ', ')); ?>
                                                <?php else: ?>
                                                    Not provided
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Store Products Modals -->
<?php foreach ($stores as $store): ?>
    <?php $products = $storeProducts[$store['store_id']]; ?>
    <div class="modal fade" id="productsModal<?php echo $store['store_id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header text-white" style="background: var(--admin-gradient-primary);">
                    <h5 class="modal-title">
                        <i class="bi bi-box-seam me-2"></i>Products - <?php echo htmlspecialchars($store['store_name']); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if (empty($products)): ?>
                        <div class="text-center py-4">
                            <div class="admin-empty-state-icon mb-3" style="font-size: 3rem; color: #6c757d;">
                                <i class="bi bi-box"></i>
                            </div>
                            <h5 class="text-muted">No Products Found</h5>
                            <p class="text-muted">This store hasn't added any products yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Product Name</th>
                                        <th>Description</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Sales</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if ($product['product_image']): ?>
                                                    <img src="<?php echo displayImage($product['product_image']); ?>" 
                                                         alt="Product" class="rounded" 
                                                         style="width: 50px; height: 50px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                                         style="width: 50px; height: 50px;">
                                                        <i class="bi bi-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($product['p_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($product['pid']); ?></small>
                                            </td>
                                            <td>
                                                <?php if ($product['description']): ?>
                                                    <?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">No description</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">$<?php echo number_format($product['price'], 2); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($product['stock'] > 0): ?>
                                                    <span class="badge bg-success"><?php echo $product['stock']; ?> in stock</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Out of stock</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info rounded-pill"><?php echo $product['sales_count']; ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include 'footer.php'; ?>
