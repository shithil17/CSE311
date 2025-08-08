<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'Shopping Cart - ECommerce Store';
include 'header.php';

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantities'] as $pid => $quantity) {
            $pid = intval($pid);
            $quantity = intval($quantity);
            
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                if (isset($_SESSION['cart'][$pid])) {
                    $_SESSION['cart'][$pid]['quantity'] = $quantity;
                }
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
    $pid = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$pid])) {
        unset($_SESSION['cart'][$pid]);
        $_SESSION['success'] = "Item removed from cart!";
        redirect('cart.php');
    }
}

$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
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
                            <?php foreach ($cart_items as $pid => $item): ?>
                                <?php
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                    </td>
                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                    <td>
                                        <input type="number" class="form-control" style="width: 80px;" 
                                               name="quantities[<?php echo $pid; ?>]" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" max="100">
                                    </td>
                                    <td>$<?php echo number_format($subtotal, 2); ?></td>
                                    <td>
                                        <a href="cart.php?remove=<?php echo $pid; ?>" 
                                           class="btn btn-sm btn-outline-danger"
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
                                <th>$<?php echo number_format($total, 2); ?></th>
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
