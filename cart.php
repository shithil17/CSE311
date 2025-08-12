<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$customer_id = $_SESSION['user_id'];

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantities'] as $pid => $quantity) {
            $pid = sanitize($pid);
            $quantity = intval($quantity);
            
            if ($quantity <= 0) {
                // Remove item from cart
                $stmt = $pdo->prepare("DELETE FROM ORDER_ITEM WHERE order_id IN (SELECT order_id FROM `ORDER` WHERE cust_id = ? AND status = 'incart') AND pid = ?");
                $stmt->execute([$customer_id, $pid]);
            } else {
                // Update quantity
                $stmt = $pdo->prepare("UPDATE ORDER_ITEM SET quantity = ? WHERE order_id IN (SELECT order_id FROM `ORDER` WHERE cust_id = ? AND status = 'incart') AND pid = ?");
                $stmt->execute([$quantity, $customer_id, $pid]);
            }
        }
        $_SESSION['success'] = "Cart updated successfully!";
        redirect('cart.php');
    }
    
    if (isset($_POST['checkout'])) {
        redirect('checkout.php');
    }
}

// Handle remove item
if (isset($_GET['remove'])) {
    $pid = sanitize($_GET['remove']);
    $stmt = $pdo->prepare("DELETE FROM ORDER_ITEM WHERE order_id IN (SELECT order_id FROM `ORDER` WHERE cust_id = ? AND status = 'incart') AND pid = ?");
    $stmt->execute([$customer_id, $pid]);
    $_SESSION['success'] = "Item removed from cart!";
    redirect('cart.php');
}

$page_title = 'Shopping Cart - ECommerce Store';
include 'header.php';

// Get cart items from database
$cart_query = "SELECT oi.*, p.p_name, p.price, p.stock, p.product_image
               FROM ORDER_ITEM oi
               JOIN `ORDER` o ON oi.order_id = o.order_id
               JOIN PRODUCT p ON oi.pid = p.pid
               WHERE o.cust_id = ? AND o.status = 'incart'";
$stmt = $pdo->prepare($cart_query);
$stmt->execute([$customer_id]);
$cart_items = $stmt->fetchAll();

$total = 0;
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0"><i class="bi bi-cart3 me-2 text-primary"></i>Your Shopping Cart</h2>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Cart</li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if (empty($cart_items)): ?>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm text-center py-5">
                    <div class="card-body p-5">
                        <div class="mb-4">
                            <i class="bi bi-cart-x display-1 text-muted opacity-50"></i>
                        </div>
                        <h3 class="fw-bold mb-3">Your cart is empty</h3>
                        <p class="text-muted mb-4">Looks like you haven't added any products to your cart yet.</p>
                        <a href="products.php" class="btn btn-primary btn-lg px-5 py-2">
                            <i class="bi bi-grid me-2"></i> Browse Products
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <form method="POST">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="fw-bold mb-0">Cart Items (<?php echo count($cart_items); ?>)</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-borderless align-middle mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="ps-4 py-3">Product</th>
                                            <th class="py-3">Price</th>
                                            <th class="py-3">Quantity</th>
                                            <th class="py-3">Subtotal</th>
                                            <th class="py-3">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cart_items as $item): ?>
                                            <?php
                                            $subtotal = $item['unit_price'] * $item['quantity'];
                                            $total += $subtotal;
                                            ?>
                                            <tr class="border-bottom">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light rounded p-2 me-3">
                                                            <img src="<?php echo displayImage($item['product_image']); ?>" 
                                                                class="rounded" style="width: 70px; height: 70px; object-fit: contain;" 
                                                                alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                                                        </div>
                                                        <div>
                                                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($item['p_name']); ?></h6>
                                                            <p class="text-muted small mb-0">In Stock: <?php echo $item['stock']; ?></p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3"><?php echo formatPrice($item['unit_price']); ?></td>
                                                <td class="py-3">
                                                    <div class="input-group input-group-sm" style="width: 120px;">
                                                        <button type="button" class="btn btn-outline-secondary" 
                                                                onclick="decrementQuantity('<?php echo $item['pid']; ?>', <?php echo $item['stock']; ?>)">
                                                            <i class="bi bi-dash"></i>
                                                        </button>
                                                        <input type="number" class="form-control text-center" 
                                                            id="quantity_<?php echo $item['pid']; ?>"
                                                            name="quantities[<?php echo $item['pid']; ?>]" 
                                                            value="<?php echo $item['quantity']; ?>" 
                                                            min="1" max="<?php echo $item['stock']; ?>">
                                                        <button type="button" class="btn btn-outline-secondary" 
                                                                onclick="incrementQuantity('<?php echo $item['pid']; ?>', <?php echo $item['stock']; ?>)">
                                                            <i class="bi bi-plus"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                                <td class="py-3 fw-bold"><?php echo formatPrice($subtotal); ?></td>
                                                <td class="py-3">
                                                    <a href="cart.php?remove=<?php echo $item['pid']; ?>" 
                                                    class="btn btn-outline-danger btn-sm"
                                                    onclick="return confirm('Remove this item from cart?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-white py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button type="submit" name="update_cart" class="btn btn-outline-primary">
                                        <i class="bi bi-arrow-clockwise me-1"></i> Update Cart
                                    </button>
                                    <a href="products.php" class="btn btn-outline-secondary ms-2">
                                        <i class="bi bi-arrow-left me-1"></i> Continue Shopping
                                    </a>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-outline-danger btn-sm" 
                                        onclick="if(confirm('Remove all items from cart?')) window.location='cart.php?remove=all';">
                                        <i class="bi bi-trash me-1"></i> Clear Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-3">
                            <span>Subtotal</span>
                            <span class="fw-bold"><?php echo formatPrice($total); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Shipping</span>
                            <span class="text-success">Free</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold">Total</span>
                            <span class="fw-bold text-primary h5 mb-0"><?php echo formatPrice($total); ?></span>
                        </div>
                        <button type="submit" name="checkout" class="btn btn-primary w-100 py-3">
                            <i class="bi bi-credit-card me-2"></i> Proceed to Checkout
                        </button>
                        <div class="mt-3 text-center">
                            <small class="text-muted">
                                <i class="bi bi-shield-check me-1"></i> Secure Checkout
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">We Accept</h6>
                        <div class="d-flex gap-2 mb-2">
                            <i class="bi bi-credit-card fs-4"></i>
                            <i class="bi bi-cash-coin fs-4"></i>
                            <i class="bi bi-wallet2 fs-4"></i>
                        </div>
                        <hr>
                        <h6 class="fw-bold mb-3">Need Help?</h6>
                        <p class="small mb-0">
                            <i class="bi bi-question-circle me-1"></i> If you have questions about your order, please <a href="#">contact us</a>.
                        </p>
                    </div>
                </div>
            </div>
        </form>
        </div>
    <?php endif; ?>
</div>

<script>
function incrementQuantity(productId, maxStock) {
    const inputElement = document.getElementById('quantity_' + productId);
    let currentValue = parseInt(inputElement.value);
    if (currentValue < maxStock) {
        inputElement.value = currentValue + 1;
    }
}

function decrementQuantity(productId) {
    const inputElement = document.getElementById('quantity_' + productId);
    let currentValue = parseInt(inputElement.value);
    if (currentValue > 1) {
        inputElement.value = currentValue - 1;
    }
}
</script>

<?php include 'footer.php'; ?>
