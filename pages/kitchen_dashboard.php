<?php
require_once '../config/db.php';
require_once '../includes/session.php';

requireRole('kitchen');

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Dashboard - Cafeteria System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/cafeteria-ordering-system/assets/css/style.css">
    <style>
        .kitchen-order-card {
            border-left: 5px solid #f39c12;
            margin-bottom: 15px;
        }
        .kitchen-order-card.pending {
            border-left-color: #f39c12;
        }
        .kitchen-order-card.preparing {
            border-left-color: #3498db;
        }
        .kitchen-order-card.completed {
            border-left-color: #27ae60;
        }
    </style>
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
                        <span class="user-info">Kitchen: <strong><?php echo htmlspecialchars($user['username']); ?></strong></span>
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
            <h1 class="page-title">Kitchen Dashboard</h1>

            <!-- Filter Buttons -->
            <div class="mb-20">
                <button class="btn btn-primary" onclick="filterOrders('pending')">Pending Orders</button>
                <button class="btn btn-warning" onclick="filterOrders('preparing')">Preparing</button>
                <button class="btn btn-success" onclick="filterOrders('completed')">Completed</button>
                <button class="btn btn-secondary" onclick="filterOrders('')">All Orders</button>
            </div>

            <!-- Statistics -->
            <div class="row mb-20">
                <div class="col-md-3">
                    <div class="stat-card warning">
                        <div class="stat-number" id="pending-count">0</div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number" id="preparing-count">0</div>
                        <div class="stat-label">Being Prepared</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card success">
                        <div class="stat-number" id="completed-count">0</div>
                        <div class="stat-label">Completed Today</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number" id="total-count">0</div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                </div>
            </div>

            <!-- Orders Display -->
            <div id="orders-container" class="loading">
                <div class="spinner"></div>
                <p style="text-align: center; margin-top: 10px;">Loading orders...</p>
            </div>
        </div>
    </main>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalOrderId">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalOrderBody">
                    <!-- Content will be filled by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/cafeteria-ordering-system/assets/js/main.js"></script>
    <script>
        let currentFilter = '';

        document.addEventListener('DOMContentLoaded', function() {
            loadOrders();
            // Refresh every 2 seconds for real-time updates
            setInterval(loadOrders, 2000);
        });

        function loadOrders() {
            let url = 'orders.php?action=get_orders';
            if (currentFilter) {
                url += `&status=${currentFilter}`;
            }
            
            apiRequest(url).then(response => {
                if (response.success) {
                    displayKitchenOrders(response.orders);
                    updateStatistics(response.orders);
                }
            });
        }

        function filterOrders(status) {
            currentFilter = status;
            loadOrders();
        }

        function displayKitchenOrders(orders) {
            const container = document.getElementById('orders-container');
            
            if (!orders || orders.length === 0) {
                container.innerHTML = '<div class="alert alert-info">No orders to display</div>';
                return;
            }

            container.innerHTML = '';

            // Group orders by status
            const grouped = {
                pending: [],
                preparing: [],
                completed: []
            };

            orders.forEach(order => {
                if (grouped[order.order_status]) {
                    grouped[order.order_status].push(order);
                }
            });

            // Display pending orders first (most important)
            const displayOrder = (order) => {
                const card = document.createElement('div');
                card.className = `card kitchen-order-card ${order.order_status}`;
                card.innerHTML = `
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong>Order #${order.order_id}</strong>
                                <span style="margin-left: 20px; font-size: 0.9rem;">By: ${sanitize(order.cashier_name)}</span>
                            </div>
                            <span class="order-status status-${order.order_status}">${order.order_status.toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div style="margin-bottom: 15px;">
                            <strong>Time:</strong> ${formatDate(order.created_at)}<br>
                            <button class="btn btn-info btn-sm" onclick="viewKitchenOrderDetails(${order.order_id})">
                                View Items
                            </button>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            ${order.order_status === 'pending' ? `
                                <button class="btn btn-warning btn-sm" onclick="updateOrderStatus(${order.order_id}, 'preparing')">
                                    Start Preparing
                                </button>
                            ` : ''}
                            ${order.order_status === 'preparing' ? `
                                <button class="btn btn-success btn-sm" onclick="updateOrderStatus(${order.order_id}, 'completed')">
                                    Mark Complete
                                </button>
                                <button class="btn btn-warning btn-sm" onclick="updateOrderStatus(${order.order_id}, 'pending')">
                                    Back to Pending
                                </button>
                            ` : ''}
                            ${order.order_status !== 'cancelled' ? `
                                <button class="btn btn-danger btn-sm" onclick="updateOrderStatus(${order.order_id}, 'cancelled')">
                                    Cancel
                                </button>
                            ` : ''}
                        </div>
                    </div>
                `;
                container.appendChild(card);
            };

            // Display in priority order: pending, preparing, completed
            [...grouped.pending, ...grouped.preparing, ...grouped.completed].forEach(displayOrder);
        }

        function updateOrderStatus(orderId, newStatus) {
            if (!confirm(`Mark order as ${newStatus}?`)) return;

            apiRequest('orders.php?action=update_order_status', 'POST', {
                order_id: orderId,
                status: newStatus
            }).then(response => {
                if (response.success) {
                    showNotification('Order status updated', 'success');
                    
                    // Broadcast to all connected clients
                    sendWebSocketMessage({
                        type: 'order_status_updated',
                        order_id: orderId,
                        status: newStatus
                    });
                    
                    loadOrders();
                } else {
                    showNotification(response.message, 'danger');
                }
            });
        }

        function viewKitchenOrderDetails(orderId) {
            apiRequest(`orders.php?action=get_order_details&order_id=${orderId}`).then(response => {
                if (response.success) {
                    displayKitchenOrderDetailsModal(response.order, response.items);
                }
            });
        }

        function displayKitchenOrderDetailsModal(order, items) {
            let itemsHtml = '';
            items.forEach(item => {
                itemsHtml += `
                    <tr>
                        <td>${sanitize(item.item_name)}</td>
                        <td class="text-center">${item.quantity}</td>
                    </tr>
                `;
            });

            document.getElementById('modalOrderId').textContent = `Order #${order.order_id}`;
            document.getElementById('modalOrderBody').innerHTML = `
                <strong>Items to Prepare:</strong>
                <table class="table table-sm mt-3">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${itemsHtml}
                    </tbody>
                </table>
            `;

            const modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
            modal.show();
        }

        function updateStatistics(orders) {
            let pending = 0, preparing = 0, completed = 0;

            const today = new Date().toDateString();
            orders.forEach(order => {
                if (order.order_status === 'pending') pending++;
                else if (order.order_status === 'preparing') preparing++;
                else if (order.order_status === 'completed' && new Date(order.created_at).toDateString() === today) {
                    completed++;
                }
            });

            document.getElementById('pending-count').textContent = pending;
            document.getElementById('preparing-count').textContent = preparing;
            document.getElementById('completed-count').textContent = completed;
            document.getElementById('total-count').textContent = orders.length;
        }
    </script>
</body>
</html>