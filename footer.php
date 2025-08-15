</main>
    
    <footer class="footer py-5 mt-5">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-4 col-md-6">
                    <div class="mb-4">
                        <a href="index.php" class="d-flex align-items-center text-decoration-none mb-3">
                            <i class="bi bi-shop text-white me-2" style="font-size: 1.8rem;"></i>
                            <h4 class="text-white m-0">ECommerce Store</h4>
                        </a>
                        <p class="text-white-50">Your one-stop shop for quality products from trusted sellers around the world.</p>
                    </div>
                    <div class="d-flex gap-3 mb-3">
                        <a href="#" class="text-white-50 fs-5"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-white-50 fs-5"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="text-white-50 fs-5"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-white-50 fs-5"><i class="bi bi-linkedin"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <h5 class="text-white mb-4">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-white-50 text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="products.php" class="text-white-50 text-decoration-none">Products</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">About Us</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h5 class="text-white mb-4">Customer Service</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">FAQ</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Shipping Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Return Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h5 class="text-white mb-4">Newsletter</h5>
                    <p class="text-white-50">Subscribe to receive updates on new products and special promotions.</p>
                    <div class="input-group mb-3">
                        <input type="email" class="form-control" placeholder="Your email" aria-label="Your email">
                        <button class="btn btn-light" type="button">Subscribe</button>
                    </div>
                </div>
            </div>
            
            <hr class="mt-4 mb-3 border-secondary">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-white-50 mb-md-0">&copy; <?php echo date('Y'); ?> ECommerce Store. All rights reserved.</p>
                </div>
                <div class="col-md-6">
                    <div class="text-md-end text-white-50">
                        <span class="me-3"><i class="bi bi-credit-card me-2"></i>Secure Payments</span>
                        <span><i class="bi bi-shield-check me-2"></i>Trusted Shopping</span>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Universal Confirmation Modal -->
    <div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center">
                        <div class="confirmation-icon me-3">
                            <i class="bi bi-exclamation-triangle-fill text-warning fs-2"></i>
                        </div>
                        <h5 class="modal-title fw-bold" id="confirmationModalLabel">Confirm Action</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="mb-0" id="confirmationMessage">Are you sure you want to perform this action?</p>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-2"></i>Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmActionBtn">
                        <i class="bi bi-check-lg me-2"></i>Confirm
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-check-circle-fill text-success fs-2"></i>
                        </div>
                        <h5 class="modal-title fw-bold" id="successModalLabel">Success!</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="mb-0" id="successMessage">Action completed successfully!</p>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">
                        <i class="bi bi-check-lg me-2"></i>OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .confirmation-icon {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 193, 7, 0.1);
        }
        
        .modal-content {
            border-radius: 16px;
            overflow: hidden;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        
        .btn {
            border-radius: 25px;
            padding: 8px 20px;
            font-weight: 600;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Universal confirmation function
        function showConfirmModal(message, onConfirm, title = 'Confirm Action', confirmText = 'Confirm', confirmClass = 'btn-danger') {
            document.getElementById('confirmationModalLabel').textContent = title;
            document.getElementById('confirmationMessage').textContent = message;
            
            const confirmBtn = document.getElementById('confirmActionBtn');
            confirmBtn.textContent = confirmText;
            confirmBtn.className = `btn ${confirmClass}`;
            
            // Remove any existing event listeners
            const newConfirmBtn = confirmBtn.cloneNode(true);
            confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);
            
            // Add new event listener
            newConfirmBtn.addEventListener('click', function() {
                const modal = bootstrap.Modal.getInstance(document.getElementById('confirmationModal'));
                modal.hide();
                if (typeof onConfirm === 'function') {
                    onConfirm();
                } else if (typeof onConfirm === 'string') {
                    window.location.href = onConfirm;
                }
            });
            
            const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
            modal.show();
        }

        // Success modal function
        function showSuccessModal(message, title = 'Success!') {
            document.getElementById('successModalLabel').textContent = title;
            document.getElementById('successMessage').textContent = message;
            
            const modal = new bootstrap.Modal(document.getElementById('successModal'));
            modal.show();
        }

        // Specific confirmation functions
        function confirmRemoveFromCart(itemId) {
            showConfirmModal(
                'Are you sure you want to remove this item from your cart?',
                `cart.php?remove=${itemId}`,
                'Remove Item',
                'Remove',
                'btn-warning'
            );
        }

        function confirmClearCart() {
            showConfirmModal(
                'Are you sure you want to remove all items from your cart? This action cannot be undone.',
                'cart.php?remove=all',
                'Clear Cart',
                'Clear All',
                'btn-danger'
            );
        }

        function confirmDeleteProduct(productId) {
            showConfirmModal(
                'Are you sure you want to delete this product? This action cannot be undone and will remove all associated data.',
                function() {
                    window.location.href = `seller_products.php?delete=${productId}`;
                },
                'Delete Product',
                'Delete',
                'btn-danger'
            );
        }

        function confirmMarkShipped(orderId) {
            showConfirmModal(
                'Mark this order as shipped? The customer will be notified.',
                function() {
                    window.location.href = `seller_orders.php?action=ship&order_id=${orderId}`;
                },
                'Mark as Shipped',
                'Mark Shipped',
                'btn-primary'
            );
        }

        function confirmMarkDelivered(orderId) {
            showConfirmModal(
                'Mark this order as delivered? This will complete the order.',
                function() {
                    window.location.href = `seller_orders.php?action=deliver&order_id=${orderId}`;
                },
                'Mark as Delivered',
                'Mark Delivered',
                'btn-success'
            );
        }

        function confirmRemoveFromWishlist(productId) {
            showConfirmModal(
                'Are you sure you want to remove this item from your wishlist?',
                `wishlist.php?remove=${productId}`,
                'Remove from Wishlist',
                'Remove',
                'btn-warning'
            );
        }

        function confirmDeleteReview(productId) {
            showConfirmModal(
                'Are you sure you want to delete your review? This action cannot be undone.',
                function() {
                    document.getElementById('deleteReviewPid').value = productId;
                    document.getElementById('deleteReviewForm').submit();
                },
                'Delete Review',
                'Delete',
                'btn-danger'
            );
        }

        function confirmDeleteUserReview(customerId, productId) {
            showConfirmModal(
                'Are you sure you want to delete this review? This action cannot be undone.',
                function() {
                    window.location.href = `profile.php?delete_review=1&customer_id=${customerId}&product_id=${productId}`;
                },
                'Delete Review',
                'Delete',
                'btn-danger'
            );
        }
    </script>
</body>
</html>
