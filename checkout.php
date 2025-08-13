<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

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

$page_title = 'Checkout - ECommerce Store';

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

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0"><i class="bi bi-credit-card me-2 text-primary"></i>Checkout</h2>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Checkout</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-bag-check me-2"></i>Order Summary</h5>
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
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                    <tr class="border-bottom">
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-light rounded p-2 me-3">
                                                    <img src="<?php echo displayImage($item['product_image']); ?>"
                                                        class="rounded"
                                                        style="width: 60px; height: 60px; object-fit: contain;"
                                                        alt="<?php echo htmlspecialchars($item['p_name']); ?>">
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold mb-1">
                                                        <?php echo htmlspecialchars($item['p_name']); ?></h6>
                                                    <p class="text-muted small mb-0">Qty: <?php echo $item['quantity']; ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3"><?php echo formatPrice($item['unit_price']); ?></td>
                                        <td class="py-3"><?php echo $item['quantity']; ?></td>
                                        <td class="py-3 fw-bold">
                                            <?php echo formatPrice($item['unit_price'] * $item['quantity']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold"><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    <?php if ($discount_amount > 0): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 text-success">
                            <span>Points Discount (-<?php echo $points_to_redeem; ?> points)</span>
                            <span class="fw-bold">-<?php echo formatPrice($discount_amount); ?></span>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="h5 mb-0">Total</span>
                        <span class="h5 mb-0 text-primary fw-bold"><?php echo formatPrice($final_total); ?></span>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-truck me-2"></i>Shipping Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                        <div>
                            Your order will be delivered to your registered address. Cash on delivery is available.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Points & Discount Section -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Your Reward Points</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-light rounded-circle p-3 me-3">
                            <i class="bi bi-coin fs-3 text-warning"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-0">Available Points</p>
                            <h4 class="fw-bold mb-0"><?php echo number_format($current_points); ?></h4>
                        </div>
                    </div>

                    <?php if ($current_points >= 500): ?>
                        <form method="POST" class="mb-3">
                            <h6 class="fw-bold mb-3">Redeem Points for Discount:</h6>

                            <?php if ($current_points >= 5000): ?>
                                <div
                                    class="form-check custom-radio mb-3 border rounded p-3 <?php echo ($points_to_redeem == 5000) ? 'border-success bg-success bg-opacity-10' : ''; ?>">
                                    <input class="form-check-input" type="radio" name="redeem_option" value="5000"
                                        id="redeem5000" <?php echo ($points_to_redeem == 5000) ? 'checked' : ''; ?>>
                                    <label class="form-check-label w-100" for="redeem5000">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="d-block fw-bold text-success">5000 points</span>
                                                <small class="text-muted">Premium discount</small>
                                            </div>
                                            <span class="badge bg-success">৳3000 OFF</span>
                                        </div>
                                    </label>
                                </div>
                            <?php endif; ?>

                            <?php if ($current_points >= 1000): ?>
                                <div
                                    class="form-check custom-radio mb-3 border rounded p-3 <?php echo ($points_to_redeem == 1000) ? 'border-primary bg-primary bg-opacity-10' : ''; ?>">
                                    <input class="form-check-input" type="radio" name="redeem_option" value="1000"
                                        id="redeem1000" <?php echo ($points_to_redeem == 1000) ? 'checked' : ''; ?>>
                                    <label class="form-check-label w-100" for="redeem1000">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="d-block fw-bold text-primary">1000 points</span>
                                                <small class="text-muted">Standard discount</small>
                                            </div>
                                            <span class="badge bg-primary">৳500 OFF</span>
                                        </div>
                                    </label>
                                </div>
                            <?php endif; ?>

                            <div
                                class="form-check custom-radio mb-3 border rounded p-3 <?php echo ($points_to_redeem == 500) ? 'border-info bg-info bg-opacity-10' : ''; ?>">
                                <input class="form-check-input" type="radio" name="redeem_option" value="500" id="redeem500"
                                    <?php echo ($points_to_redeem == 500) ? 'checked' : ''; ?>>
                                <label class="form-check-label w-100" for="redeem500">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="d-block fw-bold text-info">500 points</span>
                                            <small class="text-muted">Basic discount</small>
                                        </div>
                                        <span class="badge bg-info">৳100 OFF</span>
                                    </div>
                                </label>
                            </div>

                            <div
                                class="form-check custom-radio mb-3 border rounded p-3 <?php echo ($points_to_redeem == 0) ? 'border-secondary bg-light' : ''; ?>">
                                <input class="form-check-input" type="radio" name="redeem_option" value="0" id="redeem0"
                                    <?php echo ($points_to_redeem == 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label w-100" for="redeem0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="d-block fw-bold">No discount</span>
                                            <small class="text-muted">Save points for later</small>
                                        </div>
                                        <span class="badge bg-secondary">0 OFF</span>
                                    </div>
                                </label>
                            </div>

                            <button type="submit" name="redeem_points" class="btn btn-primary w-100 py-2 mt-2">
                                <i class="bi bi-arrow-repeat me-2"></i>Update Discount
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-light border">
                            <div class="d-flex">
                                <i class="bi bi-info-circle text-primary me-2 fs-5"></i>
                                <div>
                                    <p class="mb-2">You need at least 500 points to redeem discounts.</p>
                                    <div class="progress mb-2" style="height: 8px;">
                                        <div class="progress-bar bg-primary" role="progressbar"
                                            style="width: <?php echo ($current_points / 500) * 100; ?>%"
                                            aria-valuenow="<?php echo $current_points; ?>" aria-valuemin="0"
                                            aria-valuemax="500">
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <strong>Next milestone:</strong> <?php echo 500 - $current_points; ?> more points
                                        for ৳100 discount
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order Placement -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-check-circle me-2"></i>Complete Order</h5>
                </div>
                <div class="card-body p-4">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        <?php if ($discount_amount > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Discount</span>
                                <span>-<?php echo formatPrice($discount_amount); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Shipping</span>
                            <span class="text-success">Free</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <span class="fw-bold">Total</span>
                            <span class="fw-bold text-primary h5 mb-0"><?php echo formatPrice($final_total); ?></span>
                        </div>
                    </div>

                    <form method="POST">
                        <!-- Pass the discount info as hidden fields -->
                        <input type="hidden" name="discount_amount" value="<?php echo $discount_amount; ?>">
                        <input type="hidden" name="points_to_redeem" value="<?php echo $points_to_redeem; ?>">

                        <div class="alert alert-light border mb-4">
                            <div class="d-flex">
                                <i class="bi bi-gift text-primary me-2 fs-5"></i>
                                <div>
                                    <p class="mb-0">You will earn <strong
                                            class="text-primary"><?php echo calculatePoints($final_total); ?>
                                            points</strong> from this purchase!</p>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="place_order" class="btn btn-primary btn-lg py-3">
                                <i class="bi bi-check-circle me-2"></i>Place Order
                            </button>
                            <a href="cart.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to Cart
                            </a>
                        </div>

                        <div class="mt-3 text-center">
                            <small class="text-muted">
                                <i class="bi bi-shield-check me-1"></i> Secure Checkout
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>