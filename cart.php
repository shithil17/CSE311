<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'Shopping Cart - ECommerce Store';
include 'header.php';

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

<h2>Shopping Cart</h2>

<?php if (empty($cart_items)): ?>
    <div class="alert alert-info text-center">
        <h4>Your cart is empty</h4>
        <p>Add some products to your cart to get started!</p>
        <a href="products.php" class="btn btn-primary">Shop Now</a>
    </div>
<?php else: ?>
    <form method="POST">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                                                    <tbody>
                            <?php foreach ($cart_items as $item): ?>
                                <?php
                                $subtotal = $item['unit_price'] * $item['quantity'];
                                $total += $subtotal;
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo displayImage($item['product_image']); ?>" 
                                                 class="me-3" style="width: 60px; height: 60px; object-fit: cover;" 
                                                 alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                                            <strong><?php echo htmlspecialchars($item['p_name']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo formatPrice($item['unit_price']); ?></td>
                                    <td>
                                        <input type="number" class="form-control" style="width: 80px;" 
                                               name="quantities[<?php echo $item['pid']; ?>]" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="0" max="<?php echo $item['stock']; ?>">
                                    </td>
                                    <td><?php echo formatPrice($subtotal); ?></td>
                                    <td>
                                        <a href="cart.php?remove=<?php echo $item['pid']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Remove this item from cart?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-active">
                                <th colspan="3">Total</th>
                                <th><?php echo formatPrice($total); ?></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div>
                        <button type="submit" name="update_cart" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-clockwise"></i> Update Cart
                        </button>
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                    <div>
                        <button type="submit" name="checkout" class="btn btn-success btn-lg">
                            <i class="bi bi-credit-card"></i> Proceed to Checkout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
