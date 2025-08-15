<?php
require_once 'config.php';
require_once 'functions.php';

// Require admin access (both super admin and normal admin can access warehouses)
requireAdmin();

$pdo = getDBConnection();
$message = '';

// Handle warehouse operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_warehouse'])) {
        $warehouse_id = generateId('warehouse_');
        $phone = sanitize($_POST['phone']);
        $country = sanitize($_POST['country']);
        $city = sanitize($_POST['city']);
        $postal_code = sanitize($_POST['postal_code']);
        $area = sanitize($_POST['area']);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO WAREHOUSES (warehouse_id, phone, country, city, postal_code, area) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$warehouse_id, $phone, $country, $city, $postal_code, $area]);
            $message = showMessage('Warehouse added successfully!', 'success');
        } catch (Exception $e) {
            $message = showMessage('Error adding warehouse: ' . $e->getMessage(), 'danger');
        }
    } elseif (isset($_POST['approve_warehouse']) && isset($_POST['warehouse_id'])) {
        $warehouse_id = $_POST['warehouse_id'];
        try {
            $stmt = $pdo->prepare("UPDATE WAREHOUSES SET is_approved = TRUE, approved_by = ? WHERE warehouse_id = ?");
            $stmt->execute([$_SESSION['user_id'], $warehouse_id]);
            $message = showMessage('Warehouse approved successfully!', 'success');
        } catch (Exception $e) {
            $message = showMessage('Error approving warehouse: ' . $e->getMessage(), 'danger');
        }
    } elseif (isset($_POST['reject_warehouse']) && isset($_POST['warehouse_id'])) {
        $warehouse_id = $_POST['warehouse_id'];
        try {
            $stmt = $pdo->prepare("UPDATE WAREHOUSES SET is_approved = FALSE, approved_by = NULL WHERE warehouse_id = ?");
            $stmt->execute([$warehouse_id]);
            $message = showMessage('Warehouse approval revoked!', 'warning');
        } catch (Exception $e) {
            $message = showMessage('Error rejecting warehouse: ' . $e->getMessage(), 'danger');
        }
    } elseif (isset($_POST['delete_warehouse'])) {
        $warehouse_id = $_POST['warehouse_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM WAREHOUSES WHERE warehouse_id = ?");
            $stmt->execute([$warehouse_id]);
            $message = showMessage('Warehouse deleted successfully!', 'success');
        } catch (Exception $e) {
            $message = showMessage('Error deleting warehouse: ' . $e->getMessage(), 'danger');
        }
    }
}

