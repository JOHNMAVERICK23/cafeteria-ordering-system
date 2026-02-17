<?php
require_once '../config/db.php';
require_once '../includes/session.php';

requireRole('cashier');

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordering - Cafeteria System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/cafeteria-ordering-system/assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Cafeteria System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="user-info">Cashier: <strong><?php echo htmlspecialchars($user['username']); ?></strong></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/cafeteria-ordering-system/logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main>
        <div class="container-main">
            <h1 class="page-title">Place Order</h1>

            <div class="row">
                <!-- Menu Section -->
                <div class="col-lg-8">
                    <div class="card mb-20">
                        <div class="card-header">
                            Available Menu Items
                        </div>
                        <div class="card-body">
                            <div id="menu-container" class="loading">
                                <div class="spinner"></div>
                                <p style="text-align: center; margin-top: 10px;">Loading menu...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cart Section -->
                <div class="col-lg-4">
                    <div class="cart-container">
                        <div class="cart-header">
                            🛒 Order Cart
                        </div>
                        <div id="cart-items" class="cart-empty">Your cart is empty</div>
                        
                        <div class="cart-summary">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span id="cart-subtotal">₱0.00</span>
                            </div>
                            <div class="summary-row">
                                <span>Tax (5%):</span>
                                <span id="cart-tax">₱0.00</span>
                            </div>
                            <div class="summary-row total">
                                <span>Total:</span>
                                <span id="cart-total">₱0.00</span>
                            </div>
                        </div>

                        <div style="margin-top: 20px;">
                            <label class="form-label">Payment Method</label>
                            <select class="form-select" id="payment-method">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                            </select>
                        </div>

                        <button class="btn btn-success btn-lg btn-block" onclick="placeOrder()" style="margin-top: 20px; width: 100%;">
                            Place Order
                        </button>
                        <button class="btn btn-secondary btn-block" onclick="clearCart()" style="margin-top: 10px; width: 100%;">
                            Clear Cart
                        </button>
                    </div>
                </div>
            </div>

            <!-- Recent Orders Section -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            Recent Orders
                        </div>
                        <div class="card-body">
                            <div id="recent-orders" class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/cafeteria-ordering-system/assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Load menu
            getMenu().then(response => {
                if (response.success) {
                    displayMenu(response.menu);
                }
            });

            // Load recent orders
            refreshOrdersList();

            // Update cart totals when modified
            setInterval(updateCartTotals, 100);

            // Set up real-time updates (optional - polling fallback)
            setInterval(refreshOrdersList, 5000);
        });

        // Override displayOrders to use different element ID
        function refreshOrdersList() {
            getOrders().then(response => {
                if (response.success) {
                    displayOrdersAsTable(response.orders.slice(0, 5));
                }
            });
        }

        function displayOrdersAsTable(orders) {
            const container = document.getElementById('recent-orders');
            
            if (!orders || orders.length === 0) {
                container.innerHTML = '<div class="alert alert-info">No orders yet</div>';
                return;
            }

            let html = '<table class="table table-sm"><thead><tr><th>Order #</th><th>Status</th><th>Total</th><th>Time</th><th>Action</th></tr></thead><tbody>';
            
            orders.forEach(order => {
                html += `
                    <tr>
                        <td>#${order.order_id}</td>
                        <td><span class="order-status status-${order.order_status}">${order.order_status.toUpperCase()}</span></td>
                        <td>₱${parseFloat(order.order_total).toFixed(2)}</td>
                        <td>${formatDate(order.created_at)}</td>
                        <td><button class="btn btn-primary btn-sm" onclick="viewOrderDetails(${order.order_id})">View</button></td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            container.innerHTML = html;
        }

        function placeOrder() {
            const paymentMethod = document.getElementById('payment-method').value;
            
            apiRequest('orders.php?action=place_order', 'POST', {
                items: cart,
                payment_method: paymentMethod
            }).then(response => {
                if (response.success) {
                    showNotification(`Order #${response.order_id} placed successfully!`, 'success');
                    
                    // Broadcast to all connected clients
                    sendWebSocketMessage({
                        type: 'order_placed',
                        order_id: response.order_id,
                        total: response.total
                    });
                    
                    clearCart();
                    refreshOrdersList();
                } else {
                    showNotification(response.message || 'Failed to place order', 'danger');
                }
            });
        }

        function printReceipt(orderId, items, total) {
    const receipt = `
        =========================
        CAFETERIA RECEIPT
        Order #${orderId}
        Date: ${new Date().toLocaleString()}
        =========================
        ${items.map(i => `${i.item_name} x${i.quantity} = ₱${(i.price * i.quantity).toFixed(2)}`).join('\n')}
        =========================
        TOTAL: ₱${total.toFixed(2)}
        =========================
    `;
    alert(receipt); // or use window.print()
}

        function updateCartTotals() {
            let subtotal = 0;
            cart.forEach(item => {
                subtotal += item.price * item.quantity;
            });

            const tax = subtotal * 0.05;
            const total = subtotal + tax;

            document.getElementById('cart-subtotal').textContent = '₱' + subtotal.toFixed(2);
            document.getElementById('cart-tax').textContent = '₱' + tax.toFixed(2);
            document.getElementById('cart-total').textContent = '₱' + total.toFixed(2);
        }
    </script>
</body>
</html>