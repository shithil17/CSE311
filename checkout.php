<?php
require_once 'config.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'Checkout - ECommerce Store';

if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = "Your cart is empty!";
    redirect('cart.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    $user_id = $_SESSION['user_id'];
    
    // Calculate total
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Generate unique order ID
        $order_id = uniqid('order_', true);
        
        // Create order
        $order_stmt = $conn->prepare("INSERT INTO `ORDER` (order_id, cust_id, status) VALUES (?, ?, 'processing')");
        $order_stmt->bind_param("ss", $order_id, $user_id);
        $order_stmt->execute();
        
        // Add order items and update stock
        foreach ($_SESSION['cart'] as $pid => $item) {
            // Check stock availability
            $stock_check = $conn->prepare("SELECT stock FROM PRODUCT WHERE pid = ?");
            $stock_check->bind_param("s", $pid);
            $stock_check->execute();
            $stock_result = $stock_check->get_result();
            
            if ($stock_result->num_rows == 0) {
                throw new Exception("Product not found");
            }
            
            $stock_data = $stock_result->fetch_assoc();
            if ($stock_data['stock'] < $item['quantity']) {
                throw new Exception("Insufficient stock for " . $item['product_name']);
            }
            
            // Add order item
            $item_stmt = $conn->prepare("INSERT INTO ORDER_ITEM (order_id, pid, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $item_stmt->bind_param("ssid", $order_id, $pid, $item['quantity'], $item['price']);
            $item_stmt->execute();
            
            // Update stock
            $new_stock = $stock_data['stock'] - $item['quantity'];
            $update_stock = $conn->prepare("UPDATE PRODUCT SET stock = ? WHERE pid = ?");
            $update_stock->bind_param("is", $new_stock, $pid);
            $update_stock->execute();
        }
        
        // Commit transaction
        $conn->commit();
        
        // Clear cart
        unset($_SESSION['cart']);
        
        $_SESSION['success'] = "Order placed successfully! Order ID: #$order_id";
        redirect('orders.php');
        
    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        $_SESSION['error'] = "Failed to place order: " . $e->getMessage();
    }
    
    $conn->close();
}

include 'header.php';

// Calculate total
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>

<div class="row">
    <div class="col-md-8">
        <h2>Checkout</h2>
        
        <div class="card mb-4">
            <div class="card-header">
                <h5>Order Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-active">
                                <th colspan="3">Total</th>
                                <th>$<?php echo number_format($total, 2); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Place Order</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Order Total: $<?php echo number_format($total, 2); ?></strong>
                </div>
                
                <form method="POST">
                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-info-circle"></i>
                            This is a demo checkout. Your order will be placed with processing status.
                        </small>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-circle"></i> Place Order
                        </button>
                        <a href="cart.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Cart
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
