<?php
require_once 'config.php';
require_once 'functions.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
$message = '';

// Handle seller approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_seller']) && isset($_POST['seller_id'])) {
        $seller_id = $_POST['seller_id'];
        try {
            $stmt = $pdo->prepare("UPDATE SELLER SET is_approved = TRUE, approved_by = ? WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id'], $seller_id]);
            $message = showMessage('Seller approved successfully!', 'success');
        } catch (Exception $e) {
            $message = showMessage('Error approving seller: ' . $e->getMessage(), 'danger');
        }
    } elseif (isset($_POST['reject_seller']) && isset($_POST['seller_id'])) {
        $seller_id = $_POST['seller_id'];
        try {
            $stmt = $pdo->prepare("UPDATE SELLER SET is_approved = FALSE, approved_by = NULL WHERE user_id = ?");
            $stmt->execute([$seller_id]);
            $message = showMessage('Seller approval revoked!', 'warning');
        } catch (Exception $e) {
            $message = showMessage('Error rejecting seller: ' . $e->getMessage(), 'danger');
        }
    }
}

// Get all sellers with their user information
$stmt = $pdo->prepare("
    SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone, u.country, u.city, 
           u.profile_picture, s.company_name, s.is_approved, s.approved_by,
           admin_u.first_name as approved_by_name,
           COUNT(DISTINCT st.store_id) as store_count,
           COUNT(DISTINCT p.pid) as product_count
    FROM USERS u
    JOIN SELLER s ON u.user_id = s.user_id
    LEFT JOIN ADMIN a ON s.approved_by = a.user_id
    LEFT JOIN USERS admin_u ON a.user_id = admin_u.user_id
    LEFT JOIN STORE st ON s.user_id = st.seller_id
    LEFT JOIN PRODUCT p ON st.store_id = p.store_id
    GROUP BY u.user_id, u.first_name, u.last_name, u.email, u.phone, u.country, u.city, u.profile_picture, s.company_name, s.is_approved, s.approved_by, admin_u.first_name
    ORDER BY u.first_name ASC
");
$stmt->execute();
$sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Manage Sellers - ECommerce Store';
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
                    
                    <a href="manage_sellers.php" class="list-group-item list-group-item-action active">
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-shop me-2" style="color: var(--admin-gradient-warning);"></i>Manage Sellers</h2>
                    <p class="text-muted mb-0">Monitor and manage seller accounts and their activities</p>
                </div>
            </div>

            <?php echo $message; ?>

            <div class="admin-modern-card">
                <div class="admin-card-header-modern d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-shop me-2 text-warning"></i>Sellers (<?php echo count($sellers); ?>)</h5>
                    <small class="text-muted">Active Seller Accounts</small>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($sellers)): ?>
                        <div class="admin-empty-state">
                            <div class="admin-empty-state-icon">
                                <i class="bi bi-shop"></i>
                            </div>
                            <h4 class="text-muted mt-3">No Sellers Found</h4>
                            <p class="text-muted">Sellers will appear here when they register accounts.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Profile</th>
                                        <th>Seller Name</th>
                                        <th>Company</th>
                                        <th>Contact</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Stores</th>
                                        <th>Products</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sellers as $seller): ?>
                                        <tr class="admin-user-row">
                                            <td>
                                                <?php if ($seller['profile_picture']): ?>
                                                    <img src="<?php echo displayImage($seller['profile_picture']); ?>" 
                                                         alt="Profile" class="rounded-circle" 
                                                         style="width: 40px; height: 40px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="admin-avatar-circle" style="background: var(--admin-gradient-warning);">
                                                        <?php echo strtoupper(substr($seller['first_name'], 0, 1)); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($seller['user_id']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($seller['company_name'] ?: 'Not specified'); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($seller['email']); ?><br>
                                                <small class="text-muted"><?php echo $seller['phone'] ?: 'No phone'; ?></small>
                                            </td>
                                            <td>
                                                <?php if ($seller['city'] || $seller['country']): ?>
                                                    <?php echo htmlspecialchars(trim($seller['city'] . ', ' . $seller['country'], ', ')); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($seller['is_approved']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>Approved
                                                    </span>
                                                    <?php if ($seller['approved_by_name']): ?>
                                                        <br><small class="text-muted">by <?php echo htmlspecialchars($seller['approved_by_name']); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="bi bi-clock me-1"></i>Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info rounded-pill"><?php echo $seller['store_count']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success rounded-pill"><?php echo $seller['product_count']; ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                                                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Details" style="border-top-right-radius:0;border-bottom-right-radius:0;">
                                                                                                        <i class="bi bi-eye"></i>
                                                                                                    </button>
                                                                                                    <?php if (!$seller['is_approved']): ?>
                                                                                                        <form method="POST" class="d-inline">
                                                                                                            <input type="hidden" name="seller_id" value="<?php echo $seller['user_id']; ?>">
                                                                                                            <button type="submit" name="approve_seller" class="btn btn-sm btn-outline-success" title="Approve Seller" style="border-top-left-radius:0;border-bottom-left-radius:0;">
                                                                                                                <i class="bi bi-check-circle"></i>
                                                                                                            </button>
                                                                                                        </form>
                                                                                                    <?php else: ?>
                                                                                                        <form method="POST" class="d-inline">
                                                                                                            <input type="hidden" name="seller_id" value="<?php echo $seller['user_id']; ?>">
                                                                                                            <button type="submit" name="reject_seller" class="btn btn-sm btn-outline-danger" title="Revoke Approval" style="border-top-left-radius:0;border-bottom-left-radius:0;">
                                                                                                                <i class="bi bi-x-circle"></i>
                                                                                                            </button>
                                                                                                        </form>
                                                                                                    <?php endif; ?>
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

<?php include 'footer.php'; ?>
