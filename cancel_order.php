<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_order'])) {
    $pdo = getDBConnection();
    $user_id = $_SESSION['user_id'];
    $order_id = sanitize($_POST['order_id']);
    
    // Validate order ID
    if (empty($order_id)) {
        $_SESSION['error'] = "Invalid order ID.";
        redirect('orders.php');
        exit;
    }
    
    try {
        // Verify the order exists and belongs to the current user
        $check_order = $pdo->prepare("SELECT * FROM `ORDER` WHERE order_id = ? AND cust_id = ?");
        $check_order->execute([$order_id, $user_id]);
        $order = $check_order->fetch();
        
        if (!$order) {
            $_SESSION['error'] = "Order not found or you don't have permission to cancel it.";
        } elseif ($order['status'] !== 'processing') {
            $_SESSION['error'] = "Only orders with 'processing' status can be cancelled. This order is currently: " . ucfirst($order['status']);
        } else {
            // Get order items to restore stock
            $items_query = $pdo->prepare("
                SELECT oi.pid, oi.quantity 
                FROM ORDER_ITEM oi 
                WHERE oi.order_id = ?
            ");
            $items_query->execute([$order_id]);
            $order_items = $items_query->fetchAll();
            
            $pdo->beginTransaction();
            
            try {
                // Update order status to cancelled
                $cancel_stmt = $pdo->prepare("UPDATE `ORDER` SET status = 'cancelled', last_updated = NOW() WHERE order_id = ?");
                $cancel_stmt->execute([$order_id]);
                
                // Restore product stock
                foreach ($order_items as $item) {
                    $restore_stock = $pdo->prepare("UPDATE PRODUCT SET stock = stock + ? WHERE pid = ?");
                    $restore_stock->execute([$item['quantity'], $item['pid']]);
                }
                
                $pdo->commit();
                $_SESSION['success'] = "Order cancelled successfully. Product stock has been restored.";
                
            } catch (Exception $e) {
                $pdo->rollback();
                $_SESSION['error'] = "Failed to cancel order: " . $e->getMessage();
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    // Determine redirect location
    $redirect_to = isset($_POST['redirect_to']) ? sanitize($_POST['redirect_to']) : 'orders';
    
    if ($redirect_to === 'order_details') {
        redirect('order_details.php?order_id=' . urlencode($order_id));
    } else {
        redirect('orders.php');
    }
} else {
    // Invalid request
    $_SESSION['error'] = "Invalid request.";
    redirect('orders.php');
}
?>
