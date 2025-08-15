<?php
require_once 'config.php';
require_once 'functions.php';

// Require super admin access
requireSuperAdmin();

$pdo = getDBConnection();
$message = '';

// Handle admin deletion
if (isset($_POST['delete_admin']) && isset($_POST['admin_id'])) {
    $admin_id = $_POST['admin_id'];
    
    // Prevent super admin from deleting themselves
    if ($admin_id === $_SESSION['user_id']) {
        $message = showMessage('You cannot delete your own account!', 'danger');
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete from ADMIN table (this will also delete from USERS due to foreign key cascade)
            $stmt = $pdo->prepare("DELETE FROM USERS WHERE user_id = ?");
            $stmt->execute([$admin_id]);
            
            $pdo->commit();
            $message = showMessage('Admin deleted successfully!', 'success');
        } catch (Exception $e) {
            $pdo->rollback();
            $message = showMessage('Error deleting admin: ' . $e->getMessage(), 'danger');
        }
    }
}

// Handle admin level change
if (isset($_POST['change_level']) && isset($_POST['admin_id']) && isset($_POST['new_level'])) {
    $admin_id = $_POST['admin_id'];
    $new_level = $_POST['new_level'];
    
    // Prevent super admin from changing their own level
    if ($admin_id === $_SESSION['user_id']) {
        $message = showMessage('You cannot change your own admin level!', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE ADMIN SET admin_level = ? WHERE user_id = ?");
            $stmt->execute([$new_level, $admin_id]);
            $message = showMessage('Admin level updated successfully!', 'success');
        } catch (Exception $e) {
            $message = showMessage('Error updating admin level: ' . $e->getMessage(), 'danger');
        }
    }
}

