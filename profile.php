<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = 'My Profile - ECommerce Store';
include 'header.php';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$message = '';

// Get user information
$userInfo = getUserInfo($user_id);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $phone = sanitize($_POST['phone']);
    $country = sanitize($_POST['country']);
    $city = sanitize($_POST['city']);
    $postal_code = sanitize($_POST['postal_code']);
    $company_name = isset($_POST['company_name']) ? sanitize($_POST['company_name']) : null;
    
    // Handle profile picture upload
    $profile_picture = $userInfo['profile_picture'];
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $validation = validateImageUpload($_FILES['profile_picture']);
        if ($validation === true) {
            $new_picture = uploadFile($_FILES['profile_picture'], 'profiles');
            if ($new_picture) {
                // Delete old profile picture if it exists and is not the default
                if ($profile_picture && file_exists($profile_picture) && strpos($profile_picture, 'uploads/') === 0) {
                    unlink($profile_picture);
                }
                $profile_picture = $new_picture;
                $_SESSION['profile_picture'] = $profile_picture;
            } else {
                $message = showMessage('Failed to upload profile picture. Please try again.', 'danger');
            }
        } else {
            $message = showMessage('Profile picture upload error: ' . $validation, 'warning');
        }
    }
    
    if (empty($message)) {
        try {
            $pdo->beginTransaction();
            
            // Update USERS table
            $stmt = $pdo->prepare("UPDATE USERS SET first_name = ?, last_name = ?, phone = ?, country = ?, city = ?, postal_code = ?, profile_picture = ? WHERE user_id = ?");
            $stmt->execute([$first_name, $last_name, $phone, $country, $city, $postal_code, $profile_picture, $user_id]);
            
            // Update SELLER table if user is a seller
            if (isSeller() && $company_name !== null) {
                $stmt = $pdo->prepare("UPDATE SELLER SET company_name = ? WHERE user_id = ?");
                $stmt->execute([$company_name, $user_id]);
            }
            
            $pdo->commit();
            
            // Update session variables
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            
            $message = showMessage('Profile updated successfully!', 'success');
            $userInfo = getUserInfo($user_id); // Refresh user info
            
        } catch (Exception $e) {
            $pdo->rollback();
            $message = showMessage('Failed to update profile: ' . $e->getMessage(), 'danger');
        }
    }
}
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0"><i class="bi bi-person-circle me-2 text-primary"></i>My Profile</h2>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">My Profile</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <!-- Profile Sidebar -->
            <div class="card border-0 shadow-sm overflow-hidden">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-person-badge me-2"></i>Account Information</h5>
                </div>
                <div class="card-body text-center p-4">
                    <div class="position-relative mb-4 mx-auto" style="width: 120px; height: 120px;">
                        <img src="<?php echo displayImage($userInfo['profile_picture'], 'https://via.placeholder.com/150x150'); ?>" 
                             class="rounded-circle border shadow-sm" style="width: 120px; height: 120px; object-fit: cover;" alt="Profile Picture">
                        <span class="position-absolute bottom-0 end-0 bg-<?php echo isCustomer() ? 'primary' : 'success'; ?> text-white rounded-circle p-2">
                            <i class="bi bi-<?php echo isCustomer() ? 'person' : 'shop'; ?>"></i>
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($userInfo['first_name'] . ' ' . $userInfo['last_name']); ?></h4>
                    <p class="text-muted mb-2">
                        <i class="bi bi-envelope-fill me-1 small"></i>
                        <?php echo htmlspecialchars($userInfo['email']); ?>
                    </p>
                    <span class="badge bg-<?php echo isCustomer() ? 'primary' : 'success'; ?> fs-6 mb-3">
                        <?php echo isCustomer() ? 'Customer' : 'Seller'; ?>
                    </span>
                    
                    <?php if (isCustomer()): ?>
                        <div class="mt-4 p-4 bg-light rounded-3 text-start">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Loyalty Points</h6>
                                <span class="badge bg-warning text-dark"><?php echo $userInfo['points']; ?> pts</span>
                            </div>
                            <div class="progress mb-3" style="height: 10px;">
                                <?php 
                                $pointsPercentage = min(100, ($userInfo['points'] / 1000) * 100);
                                ?>
                                <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $pointsPercentage; ?>%" 
                                     aria-valuenow="<?php echo $userInfo['points']; ?>" aria-valuemin="0" aria-valuemax="1000"></div>
                            </div>
                            <?php 
                            $discount = getDiscountFromPoints($userInfo['points']);
                            if ($discount > 0): ?>
                                <div class="alert alert-success py-2 mb-0">
                                    <i class="bi bi-cash-coin me-1"></i>
                                    You can get <strong>৳<?php echo $discount; ?></strong> discount on your next order!
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Earn more points with purchases to unlock discounts!</small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isSeller()): ?>
                        <div class="mt-4 p-4 bg-light rounded-3 text-start">
                            <h6 class="fw-bold mb-3"><i class="bi bi-building me-2 text-success"></i>Company Information</h6>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-briefcase text-muted me-2"></i>
                                <span><?php echo htmlspecialchars($userInfo['company_name'] ?: 'Not specified'); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-grid gap-3">
                        <?php if (isCustomer()): ?>
                            <a href="orders.php" class="btn btn-outline-primary">
                                <i class="bi bi-bag-check me-2"></i>My Orders
                            </a>
                            <a href="wishlist.php" class="btn btn-outline-danger">
                                <i class="bi bi-heart-fill me-2"></i>My Wishlist
                            </a>
                            <a href="#my-reviews" class="btn btn-outline-warning">
                                <i class="bi bi-star-fill me-2"></i>My Reviews
                            </a>
                        <?php else: ?>
                            <a href="seller_dashboard.php" class="btn btn-outline-success">
                                <i class="bi bi-graph-up-arrow me-2"></i>Seller Dashboard
                            </a>
                            <a href="create_store.php" class="btn btn-outline-primary">
                                <i class="bi bi-shop me-2"></i>Manage My Store
                            </a>
                            <a href="seller_orders.php" class="btn btn-outline-info">
                                <i class="bi bi-box-seam me-2"></i>Manage Orders
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <!-- Profile Form -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Profile</h5>
                </div>
                <div class="card-body p-4">
                    <?php echo $message; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label fw-bold">First Name *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           required maxlength="50" 
                                           value="<?php echo htmlspecialchars($userInfo['first_name']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label fw-bold">Last Name *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           required maxlength="50" 
                                           value="<?php echo htmlspecialchars($userInfo['last_name']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 mt-3">
                            <label for="email" class="form-label fw-bold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control bg-light" id="email" 
                                       value="<?php echo htmlspecialchars($userInfo['email']); ?>" 
                                       disabled>
                            </div>
                            <div class="form-text"><i class="bi bi-info-circle me-1"></i>Email cannot be changed</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-bold">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       maxlength="20" 
                                       value="<?php echo htmlspecialchars($userInfo['phone'] ?: ''); ?>">
                            </div>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="country" class="form-label fw-bold">Country</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-globe"></i></span>
                                    <input type="text" class="form-control" id="country" name="country" 
                                           maxlength="50" 
                                           value="<?php echo htmlspecialchars($userInfo['country'] ?: ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="city" class="form-label fw-bold">City</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                                    <input type="text" class="form-control" id="city" name="city" 
                                           maxlength="50" 
                                           value="<?php echo htmlspecialchars($userInfo['city'] ?: ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 mt-3">
                            <label for="postal_code" class="form-label fw-bold">Postal Code</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-mailbox"></i></span>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                       maxlength="20" 
                                       value="<?php echo htmlspecialchars($userInfo['postal_code'] ?: ''); ?>">
                            </div>
                        </div>
                    
                    <?php if (isSeller()): ?>
                        <div class="mb-3 mt-3">
                            <label for="company_name" class="form-label fw-bold">Company Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control" id="company_name" name="company_name" 
                                       maxlength="100" 
                                       value="<?php echo htmlspecialchars($userInfo['company_name'] ?: ''); ?>">
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-4 mt-3">
                        <label for="profile_picture" class="form-label fw-bold">Profile Picture</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-image"></i></span>
                            <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                        </div>
                        <div class="form-text mt-1"><i class="bi bi-info-circle me-1"></i>Max file size: 5MB. Supported formats: JPEG, PNG, GIF, WebP</div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <button type="reset" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if (isCustomer()): ?>