// Get all warehouses
$stmt = $pdo->query("
    SELECT w.*, u.first_name as approved_by_name 
    FROM WAREHOUSES w
    LEFT JOIN ADMIN a ON w.approved_by = a.user_id
    LEFT JOIN USERS u ON a.user_id = u.user_id
    ORDER BY w.warehouse_id DESC
");
$warehouses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Manage Warehouses - ECommerce Store';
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
                    
                    <a href="manage_sellers.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-shop me-2"></i>Manage Sellers
                    </a>
                    <a href="manage_stores.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-building me-2"></i>Manage Stores
                    </a>
                    <a href="manage_warehouses.php" class="list-group-item list-group-item-action active">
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
                    <h2><i class="bi bi-truck me-2" style="color: var(--admin-gradient-success);"></i>Manage Warehouses</h2>
                    <p class="text-muted mb-0">Manage storage facilities and distribution centers</p>
                </div>
                <button type="button" class="btn text-white" style="background: var(--admin-gradient-success); border-radius: var(--admin-border-radius);" data-bs-toggle="modal" data-bs-target="#addWarehouseModal">
                    <i class="bi bi-plus-circle me-2"></i>Add Warehouse
                </button>
            </div>

            <?php echo $message; ?>

            <div class="admin-modern-card">
                <div class="admin-card-header-modern d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-truck me-2 text-success"></i>Warehouses (<?php echo count($warehouses); ?>)</h5>
                    <small class="text-muted">Storage Facilities</small>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($warehouses)): ?>
                        <div class="admin-empty-state">
                            <div class="admin-empty-state-icon">
                                <i class="bi bi-truck"></i>
                            </div>
                            <h4 class="text-muted mt-3">No Warehouses Found</h4>
                            <p class="text-muted">Start by adding your first warehouse.</p>
                            <button type="button" class="btn text-white" style="background: var(--admin-gradient-success);" data-bs-toggle="modal" data-bs-target="#addWarehouseModal">
                                <i class="bi bi-plus-circle me-2"></i>Add Warehouse
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Warehouse ID</th>
                                        <th>Location</th>
                                        <th>Area</th>
                                        <th>Phone</th>
                                        <th>Postal Code</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($warehouses as $warehouse): ?>
                                        <tr class="admin-user-row">
                                            <td><code><?php echo htmlspecialchars($warehouse['warehouse_id']); ?></code></td>
                                            <td>
                                                <?php echo htmlspecialchars(trim($warehouse['city'] . ', ' . $warehouse['country'], ', ')); ?>
                                            </td>
                                            <td><?php echo $warehouse['area'] ? htmlspecialchars($warehouse['area']) : '<span class="text-muted">Not specified</span>'; ?></td>
                                            <td><?php echo $warehouse['phone'] ? htmlspecialchars($warehouse['phone']) : '<span class="text-muted">Not provided</span>'; ?></td>
                                            <td><?php echo $warehouse['postal_code'] ? htmlspecialchars($warehouse['postal_code']) : '<span class="text-muted">Not provided</span>'; ?></td>
                                            <td>
                                                <?php if ($warehouse['is_approved']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>Approved
                                                    </span>
                                                    <?php if ($warehouse['approved_by_name']): ?>
                                                        <br><small class="text-muted">by <?php echo htmlspecialchars($warehouse['approved_by_name']); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="bi bi-clock me-1"></i>Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <?php if (!$warehouse['is_approved']): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="warehouse_id" value="<?php echo $warehouse['warehouse_id']; ?>">
                                                            <button type="submit" name="approve_warehouse" class="btn btn-sm btn-outline-success" title="Approve Warehouse">
                                                                <i class="bi bi-check-circle"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="warehouse_id" value="<?php echo $warehouse['warehouse_id']; ?>">
                                                            <button type="submit" name="reject_warehouse" class="btn btn-sm btn-outline-warning" title="Revoke Approval">
                                                                <i class="bi bi-x-circle"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#deleteModal<?php echo $warehouse['warehouse_id']; ?>" title="Delete Warehouse">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                                
                                                <!-- Delete Confirmation Modal -->
                                                <div class="modal fade" id="deleteModal<?php echo $warehouse['warehouse_id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header bg-danger text-white">
                                                                <h5 class="modal-title">
                                                                    <i class="bi bi-exclamation-triangle me-2"></i>Confirm Deletion
                                                                </h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p>Are you sure you want to delete this warehouse?</p>
                                                                <div class="alert alert-warning">
                                                                    <strong>ID:</strong> <?php echo htmlspecialchars($warehouse['warehouse_id']); ?><br>
                                                                    <strong>Location:</strong> <?php echo htmlspecialchars($warehouse['city'] . ', ' . $warehouse['country']); ?><br>
                                                                    <?php if ($warehouse['area']): ?>
                                                                        <strong>Area:</strong> <?php echo htmlspecialchars($warehouse['area']); ?>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <p class="text-danger mb-0">
                                                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                                                    This action cannot be undone!
                                                                </p>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="warehouse_id" value="<?php echo $warehouse['warehouse_id']; ?>">
                                                                    <button type="submit" name="delete_warehouse" class="btn btn-danger">
                                                                        <i class="bi bi-trash me-2"></i>Delete Warehouse
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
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

<!-- Add Warehouse Modal -->
<div class="modal fade" id="addWarehouseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: var(--admin-gradient-success);">
                <h5 class="modal-title">
                    <i class="bi bi-plus-circle me-2"></i>Add New Warehouse
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-medium">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" class="form-control" id="phone" name="phone" maxlength="20">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="postal_code" class="form-label fw-medium">Postal Code</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-mailbox"></i></span>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" maxlength="20">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="country" class="form-label fw-medium">Country <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-globe"></i></span>
                                <input type="text" class="form-control" id="country" name="country" required maxlength="50">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="city" class="form-label fw-medium">City <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control" id="city" name="city" required maxlength="50">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <label for="area" class="form-label fw-medium">Area/District</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" class="form-control" id="area" name="area" maxlength="50" placeholder="e.g., Industrial Zone, Downtown">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_warehouse" class="btn text-white" style="background: var(--admin-gradient-success);">
                        <i class="bi bi-plus-circle me-2"></i>Add Warehouse
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