// Get all admins
$stmt = $pdo->prepare("
    SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone, u.country, u.city, 
           u.profile_picture, a.admin_level
    FROM USERS u
    JOIN ADMIN a ON u.user_id = a.user_id
    ORDER BY a.admin_level DESC, u.first_name ASC
");
$stmt->execute();
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Manage Admins - ECommerce Store';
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
                    <a href="add_admin.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-person-plus-fill me-2"></i>Add Admin
                    </a>
                    <a href="manage_admins.php" class="list-group-item list-group-item-action active">
                        <i class="bi bi-shield-lock me-2"></i>Manage Admins
                    </a>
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
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Manage Admins</li>
                </ol>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-shield-lock me-2" style="color: var(--admin-gradient-danger);"></i>Manage Admins</h2>
                    <p class="text-muted mb-0">Manage administrative users and their permissions</p>
                </div>
                <a href="add_admin.php" class="btn text-white" style="background: var(--admin-gradient-danger); border-radius: var(--admin-border-radius);">
                    <i class="bi bi-person-plus-fill me-2"></i>Add New Admin
                </a>
            </div>

            <?php echo $message; ?>

            <div class="admin-modern-card">
                <div class="admin-card-header-modern d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2 text-danger"></i>Admin Users (<?php echo count($admins); ?>)</h5>
                    <small class="text-muted">Total Administrators</small>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($admins)): ?>
                        <div class="admin-empty-state">
                            <div class="admin-empty-state-icon">
                                <i class="bi bi-people"></i>
                            </div>
                            <h4 class="text-muted mt-3">No Admins Found</h4>
                            <p class="text-muted">Start by adding the first admin user.</p>
                            <a href="add_admin.php" class="btn text-white" style="background: var(--admin-gradient-danger);">
                                <i class="bi bi-person-plus-fill me-2"></i>Add Admin
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Profile</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Location</th>
                                        <th>Admin Level</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admins as $admin): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($admin['profile_picture']): ?>
                                                        <img src="<?php echo displayImage($admin['profile_picture']); ?>" 
                                                             alt="Profile" class="rounded-circle me-2" 
                                                             style="width: 40px; height: 40px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="bi bi-person text-white"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></strong>
                                                    <?php if ($admin['user_id'] === $_SESSION['user_id']): ?>
                                                        <span class="badge bg-info ms-1">You</span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted"><?php echo htmlspecialchars($admin['user_id']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                            <td><?php echo $admin['phone'] ? htmlspecialchars($admin['phone']) : '<span class="text-muted">Not provided</span>'; ?></td>
                                            <td>
                                                <?php if ($admin['city'] || $admin['country']): ?>
                                                    <?php echo htmlspecialchars(trim($admin['city'] . ', ' . $admin['country'], ', ')); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $admin['admin_level'] === 'super_admin' ? 'danger' : 'warning'; ?>">
                                                    <?php echo $admin['admin_level'] === 'super_admin' ? 'Super Admin' : 'Admin'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($admin['user_id'] !== $_SESSION['user_id']): ?>
                                                    <div class="btn-group" role="group">
                                                        <!-- Change Level -->
                                                        <div class="dropdown">
                                                            <div class="btn-group" role="group" style="overflow:visible;">
                                                                <div class="dropdown">
                                                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                                                            type="button" data-bs-toggle="dropdown"
                                                                            style="border-top-right-radius:0;border-bottom-right-radius:0;">
                                                                        <i class="bi bi-gear"></i>
                                                                    </button>
                                                                    <ul class="dropdown-menu">
                                                                        <li>
                                                                            <form method="POST" class="dropdown-item-form">
                                                                                <input type="hidden" name="admin_id" value="<?php echo $admin['user_id']; ?>">
                                                                                <input type="hidden" name="new_level" value="<?php echo $admin['admin_level'] === 'super_admin' ? 'admin' : 'super_admin'; ?>">
                                                                                <button type="submit" name="change_level" class="dropdown-item">
                                                                                    <i class="bi bi-arrow-up-down me-2"></i>
                                                                                    Make <?php echo $admin['admin_level'] === 'super_admin' ? 'Normal Admin' : 'Super Admin'; ?>
                                                                                </button>
                                                                            </form>
                                                                        </li>
                                                                    </ul>
                                                                </div>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#deleteModal<?php echo $admin['user_id']; ?>"
                                                                        style="border-top-left-radius:0;border-bottom-left-radius:0;">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </div>
                                                    </div>
                                                    
                                                    <!-- Delete Confirmation Modal -->
                                                    <div class="modal fade" id="deleteModal<?php echo $admin['user_id']; ?>" tabindex="-1">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header bg-danger text-white">
                                                                    <h5 class="modal-title">
                                                                        <i class="bi bi-exclamation-triangle me-2"></i>Confirm Deletion
                                                                    </h5>
                                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>Are you sure you want to delete this admin account?</p>
                                                                    <div class="alert alert-warning">
                                                                        <strong>Admin:</strong> <?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?><br>
                                                                        <strong>Email:</strong> <?php echo htmlspecialchars($admin['email']); ?><br>
                                                                        <strong>Level:</strong> <?php echo $admin['admin_level'] === 'super_admin' ? 'Super Admin' : 'Admin'; ?>
                                                                    </div>
                                                                    <p class="text-danger mb-0">
                                                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                                                        This action cannot be undone!
                                                                    </p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="admin_id" value="<?php echo $admin['user_id']; ?>">
                                                                        <button type="submit" name="delete_admin" class="btn btn-danger">
                                                                            <i class="bi bi-trash me-2"></i>Delete Admin
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <i class="bi bi-info-circle me-1"></i>Current User
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Security Information -->
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card border-warning">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="mb-0">
                                <i class="bi bi-shield-exclamation me-2"></i>Admin Levels
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li><strong>Super Admin:</strong> Can manage all admins, users, products, and orders</li>
                                <li><strong>Normal Admin:</strong> Can manage users, products, and orders (cannot manage admins)</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-danger">
                        <div class="card-header bg-danger text-white">
                            <h6 class="mb-0">
                                <i class="bi bi-exclamation-triangle me-2"></i>Security Notice
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li>You cannot delete your own account</li>
                                <li>You cannot change your own admin level</li>
                                <li>Deleting an admin is permanent</li>
                                <li>Always maintain at least one Super Admin</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dropdown-item-form {
    margin: 0;
}

.dropdown-item-form .dropdown-item {
    padding: 0.375rem 1rem;
    margin: 0;
    border: none;
    background: none;
    text-align: left;
    width: 100%;
}

.dropdown-item-form .dropdown-item:hover {
    background-color: var(--bs-dropdown-link-hover-bg);
    color: var(--bs-dropdown-link-hover-color);
}
</style>

<?php include 'footer.php'; ?>
