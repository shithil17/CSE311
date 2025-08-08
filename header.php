<?php 
require_once 'config.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'ECommerce Store'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .navbar-brand { font-weight: bold; }
        .product-card { transition: transform 0.2s; }
        .product-card:hover { transform: translateY(-5px); }
        .rating { color: #ffc107; }
        .footer { background-color: #f8f9fa; margin-top: 50px; }
        .product-img { height: 200px; object-fit: cover; width: 100%; }
        .profile-img { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; }
        .store-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shop"></i> ECommerce Store
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isCustomer()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="cart.php">
                                    <i class="bi bi-cart"></i> Cart 
                                    <?php 
                                    $cartCount = getCartCount($_SESSION['user_id']);
                                    if ($cartCount > 0) echo "<span class='badge bg-danger'>$cartCount</span>";
                                    ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="wishlist.php">
                                    <i class="bi bi-heart"></i> Wishlist
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="orders.php">Orders</a>
                            </li>
                        <?php endif; ?>
                        <?php if (isSeller()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="seller_dashboard.php">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="seller_orders.php">
                                    <i class="bi bi-box-seam"></i> Manage Orders
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person"></i> <?php echo $_SESSION['first_name']; ?>
                                <?php if (isCustomer()): ?>
                                    <?php
                                    $userInfo = getUserInfo($_SESSION['user_id']);
                                    if ($userInfo['points'] > 0): ?>
                                        <span class="badge bg-warning text-dark"><?php echo $userInfo['points']; ?> pts</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                <?php if (isSeller()): ?>
                                    <li><a class="dropdown-item" href="create_store.php">My Store</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <main class="container mt-4">
        <?php if (isset($_SESSION['success'])): ?>
            <?php echo showMessage($_SESSION['success'], 'success'); unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <?php echo showMessage($_SESSION['error'], 'danger'); unset($_SESSION['error']); ?>
        <?php endif; ?>
