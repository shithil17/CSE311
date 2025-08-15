<?php
require_once 'config.php';
require_once 'functions.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

// Get dashboard statistics
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) FROM USERS");
$stats['total_users'] = $stmt->fetchColumn();

// Total customers
$stmt = $pdo->query("SELECT COUNT(*) FROM CUSTOMER");
$stats['total_customers'] = $stmt->fetchColumn();

// Total sellers
$stmt = $pdo->query("SELECT COUNT(*) FROM SELLER");
$stats['total_sellers'] = $stmt->fetchColumn();

// Total admins (only for super admins)
if (isSuperAdmin()) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM ADMIN");
    $stats['total_admins'] = $stmt->fetchColumn();
}

// Total products (only for super admins)
if (isSuperAdmin()) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM PRODUCT");
    $stats['total_products'] = $stmt->fetchColumn();
}

// Total stores (for both admin levels)
$stmt = $pdo->query("SELECT COUNT(*) FROM STORE");
$stats['total_stores'] = $stmt->fetchColumn();

// Total warehouses (for both admin levels)
$stmt = $pdo->query("SELECT COUNT(*) FROM WAREHOUSES");
$stats['total_warehouses'] = $stmt->fetchColumn();

// Recent activity - latest users registered
$stmt = $pdo->prepare("
    SELECT u.user_id, u.first_name, u.last_name, u.email, u.country, u.city,
           CASE 
               WHEN c.user_id IS NOT NULL THEN 'Customer'
               WHEN s.user_id IS NOT NULL THEN 'Seller'
               WHEN a.user_id IS NOT NULL THEN CONCAT(UPPER(SUBSTRING(a.admin_level, 1, 1)), SUBSTRING(a.admin_level, 2))
               ELSE 'Unknown'
           END as user_type,
           GREATEST(COALESCE(c.user_id, ''), COALESCE(s.user_id, ''), COALESCE(a.user_id, '')) as created_date
    FROM USERS u
    LEFT JOIN CUSTOMER c ON u.user_id = c.user_id
    LEFT JOIN SELLER s ON u.user_id = s.user_id
    LEFT JOIN ADMIN a ON u.user_id = a.user_id
    ORDER BY u.user_id DESC
    LIMIT 8
");
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent stores (for admins who can manage stores)
$stmt = $pdo->prepare("
    SELECT s.store_id, s.store_name, u.first_name, u.last_name, u.email,
           COUNT(p.pid) as product_count
    FROM STORE s
    JOIN SELLER sel ON s.seller_id = sel.user_id
    JOIN USERS u ON sel.user_id = u.user_id
    LEFT JOIN PRODUCT p ON s.store_id = p.store_id
    GROUP BY s.store_id, s.store_name, u.first_name, u.last_name, u.email
    ORDER BY s.store_id DESC
    LIMIT 5
");
$stmt->execute();
$recent_stores = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Admin Dashboard - ECommerce Store';
include 'header.php';
?>

<link rel="stylesheet" href="css/admin_dashboard.css">

<div class="container-fluid px-4">
    <!-- Modern Dashboard Header -->
    <div class="admin-dashboard-header">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2><i class="bi bi-shield-lock me-3"></i>Admin Control Panel</h2>
                <p class="mb-0 opacity-90 fs-5">Welcome back, <?php echo $_SESSION['first_name']; ?>! 
                    <?php if (isSuperAdmin()): ?>
                        Manage system users, products, and administrators
                    <?php else: ?>
                        Manage sellers, stores, and warehouses
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <div class="d-flex justify-content-lg-end justify-content-start gap-2">
                    <?php if (isSuperAdmin()): ?>
                        <span class="admin-badge-super badge px-3 py-2 fs-6">
                            <i class="bi bi-shield-lock-fill me-1"></i>Super Admin
                        </span>
                    <?php else: ?>
                        <span class="admin-badge-normal badge px-3 py-2 fs-6">
                            <i class="bi bi-shield-fill me-1"></i>Admin
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Modern Sidebar -->
        <div class="col-md-3 col-lg-2">
            <div class="admin-sidebar">
                <div class="card-header text-white">
                    <h6 class="mb-0"><i class="bi bi-gear-fill me-2"></i>Admin Panel</h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="admin_dashboard.php" class="list-group-item list-group-item-action active">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    
                    <?php if (isSuperAdmin()): ?>
                        <!-- Super Admin Only -->
                        <a href="manage_users.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-people me-2"></i>Manage Users
                        </a>
                        <a href="manage_products.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-box-seam me-2"></i>Manage Products
                        </a>
                        <a href="add_admin.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-person-plus-fill me-2"></i>Add Admin
                        </a>
                        <a href="manage_admins.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-shield-lock me-2"></i>Manage Admins
                        </a>
                    <?php endif; ?>
                    
                    <!-- Both Admin Levels -->
                    <a href="manage_sellers.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-shop me-2"></i>Manage Sellers
                    </a>
                    <a href="manage_stores.php" class="list-group-item list-group-item-action">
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
            <!-- Modern Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-users">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Total Users</h6>
                                <p class="text-muted small mb-0">All registered users</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-primary);">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #dc2626;"><?php echo number_format($stats['total_users']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-primary); width: 100%;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-customers">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Customers</h6>
                                <p class="text-muted small mb-0">Registered customers</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-success);">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #059669;"><?php echo number_format($stats['total_customers']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-success); width: <?php echo ($stats['total_users'] > 0) ? ($stats['total_customers'] / $stats['total_users']) * 100 : 0; ?>%;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-sellers">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Sellers</h6>
                                <p class="text-muted small mb-0">Active sellers</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-warning);">
                                <i class="bi bi-shop"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #d97706;"><?php echo number_format($stats['total_sellers']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-warning); width: <?php echo ($stats['total_users'] > 0) ? ($stats['total_sellers'] / $stats['total_users']) * 100 : 0; ?>%;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-stores">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Active Stores</h6>
                                <p class="text-muted small mb-0">Online stores</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-secondary);">
                                <i class="bi bi-building"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #7c3aed;"><?php echo number_format($stats['total_stores']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-secondary); width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Statistics for Super Admin -->
            <?php if (isSuperAdmin()): ?>
            <div class="row g-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-products">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Total Products</h6>
                                <p class="text-muted small mb-0">Products in system</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-info);">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #0ea5e9;"><?php echo number_format($stats['total_products']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-info); width: 100%;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-admins">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Admin Users</h6>
                                <p class="text-muted small mb-0">System administrators</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-danger);">
                                <i class="bi bi-shield-lock-fill"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #dc2626;"><?php echo number_format($stats['total_admins']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-danger); width: 100%;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-warehouses">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Warehouses</h6>
                                <p class="text-muted small mb-0">Storage facilities</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-success);">
                                <i class="bi bi-truck"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #059669;"><?php echo number_format($stats['total_warehouses']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-success); width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="row g-4 mb-4">
                <div class="col-lg-6 col-md-6">
                    <div class="admin-modern-stat-card admin-stat-warehouses">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-1">Warehouses</h6>
                                <p class="text-muted small mb-0">Storage facilities</p>
                            </div>
                            <div class="admin-stat-icon" style="background: var(--admin-gradient-success);">
                                <i class="bi bi-truck"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold mb-3" style="color: #059669;"><?php echo number_format($stats['total_warehouses']); ?></h2>
                        <div class="admin-progress-modern">
                            <div class="progress-bar" style="background: var(--admin-gradient-success); width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Recent Users -->
                <div class="col-lg-6">
                    <div class="admin-modern-card">
                        <div class="admin-card-header-modern">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold mb-0">
                                    <i class="bi bi-person-plus me-2 text-primary"></i>Recent Users
                                </h6>
                                <?php if (isSuperAdmin()): ?>
                                <a href="manage_users.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                    <i class="bi bi-eye me-1"></i>View All
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-0">
                            <?php if (empty($recent_users)): ?>
                                <div class="admin-empty-state">
                                    <div class="admin-empty-state-icon">
                                        <i class="bi bi-people"></i>
                                    </div>
                                    <h6 class="fw-bold">No Recent Users</h6>
                                    <p class="text-muted mb-0">New user registrations will appear here</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_users as $user): ?>
                                    <div class="admin-user-row d-flex align-items-center p-3">
                                        <div class="admin-avatar-circle me-3" 
                                             style="background: <?php 
                                                 echo match($user['user_type']) {
                                                     'Customer' => 'var(--admin-gradient-success)',
                                                     'Seller' => 'var(--admin-gradient-warning)',
                                                     'Super_admin' => 'var(--admin-gradient-danger)',
                                                     'Admin' => 'var(--admin-gradient-warning)',
                                                     default => 'var(--admin-gradient-info)'
                                                 };
                                             ?>;">
                                            <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                                <span class="badge bg-<?php 
                                                    echo match($user['user_type']) {
                                                        'Customer' => 'success',
                                                        'Seller' => 'warning',
                                                        'Super_admin' => 'danger',
                                                        'Admin' => 'warning',
                                                        default => 'info'
                                                    };
                                                ?> px-2 py-1 rounded-pill">
                                                    <?php echo $user['user_type']; ?>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($user['email']); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <?php echo $user['city'] ? htmlspecialchars($user['city'] . ', ' . $user['country']) : 'Location not set'; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Stores -->
                <div class="col-lg-6">
                    <div class="admin-modern-card">
                        <div class="admin-card-header-modern">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold mb-0">
                                    <i class="bi bi-shop me-2 text-primary"></i>Recent Stores
                                </h6>
                                <a href="manage_stores.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                    <i class="bi bi-eye me-1"></i>View All
                                </a>
                            </div>
                        </div>
                        <div class="p-0">
                            <?php if (empty($recent_stores)): ?>
                                <div class="admin-empty-state">
                                    <div class="admin-empty-state-icon">
                                        <i class="bi bi-shop"></i>
                                    </div>
                                    <h6 class="fw-bold">No Stores Yet</h6>
                                    <p class="text-muted mb-0">New stores will appear here when sellers create them</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_stores as $store): ?>
                                    <div class="admin-user-item d-flex align-items-center">
                                        <div class="admin-avatar-circle me-3" style="background: var(--admin-gradient-secondary);">
                                            <i class="bi bi-shop"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($store['store_name']); ?></h6>
                                                <small class="text-muted"><?php echo $store['product_count']; ?> products</small>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    Owner: <?php echo htmlspecialchars($store['first_name'] . ' ' . $store['last_name']); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($store['email']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modern Quick Actions -->
            <div class="row g-4 mt-4">
                <div class="col-12">
                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions
                    </h5>
                </div>
                
                <?php if (isSuperAdmin()): ?>
                    <!-- Super Admin Actions -->
                    <div class="col-lg-3 col-md-6">
                        <a href="manage_users.php" class="admin-quick-action-btn admin-btn-users">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-people"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Manage Users</h6>
                            <small class="opacity-90"><?php echo $stats['total_users']; ?> total users</small>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="manage_products.php" class="admin-quick-action-btn admin-btn-products">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Manage Products</h6>
                            <small class="opacity-90"><?php echo $stats['total_products']; ?> products</small>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="add_admin.php" class="admin-quick-action-btn admin-btn-admins">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-person-plus"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Add Admin</h6>
                            <small class="opacity-90">Create new admin</small>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="manage_warehouses.php" class="admin-quick-action-btn admin-btn-warehouses">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-truck"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Manage Warehouses</h6>
                            <small class="opacity-90"><?php echo $stats['total_warehouses']; ?> warehouses</small>
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Normal Admin Actions -->
                    <div class="col-lg-4 col-md-6">
                        <a href="manage_sellers.php" class="admin-quick-action-btn admin-btn-sellers">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-shop"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Manage Sellers</h6>
                            <small class="opacity-90"><?php echo $stats['total_sellers']; ?> sellers</small>
                        </a>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="manage_stores.php" class="admin-quick-action-btn admin-btn-stores">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-building"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Manage Stores</h6>
                            <small class="opacity-90"><?php echo $stats['total_stores']; ?> stores</small>
                        </a>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="manage_warehouses.php" class="admin-quick-action-btn admin-btn-warehouses">
                            <div class="admin-stat-icon mb-3" style="background: rgba(255,255,255,0.2);">
                                <i class="bi bi-truck"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Manage Warehouses</h6>
                            <small class="opacity-90"><?php echo $stats['total_warehouses']; ?> warehouses</small>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.text-purple {
    color: #6f42c1 !important;
}
</style>

<?php include 'footer.php'; ?>
