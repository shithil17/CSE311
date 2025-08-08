<?php
require_once 'config.php';

if (!isLoggedIn() || !isSeller()) {
    redirect('login.php');
}

$conn = getDBConnection();
$seller_id = $_SESSION['user_id'];
$product_id = $_GET['pid'] ?? '';

if (empty($product_id)) {
    $_SESSION['error'] = "No product specified.";
    redirect('seller_dashboard.php');
}

// Verify the product belongs to this seller
$verify_query = "SELECT p.*, s.store_name 
                 FROM PRODUCT p 
                 JOIN STORE s ON p.store_id = s.store_id 
                 WHERE p.pid = ? AND s.seller_id = ?";
$stmt = $conn->prepare($verify_query);
$stmt->execute([$product_id, $seller_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $_SESSION['error'] = "Product not found or you don't have permission to delete it.";
    redirect('seller_dashboard.php');
}

// Check if product has any orders (except 'incart' status)
$orders_check = "SELECT COUNT(*) as order_count 
                 FROM ORDER_ITEM oi 
                 JOIN `ORDER` o ON oi.order_id = o.order_id 
                 WHERE oi.pid = ? AND o.status != 'incart'";
$orders_stmt = $conn->prepare($orders_check);
$orders_stmt->execute([$product_id]);
$order_count = $orders_stmt->fetch(PDO::FETCH_ASSOC)['order_count'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    if ($order_count > 0) {
        $_SESSION['error'] = "Cannot delete product that has been ordered by customers.";
        redirect('seller_dashboard.php');
    }
    
    try {
        $conn->beginTransaction();
        
        // Delete the product (this will cascade to order items in cart due to foreign key)
        $delete_query = "DELETE FROM PRODUCT WHERE pid = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->execute([$product_id]);
        
        // Delete product image if it exists
        if ($product['product_image'] && file_exists("uploads/products/" . $product['product_image'])) {
            unlink("uploads/products/" . $product['product_image']);
        }
        
        $conn->commit();
        $_SESSION['success'] = "Product '{$product['p_name']}' has been deleted successfully.";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error deleting product: " . $e->getMessage();
    }
    
    redirect('seller_dashboard.php');
}

$page_title = 'Delete Product - ECommerce Store';
include 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5><i class="bi bi-exclamation-triangle"></i> Delete Product</h5>
            </div>
            <div class="card-body">
                <?php if ($order_count > 0): ?>
                    <div class="alert alert-warning">
                        <h6><i class="bi bi-info-circle"></i> Cannot Delete Product</h6>
                        <p>This product has been ordered by customers and cannot be deleted. You can edit the product to mark it as out of stock instead.</p>
                        <div class="d-grid gap-2">
                            <a href="edit_product.php?pid=<?php echo urlencode($product_id); ?>" class="btn btn-primary">
                                <i class="bi bi-pencil"></i> Edit Product Instead
                            </a>
                            <a href="seller_dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <h6><i class="bi bi-exclamation-triangle"></i> Warning</h6>
                        <p>You are about to permanently delete this product. This action cannot be undone.</p>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <?php if ($product['product_image']): ?>
                                        <img src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                             alt="Product image" class="img-fluid rounded">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 120px;">
                                            <i class="bi bi-image text-muted fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-8">
                                    <h6><?php echo htmlspecialchars($product['p_name']); ?></h6>
                                    <p class="text-muted small"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                                    <p class="mb-1"><strong>Store:</strong> <?php echo htmlspecialchars($product['store_name']); ?></p>
                                    <p class="mb-1"><strong>Price:</strong> ৳<?php echo number_format($product['price'], 2); ?></p>
                                    <p class="mb-0"><strong>Stock:</strong> <?php echo $product['stock']; ?> units</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST">
                        <div class="d-grid gap-2">
                            <button type="submit" name="confirm_delete" class="btn btn-danger">
                                <i class="bi bi-trash"></i> Yes, Delete Product
                            </button>
                            <a href="seller_dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Cancel
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