<!-- My Reviews Section -->
<div class="row mt-4" id="my-reviews">
    <div class="col-12">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-star-fill me-2 text-warning"></i> My Reviews</h5>
            </div>
            <div class="card-body">
                <?php
                // Get user's reviews
                $reviews_query = "
                    SELECT r.*, p.p_name, p.pid, s.store_name 
                    FROM REVIEW r
                    JOIN PRODUCT p ON r.product_id = p.pid
                    JOIN STORE s ON p.store_id = s.store_id
                    WHERE r.customer_id = ?
                    ORDER BY r.rating DESC
                ";
                $reviews_stmt = $pdo->prepare($reviews_query);
                $reviews_stmt->execute([$user_id]);
                $user_reviews = $reviews_stmt->fetchAll();
                ?>
                
                <?php if ($user_reviews && count($user_reviews) > 0): ?>
                    <div class="row g-3">
                        <?php foreach ($user_reviews as $review): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card h-100 border-0 shadow-sm hover-elevate">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0 fw-bold">
                                                <a href="product_detail.php?pid=<?php echo $review['pid']; ?>" class="text-decoration-none text-primary">
                                                    <?php echo htmlspecialchars($review['p_name']); ?>
                                                </a>
                                            </h6>
                                            <div class="rating">
                                                <?php echo renderStars($review['rating']); ?>
                                            </div>
                                        </div>
                                        <span class="badge bg-light text-dark mb-2">
                                            <i class="bi bi-shop me-1"></i>
                                            <?php echo htmlspecialchars($review['store_name']); ?>
                                        </span>
                                        
                                        <?php if (!empty($review['comment'])): ?>
                                            <div class="card-text mt-2 mb-0 text-muted">
                                                <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="mt-3 d-flex gap-2">
                                            <a href="product_detail.php?pid=<?php echo $review['pid']; ?>#reviews" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye me-1"></i> View Product
                                            </a>
                                            <button type="button" class="btn btn-outline-danger btn-sm" 
                                                    onclick="deleteReviewFromProfile('<?php echo $review['pid']; ?>')" 
                                                    title="Delete this review">
                                                <i class="bi bi-trash me-1"></i> Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-star display-4 text-muted mb-3"></i>
                        <h5 class="fw-bold">No Reviews Yet</h5>
                        <p class="text-muted mt-2 mb-4">You haven't written any reviews for products you've purchased.</p>
                        <a href="products.php" class="btn btn-primary">
                            <i class="bi bi-bag-check me-2"></i>Browse Products
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Hidden form for deleting reviews from profile -->
<form id="deleteReviewProfileForm" method="POST" action="delete_review.php" style="display: none;">
    <input type="hidden" name="pid" id="deleteReviewProfilePid" value="">
    <input type="hidden" name="delete_review" value="1">
    <input type="hidden" name="redirect_to" value="profile">
</form>

<script>
function deleteReviewFromProfile(productId) {
    if (confirm('Are you sure you want to delete this review? This action cannot be undone.')) {
        document.getElementById('deleteReviewProfilePid').value = productId;
        document.getElementById('deleteReviewProfileForm').submit();
    }
}
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>
