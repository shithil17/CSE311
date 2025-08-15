<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('index.php');
}

$page_title = 'Create/Manage Store - ECommerce Store';
include 'header.php';
?>

<link rel="stylesheet" href="css/create_store.css">

<?php

$pdo = getDBConnection();
$seller_id = $_SESSION['user_id'];

// Check if seller already has a store
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name as approved_by_name 
    FROM STORE s 
    LEFT JOIN ADMIN a ON s.approved_by = a.user_id
    LEFT JOIN USERS u ON a.user_id = u.user_id
    WHERE s.seller_id = ?
");
$stmt->execute([$seller_id]);
$existing_store = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';

// Get approved warehouses
$approved_warehouses_stmt = $pdo->prepare("
    SELECT warehouse_id, phone, country, city, postal_code, area 
    FROM WAREHOUSES 
    WHERE is_approved = TRUE 
    ORDER BY country, city, area
");
$approved_warehouses_stmt->execute();
$approved_warehouses = $approved_warehouses_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current store warehouses if store exists
$store_warehouses = [];
if ($existing_store) {
    $store_warehouses_stmt = $pdo->prepare("
        SELECT w.warehouse_id, w.phone, w.country, w.city, w.postal_code, w.area
        FROM STORE_WAREHOUSE sw
        JOIN WAREHOUSES w ON sw.warehouse_id = w.warehouse_id
        WHERE sw.store_id = ? AND w.is_approved = TRUE
        ORDER BY w.country, w.city, w.area
    ");
    $store_warehouses_stmt->execute([$existing_store['store_id']]);
    $store_warehouses = $store_warehouses_stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'manage_warehouses' && $existing_store) {
        // Handle warehouse assignment/removal
        $selected_warehouses = $_POST['warehouses'] ?? [];
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Remove all current warehouse associations
            $delete_stmt = $pdo->prepare("DELETE FROM STORE_WAREHOUSE WHERE store_id = ?");
            $delete_stmt->execute([$existing_store['store_id']]);
            
            // Add selected warehouses
            if (!empty($selected_warehouses)) {
                $insert_stmt = $pdo->prepare("INSERT INTO STORE_WAREHOUSE (store_id, warehouse_id) VALUES (?, ?)");
                foreach ($selected_warehouses as $warehouse_id) {
                    $insert_stmt->execute([$existing_store['store_id'], $warehouse_id]);
                }
            }
            
            $pdo->commit();
            $message = showMessage('Warehouse associations updated successfully!', 'success');
            
            // Refresh store warehouses
            $store_warehouses_stmt->execute([$existing_store['store_id']]);
            $store_warehouses = $store_warehouses_stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = showMessage('Error updating warehouses: ' . $e->getMessage(), 'danger');
        }
    } else {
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

<div class="container-fluid">
    <?php if ($existing_store && !$existing_store['is_approved']): ?>
        <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-3 fs-4"></i>
                <div>
                    <strong>Store Pending Approval</strong><br>
                    Your store "<?php echo htmlspecialchars($existing_store['store_name']); ?>" is waiting for admin approval. 
                    You cannot add products until your store is approved by an administrator.
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-lg-8">
            <?php if ($existing_store): ?>
                <div class="store-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div class="mb-3 mb-md-0">
                            <h2 class="mb-2 text-white fw-bold">
                                <i class="bi bi-shop me-2"></i><?php echo htmlspecialchars($existing_store['store_name']); ?>
                            </h2>
                            <div class="d-flex flex-wrap gap-3">
                                <span class="badge">
                                    <i class="bi bi-person me-1"></i><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?>
                                </span>
                                <span class="badge">
                                    <i class="bi bi-box-seam me-1"></i><?php echo count($products); ?> Products
                                </span>
                                <span class="badge">
                                    <i class="bi bi-house-gear me-1"></i><?php echo count($store_warehouses); ?> Warehouses
                                </span>
                                <?php if ($existing_store['is_approved']): ?>
                                    <span class="badge" style="background-color: #28a745;">
                                        <i class="bi bi-check-circle me-1"></i>Store Approved
                                    </span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: #ffc107; color: #000;">
                                        <i class="bi bi-clock me-1"></i>Pending Approval
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <a href="seller_dashboard.php" class="btn btn-light btn-modern">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </div>
                    </div>
                </div>

                <div class="section-header">
                    <h4><i class="bi bi-grid me-2"></i>My Products</h4>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php if ($existing_store['is_approved']): ?>
                            <a href="add_product.php" class="btn btn-gradient-primary btn-modern">
                                <i class="bi bi-plus-circle me-2"></i>Add Product
                            </a>
                        <?php else: ?>
                            <button class="btn btn-gradient-primary btn-modern" disabled title="Store must be approved to add products">
                                <i class="bi bi-plus-circle me-2"></i>Add Product
                            </button>
                        <?php endif; ?>
                        <a href="seller_orders.php" class="btn btn-gradient-success btn-modern">
                            <i class="bi bi-box-seam me-2"></i>Orders
                        </a>
                    </div>
                </div>

                <?php if ($products): ?>
                    <div class="row g-4">
                        <?php foreach ($products as $product): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="product-card">
                                    <div class="position-relative">
                                        <img src="<?php echo displayImage($product['product_image']); ?>"
                                            class="product-image w-100"
                                            alt="<?php echo htmlspecialchars($product['p_name']); ?>">
                                        <div class="position-absolute top-0 end-0 m-2">
                                            <span class="badge badge-modern badge-gradient-<?php echo $product['stock'] > 10 ? 'success' : ($product['stock'] > 0 ? 'warning' : 'danger'); ?>">
                                                <i class="bi bi-box me-1"></i><?php echo $product['stock']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                        <p class="card-text small text-muted mb-3"><?php echo truncateText($product['description'], 60); ?></p>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="fw-bold text-primary fs-5"><?php echo formatPrice($product['price']); ?></span>
                                            <div class="text-end">
                                                <?php echo renderStars($product['avg_rating'] ?: 0); ?>
                                                <div class="small text-muted">(<?php echo $product['review_count']; ?> reviews)</div>
                                            </div>
                                        </div>
                                        
                                        <div class="action-buttons">
                                            <a href="edit_product.php?pid=<?php echo $product['pid']; ?>"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </a>
                                            <a href="product_detail.php?pid=<?php echo $product['pid']; ?>"
                                                class="btn btn-sm btn-outline-info">
                                                <i class="bi bi-eye me-1"></i>View
                                            </a>
                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="confirmDeleteProduct('<?php echo $product['pid']; ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="seller_products.php" class="btn btn-outline-primary btn-modern btn-lg">
                            <i class="bi bi-grid-3x3-gap me-2"></i>View All Products
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Warehouse Information Section -->
                <?php if (!empty($store_warehouses)): ?>
                <div class="section-header mt-5 mb-4">
                    <h4 style="color: #212529;"><i class="bi bi-house-gear me-2"></i>Associated Warehouses</h4>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge badge-modern same-size-badge bg-success">
                            <?php echo count($store_warehouses); ?> Active
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#warehouseManagementModal">
                            <i class="bi bi-gear me-1"></i>Manage
                        </button>
                    </div>
                </div>
                
                <div class="row g-4 mb-5">
                    <?php foreach ($store_warehouses as $warehouse): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="warehouse-info-card p-4 bg-white shadow-sm border h-100" style="border-radius: 16px;">
                                <!-- Header Section -->
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="warehouse-icon me-3">
                                            <i class="bi bi-buildings text-primary" style="font-size: 1.5rem;"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0" style="color: #212529;"><?php echo htmlspecialchars($warehouse['area'] ?: 'Warehouse'); ?></h6>
                                        </div>
                                    </div>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>Active
                                    </span>
                                </div>
                                
                                <!-- Details Section -->
                                <div class="warehouse-details">
                                    <div class="detail-row d-flex align-items-start mb-3">
                                        <div class="detail-icon">
                                            <i class="bi bi-geo-alt text-primary me-3" style="font-size: 1.1rem; margin-top: 2px;"></i>
                                        </div>
                                        <div class="detail-content flex-grow-1">
                                            <div class="fw-medium text-dark mb-1">Location</div>
                                            <div class="text-muted small">
                                                <?php echo htmlspecialchars($warehouse['city'] . ', ' . $warehouse['country']); ?>
                                                <?php if ($warehouse['postal_code']): ?>
                                                    <br><span class="text-primary"><?php echo htmlspecialchars($warehouse['postal_code']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($warehouse['phone']): ?>
                                        <div class="detail-row d-flex align-items-start">
                                            <div class="detail-icon">
                                                <i class="bi bi-telephone text-primary me-3" style="font-size: 1.1rem; margin-top: 2px;"></i>
                                            </div>
                                            <div class="detail-content flex-grow-1">
                                                <div class="fw-medium text-dark mb-1">Contact</div>
                                                <div class="text-muted small">
                                                    <a href="tel:<?php echo htmlspecialchars($warehouse['phone']); ?>" class="text-decoration-none text-primary">
                                                        <?php echo htmlspecialchars($warehouse['phone']); ?>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <div class="section-header mt-5 mb-4">
                        <h4 style="color: #212529;"><i class="bi bi-house-gear me-2"></i>Warehouse Management</h4>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#warehouseManagementModal">
                            <i class="bi bi-plus-circle me-2"></i>Add Warehouses
                        </button>
                    </div>
                    
                    <div class="alert alert-info mb-5" style="border-radius: 12px;">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-info-circle me-3"></i>
                            <div>
                                <strong>No Warehouses Associated</strong><br>
                                Associate your store with approved warehouses to manage inventory and shipping locations. 
                                Click "Add Warehouses" to get started.
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($products): ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <?php if ($existing_store['is_approved']): ?>
                            <h4 class="fw-bold mb-3">No Products Yet</h4>
                            <p class="text-muted mb-4">Start building your store by adding your first product!</p>
                            <a href="add_product.php" class="btn btn-gradient-primary btn-modern btn-lg">
                                <i class="bi bi-plus-circle me-2"></i>Add Your First Product
                            </a>
                        <?php else: ?>
                            <h4 class="fw-bold mb-3">Store Pending Approval</h4>
                            <p class="text-muted mb-4">Your store is waiting for admin approval. You'll be able to add products once it's approved.</p>
                            <div class="alert alert-warning">
                                <i class="bi bi-clock me-2"></i>
                                <strong>Status:</strong> Pending approval by admin
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">
                        <i class="bi bi-shop"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Store Required</h4>
                    <p class="text-muted mb-4">Create your store to start selling products online.</p>
                    <p class="text-muted">Use the form on the right to get started!</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="modern-card mb-4">
                <div class="modern-card-header">
                    <h5 class="mb-0 fw-bold">
                        <?php if ($existing_store): ?>
                            <i class="bi bi-pencil-square me-2"></i>Update Store
                        <?php else: ?>
                            <i class="bi bi-shop-window me-2"></i>Create Your Store
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="p-4">
                    <?php echo $message; ?>

                    <form method="POST">
                        <div class="mb-4">
                            <label for="store_name" class="form-label fw-bold mb-3">Store Name *</label>
                            <div class="input-group input-group-modern">
                                <span class="input-group-text">
                                    <i class="bi bi-shop"></i>
                                </span>
                                <input type="text" class="form-control form-modern" id="store_name" name="store_name" required
                                    maxlength="100"
                                    value="<?php echo $existing_store ? htmlspecialchars($existing_store['store_name']) : ''; ?>"
                                    placeholder="Enter your store name">
                            </div>
                            <div class="form-text mt-2">Choose a unique name that represents your brand</div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-gradient-primary btn-modern btn-lg">
                                <?php if ($existing_store): ?>
                                    <i class="bi bi-check2-circle me-2"></i>Update Store
                                <?php else: ?>
                                    <i class="bi bi-plus-circle me-2"></i>Create Store
                                <?php endif; ?>
                            </button>
                        </div>
                    </form>

                    <?php if ($existing_store): ?>
                        <div class="info-box mt-4">
                            <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Store Information</h6>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-medium">Store ID:</span>
                                <span class="badge badge-modern bg-secondary"><?php echo $existing_store['store_id']; ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-medium">Status:</span>
                                <?php if ($existing_store['is_approved']): ?>
                                    <span class="badge badge-modern badge-gradient-success">
                                        <i class="bi bi-check-circle me-1"></i>Approved
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-modern" style="background-color: #ffc107; color: #000;">
                                        <i class="bi bi-clock me-1"></i>Pending Approval
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if ($existing_store['is_approved'] && $existing_store['approved_by_name']): ?>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-medium">Approved by:</span>
                                    <span class="text-muted small"><?php echo htmlspecialchars($existing_store['approved_by_name']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($existing_store): ?>
                <div class="modern-card">
                    <div class="modern-card-header" style="background: var(--gradient-dark);">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-lightning me-2"></i>Quick Actions</h6>
                    </div>
                    <div class="quick-actions">
                        <div class="d-grid gap-3">
                            <?php if ($existing_store['is_approved']): ?>
                                <a href="add_product.php" class="btn btn-gradient-success">
                                    <i class="bi bi-plus-circle me-2"></i>Add New Product
                                </a>
                                <a href="seller_products.php" class="btn btn-gradient-primary">
                                    <i class="bi bi-grid me-2"></i>Manage Products
                                </a>
                            <?php else: ?>
                                <button class="btn btn-gradient-success" disabled title="Store must be approved first">
                                    <i class="bi bi-plus-circle me-2"></i>Add New Product
                                </button>
                                <button class="btn btn-gradient-primary" disabled title="Store must be approved first">
                                    <i class="bi bi-grid me-2"></i>Manage Products
                                </button>
                            <?php endif; ?>
                            <a href="seller_orders.php" class="btn btn-gradient-warning">
                                <i class="bi bi-box-seam me-2"></i>Manage Orders
                            </a>
                            <a href="seller_dashboard.php" class="btn btn-gradient-secondary">
                                <i class="bi bi-graph-up me-2"></i>View Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Warehouse Management Modal -->
<?php if ($existing_store): ?>
<div class="modal fade" id="warehouseManagementModal" tabindex="-1" aria-labelledby="warehouseManagementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 16px 16px 0 0;">
                <h5 class="modal-title text-white fw-bold" id="warehouseManagementModalLabel">
                    <i class="bi bi-house-gear me-2"></i>Warehouse Management
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <?php if (empty($approved_warehouses)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-house-gear text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 mb-2">No Approved Warehouses Available</h5>
                        <p class="text-muted">Contact your admin to approve warehouses before you can associate them with your store.</p>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="manage_warehouses">
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold mb-3">
                                <i class="bi bi-geo-alt me-2 text-primary"></i>Select Warehouses to Associate
                            </label>
                            <p class="text-muted small mb-3">Choose which approved warehouses you want to associate with your store for inventory management and shipping.</p>
                            
                            <div class="warehouse-list" style="max-height: 400px; overflow-y: auto;">
                                <?php foreach ($approved_warehouses as $warehouse): ?>
                                    <?php 
                                    $is_selected = false;
                                    foreach ($store_warehouses as $sw) {
                                        if ($sw['warehouse_id'] == $warehouse['warehouse_id']) {
                                            $is_selected = true;
                                            break;
                                        }
                                    }
                                    ?>
                                    <div class="warehouse-item p-3 mb-3 border" style="border-radius: 12px;">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="warehouses[]" 
                                                   value="<?php echo $warehouse['warehouse_id']; ?>"
                                                   id="warehouse_<?php echo $warehouse['warehouse_id']; ?>"
                                                   <?php echo $is_selected ? 'checked' : ''; ?>>
                                            <label class="form-check-label w-100" for="warehouse_<?php echo $warehouse['warehouse_id']; ?>">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <div class="fw-bold text-primary mb-1">
                                                            <i class="bi bi-house-gear me-2"></i>
                                                            <?php echo htmlspecialchars($warehouse['area'] ?: 'Warehouse'); ?>
                                                        </div>
                                                        <div class="text-muted small">
                                                            <i class="bi bi-geo-alt me-1"></i>
                                                            <?php echo htmlspecialchars($warehouse['city'] . ', ' . $warehouse['country']); ?>
                                                            <?php if ($warehouse['postal_code']): ?>
                                                                (<?php echo htmlspecialchars($warehouse['postal_code']); ?>)
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($warehouse['phone']): ?>
                                                            <div class="text-muted small mt-1">
                                                                <i class="bi bi-telephone me-1"></i>
                                                                <?php echo htmlspecialchars($warehouse['phone']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="badge bg-success ms-3">
                                                        <i class="bi bi-check-circle me-1"></i>Approved
                                                    </span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-circle me-2"></i>Cancel
                            </button>
                            <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">
                                <i class="bi bi-check2-circle me-2"></i>Update Warehouse Associations
                            </button>
                        </div>
                    </form>
                    
                    <?php if (!empty($store_warehouses)): ?>
                        <hr class="my-4">
                        <div>
                            <h6 class="fw-bold mb-3 text-success">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                Currently Associated Warehouses (<?php echo count($store_warehouses); ?>)
                            </h6>
                            <div class="row g-2">
                                <?php foreach ($store_warehouses as $warehouse): ?>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center p-3 bg-light" style="border-radius: 8px;">
                                            <i class="bi bi-house-gear text-primary me-2"></i>
                                            <div class="flex-grow-1">
                                                <div class="fw-medium"><?php echo htmlspecialchars($warehouse['area'] ?: 'Warehouse'); ?></div>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($warehouse['city'] . ', ' . $warehouse['country']); ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check me-1"></i>Active
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

</div>

<?php include 'footer.php'; ?>