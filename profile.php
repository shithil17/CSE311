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

<div class="row">
    <div class="col-md-4">
        <!-- Profile Sidebar -->
        <div class="card">
            <div class="card-body text-center">
                <img src="<?php echo displayImage($userInfo['profile_picture'], 'https://via.placeholder.com/150x150'); ?>" 
                     class="profile-img mb-3" alt="Profile Picture">
                <h5><?php echo htmlspecialchars($userInfo['first_name'] . ' ' . $userInfo['last_name']); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($userInfo['email']); ?></p>
                <span class="badge bg-<?php echo isCustomer() ? 'primary' : 'success'; ?> fs-6">
                    <?php echo isCustomer() ? 'Customer' : 'Seller'; ?>
                </span>
                
                <?php if (isCustomer()): ?>
                    <div class="mt-3 p-3 bg-warning bg-opacity-10 rounded">
                        <h6><i class="bi bi-star-fill text-warning"></i> Loyalty Points</h6>
                        <h4 class="text-warning"><?php echo $userInfo['points']; ?> pts</h4>
                        <?php 
                        $discount = getDiscountFromPoints($userInfo['points']);
                        if ($discount > 0): ?>
                            <small class="text-success">You can get ৳<?php echo $discount; ?> discount!</small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isSeller()): ?>
                    <div class="mt-3 p-3 bg-success bg-opacity-10 rounded">
                        <h6><i class="bi bi-building"></i> Company</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($userInfo['company_name'] ?: 'Not specified'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6>Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if (isCustomer()): ?>
                        <a href="orders.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-bag"></i> My Orders
                        </a>
                        <a href="wishlist.php" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-heart"></i> My Wishlist
                        </a>
                    <?php else: ?>
                        <a href="seller_dashboard.php" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-graph-up"></i> Dashboard
                        </a>
                        <a href="create_store.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-shop"></i> My Store
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Profile Form -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-person-gear"></i> Edit Profile</h5>
            </div>
            <div class="card-body">
                <?php echo $message; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   required maxlength="50" 
                                   value="<?php echo htmlspecialchars($userInfo['first_name']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   required maxlength="50" 
                                   value="<?php echo htmlspecialchars($userInfo['last_name']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" 
                               value="<?php echo htmlspecialchars($userInfo['email']); ?>" 
                               disabled>
                        <div class="form-text">Email cannot be changed</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               maxlength="20" 
                               value="<?php echo htmlspecialchars($userInfo['phone'] ?: ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="country" name="country" 
                                   maxlength="50" 
                                   value="<?php echo htmlspecialchars($userInfo['country'] ?: ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" 
                                   maxlength="50" 
                                   value="<?php echo htmlspecialchars($userInfo['city'] ?: ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="postal_code" class="form-label">Postal Code</label>
                        <input type="text" class="form-control" id="postal_code" name="postal_code" 
                               maxlength="20" 
                               value="<?php echo htmlspecialchars($userInfo['postal_code'] ?: ''); ?>">
                    </div>
                    
                    <?php if (isSeller()): ?>
                        <div class="mb-3">
                            <label for="company_name" class="form-label">Company Name</label>
                            <input type="text" class="form-control" id="company_name" name="company_name" 
                                   maxlength="100" 
                                   value="<?php echo htmlspecialchars($userInfo['company_name'] ?: ''); ?>">
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="profile_picture" class="form-label">Profile Picture</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                        <div class="form-text">Max file size: 5MB. Supported formats: JPEG, PNG, GIF, WebP</div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Save Changes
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
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-star"></i> My Reviews</h5>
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
                    <div class="row">
                        <?php foreach ($user_reviews as $review): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card border-left-primary">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">
                                                <a href="product_detail.php?pid=<?php echo $review['pid']; ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($review['p_name']); ?>
                                                </a>
                                            </h6>
                                            <div class="rating">
                                                <?php echo renderStars($review['rating']); ?>
                                            </div>
                                        </div>
                                        <small class="text-muted">From: <?php echo htmlspecialchars($review['store_name']); ?></small>
                                        
                                        <?php if (!empty($review['comment'])): ?>
                                            <p class="card-text mt-2 mb-0">
                                                <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                            </p>
                                        <?php endif; ?>
                                        
                                        <div class="mt-3">
                                            <a href="product_detail.php?pid=<?php echo $review['pid']; ?>#reviews" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye"></i> View Product
                                            </a>
                                            <button type="button" class="btn btn-outline-danger btn-sm ms-2" 
                                                    onclick="deleteReviewFromProfile('<?php echo $review['pid']; ?>')" 
                                                    title="Delete this review">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-star display-4 text-muted"></i>
                        <p class="text-muted mt-2">You haven't written any reviews yet.</p>
                        <a href="products.php" class="btn btn-outline-primary">Browse Products</a>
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
