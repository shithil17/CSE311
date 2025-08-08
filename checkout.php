<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

$page_title = 'Checkout - ECommerce Store';

$pdo = getDBConnection();
$customer_id = $_SESSION['user_id'];

// Get cart items from database
$cart_query = "SELECT oi.*, p.p_name, p.price, p.stock, p.product_image
               FROM ORDER_ITEM oi
               JOIN `ORDER` o ON oi.order_id = o.order_id
               JOIN PRODUCT p ON oi.pid = p.pid
               WHERE o.cust_id = ? AND o.status = 'incart'";
$stmt = $pdo->prepare($cart_query);
$stmt->execute([$customer_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    // Clear checkout session variables if cart is empty
    unset($_SESSION['checkout_discount_amount']);
    unset($_SESSION['checkout_points_to_redeem']);

    $_SESSION['error'] = "Your cart is empty!";
    redirect('cart.php');
}

// Get customer's current points
$points_stmt = $pdo->prepare("SELECT points FROM CUSTOMER WHERE user_id = ?");
$points_stmt->execute([$customer_id]);
$customer_data = $points_stmt->fetch();
$current_points = $customer_data['points'] ?? 0;

// Handle discount redemption
// Get discount values from session if they exist
$discount_amount = $_SESSION['checkout_discount_amount'] ?? 0;
$points_to_redeem = $_SESSION['checkout_points_to_redeem'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['redeem_points'])) {
    $redeem_option = intval($_POST['redeem_option']);

    // Reset discount values
    $discount_amount = 0;
    $points_to_redeem = 0;

    switch ($redeem_option) {
        case 500:
            if ($current_points >= 500) {
                $discount_amount = 100;
                $points_to_redeem = 500;
            }
            break;
        case 1000:
            if ($current_points >= 1000) {
                $discount_amount = 500;
                $points_to_redeem = 1000;
            }
            break;
        case 5000:
            if ($current_points >= 5000) {
                $discount_amount = 3000;
                $points_to_redeem = 5000;
            }
            break;
    }

    // Store discount values in session
    $_SESSION['checkout_discount_amount'] = $discount_amount;
    $_SESSION['checkout_points_to_redeem'] = $points_to_redeem;

    // Redirect to prevent form resubmission issues
    redirect('checkout.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    // Get discount information from session
    $discount_amount = $_SESSION['checkout_discount_amount'] ?? 0;
    $points_to_redeem = $_SESSION['checkout_points_to_redeem'] ?? 0;

    // Calculate total
    $subtotal = 0;
    foreach ($cart_items as $item) {
        $subtotal += $item['unit_price'] * $item['quantity'];
    }

    // Apply discount if any
    $final_total = $subtotal - $discount_amount;

    // Ensure total doesn't go below 0
    if ($final_total < 0) {
        $final_total = 0;
    }

    // Start transaction
    try {
        error_log("Starting transaction for customer: $customer_id");
        $pdo->beginTransaction();

        // Get the current cart order ID
        $cart_order_stmt = $pdo->prepare("SELECT order_id FROM `ORDER` WHERE cust_id = ? AND status = 'incart'");
        $cart_order_stmt->execute([$customer_id]);
        $cart_order = $cart_order_stmt->fetch();

        if (!$cart_order) {
            throw new Exception("Cart not found");
        }

        $order_id = $cart_order['order_id'];
        error_log("Processing order ID: $order_id");

        // Check stock availability and update atomically
        foreach ($cart_items as $item) {
            error_log("Updating stock for product {$item['pid']}, quantity: {$item['quantity']}");

            $update_stock = $pdo->prepare("UPDATE PRODUCT SET stock = stock - ? WHERE pid = ? AND stock >= ?");
            $update_stock->execute([$item['quantity'], $item['pid'], $item['quantity']]);

            if ($update_stock->rowCount() == 0) {
                throw new Exception("Not enough stock for " . $item['p_name']);
            }
            error_log("Stock updated successfully for product {$item['pid']}");
        }

        // Update order status from 'incart' to 'processing' and set the final total amount
        error_log("Updating order status and total amount: $final_total");
        $update_order = $pdo->prepare("UPDATE `ORDER` SET status = 'processing', total_amount = ? WHERE order_id = ?");
        $update_order->execute([$final_total, $order_id]);
        error_log("Order updated successfully");

        // Deduct redeemed points if any (atomic operation)
        if ($points_to_redeem > 0) {
            error_log("Deducting points: $points_to_redeem for customer: $customer_id");
            $update_points = $pdo->prepare("UPDATE CUSTOMER SET points = points - ? WHERE user_id = ? AND points >= ?");
            $update_points->execute([$points_to_redeem, $customer_id, $points_to_redeem]);

            if ($update_points->rowCount() == 0) {
                throw new Exception("Insufficient points available for redemption");
            }
            error_log("Points deducted successfully");
        }

        // Add points to customer for this purchase (1 point per 10 taka spent on final total)
        $points_to_add = calculatePoints($final_total);
        if ($points_to_add > 0) {
            error_log("Adding new points: $points_to_add for customer: $customer_id");
            $update_new_points = $pdo->prepare("UPDATE CUSTOMER SET points = points + ? WHERE user_id = ?");
            $update_new_points->execute([$points_to_add, $customer_id]);
            error_log("Points added successfully");
        }

        // Commit transaction
        error_log("Committing transaction");
        $pdo->commit();

        // Clear checkout session variables
        unset($_SESSION['checkout_discount_amount']);
        unset($_SESSION['checkout_points_to_redeem']);

        $success_message = "Order placed successfully! Order ID: #$order_id";
        if ($discount_amount > 0) {
            $success_message .= " You saved " . formatPrice($discount_amount) . " with your points!";
        }
        if ($points_to_add > 0) {
            $success_message .= " You earned $points_to_add new points!";
        }

        $_SESSION['success'] = $success_message;
        error_log("Order completed successfully: $success_message");
        redirect('orders.php');

    } catch (Exception $e) {
        // Rollback transaction
        error_log("Transaction failed: " . $e->getMessage());
        $pdo->rollback();

        // Clear checkout session variables on error
        unset($_SESSION['checkout_discount_amount']);
        unset($_SESSION['checkout_points_to_redeem']);

        $_SESSION['error'] = "Failed to place order: " . $e->getMessage();
        redirect('checkout.php');
    }
}

include 'header.php';

// Calculate subtotal
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['unit_price'] * $item['quantity'];
}

// Calculate final total with discount
$final_total = $subtotal - $discount_amount;
if ($final_total < 0) {
    $final_total = 0;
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
                            <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo displayImage($item['product_image']); ?>" class="me-3"
                                                style="width: 50px; height: 50px; object-fit: cover;"
                                                alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                                            <?php echo htmlspecialchars($item['p_name']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo formatPrice($item['unit_price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo formatPrice($item['unit_price'] * $item['quantity']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3">Subtotal</th>
                                <th><?php echo formatPrice($subtotal); ?></th>
                            </tr>
                            <?php if ($discount_amount > 0): ?>
                                <tr class="text-success">
                                    <th colspan="3">Points Discount (-<?php echo $points_to_redeem; ?> points)</th>
                                    <th>-<?php echo formatPrice($discount_amount); ?></th>
                                </tr>
                            <?php endif; ?>
                            <tr class="table-active">
                                <th colspan="3">Final Total</th>
                                <th><?php echo formatPrice($final_total); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Points & Discount Section -->
        <div class="card mb-3">
            <div class="card-header">
                <h5><i class="bi bi-star-fill text-warning"></i> Your Points</h5>
            </div>
            <div class="card-body">
                <p class="mb-3">
                    <strong>Current Points: <?php echo number_format($current_points); ?></strong>
                </p>

                <?php if ($current_points >= 500): ?>
                    <form method="POST" class="mb-3">
                        <h6>Redeem Points for Discount:</h6>

                        <?php if ($current_points >= 5000): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="redeem_option" value="5000" id="redeem5000"
                                    <?php echo ($points_to_redeem == 5000) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="redeem5000">
                                    <strong class="text-success">5000 points = ৳3000 discount</strong>
                                </label>
                            </div>
                        <?php endif; ?>

                        <?php if ($current_points >= 1000): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="redeem_option" value="1000" id="redeem1000"
                                    <?php echo ($points_to_redeem == 1000) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="redeem1000">
                                    <strong class="text-primary">1000 points = ৳500 discount</strong>
                                </label>
                            </div>
                        <?php endif; ?>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="redeem_option" value="500" id="redeem500"
                                <?php echo ($points_to_redeem == 500) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="redeem500">
                                <strong class="text-info">500 points = ৳100 discount</strong>
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="redeem_option" value="0" id="redeem0" <?php echo ($points_to_redeem == 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="redeem0">
                                No discount (save points)
                            </label>
                        </div>

                        <button type="submit" name="redeem_points" class="btn btn-outline-warning btn-sm w-100">
                            <i class="bi bi-arrow-clockwise"></i> Update Discount
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-info-circle"></i>
                            You need at least 500 points to redeem discounts.
                            <br><strong>Next milestone:</strong> <?php echo 500 - $current_points; ?> more points for ৳100
                            discount.
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Placement -->
        <div class="card">
            <div class="card-header">
                <h5>Place Order</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    <?php if ($discount_amount > 0): ?>
                        <div class="d-flex justify-content-between text-success">
                            <span>Discount:</span>
                            <span>-<?php echo formatPrice($discount_amount); ?></span>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Final Total:</strong>
                        <strong><?php echo formatPrice($final_total); ?></strong>
                    </div>
                </div>

                <form method="POST">
                    <!-- Pass the discount info as hidden fields -->
                    <input type="hidden" name="discount_amount" value="<?php echo $discount_amount; ?>">
                    <input type="hidden" name="points_to_redeem" value="<?php echo $points_to_redeem; ?>">

                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-info-circle"></i>
                            You will earn <?php echo calculatePoints($final_total); ?> points from this purchase!
                        </small>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" name="place_order" class="btn btn-success btn-lg">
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