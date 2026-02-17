<?php
require_once '../config/db.php';
require_once '../includes/session.php';

requireRole('admin');

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Cafeteria System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/cafeteria-ordering-system/assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">🍽️ Cafeteria System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="user-info">Admin: <strong><?php echo htmlspecialchars($user['username']); ?></strong></span>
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
            <h1 class="page-title">Admin Dashboard</h1>

            <!-- Statistics -->
            <div class="row mb-20">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number" id="stat-orders">0</div>
                        <div class="stat-label">Orders Today</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card success">
                        <div class="stat-number" id="stat-revenue">₱0</div>
                        <div class="stat-label">Revenue Today</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card warning">
                        <div class="stat-number" id="stat-pending">0</div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card danger">
                        <div class="stat-number" id="stat-stock">0</div>
                        <div class="stat-label">Low Stock Items</div>
                    </div>
                </div>
            </div>

            <!-- Tabs for Management -->
            <ul class="nav nav-tabs mb-20" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" href="#overview" data-bs-toggle="tab">Overview</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#menu" data-bs-toggle="tab">Menu Items</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#users" data-bs-toggle="tab">Users</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#inventory" data-bs-toggle="tab">Inventory</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#reports" data-bs-toggle="tab">Reports</a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- Overview Tab -->
                <div id="overview" class="tab-pane fade show active">
                    <div class="card">
                        <div class="card-header">Recent Orders</div>
                        <div class="card-body">
                            <div id="recent-orders-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Menu Items Tab -->
                <div id="menu" class="tab-pane fade">
                    <div class="card mb-20">
                        <div class="card-header">
                            <button class="btn btn-success btn-sm" onclick="showAddMenuModal()">+ Add New Item</button>
                        </div>
                        <div class="card-body">
                            <div id="menu-items-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Users Tab -->
                <div id="users" class="tab-pane fade">
                    <div class="card mb-20">
                        <div class="card-header">
                            <button class="btn btn-success btn-sm" onclick="showAddUserModal()">+ Add New User</button>
                        </div>
                        <div class="card-body">
                            <div id="users-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Inventory Tab -->
                <div id="inventory" class="tab-pane fade">
                    <div class="card">
                        <div class="card-header">Stock Levels</div>
                        <div class="card-body">
                            <div id="inventory-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Reports Tab -->
                <div id="reports" class="tab-pane fade">
                    <div class="card">
                        <div class="card-header">Sales Reports</div>
                        <div class="card-body">
                            <div id="reports-list"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Menu Item Modal -->
<div class="modal fade" id="addMenuModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Menu Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addMenuForm">
                    <div class="mb-3">
                        <label class="form-label">Item Name</label>
                        <input type="text" class="form-control" name="item_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category" required>
                            <option value="">Select Category</option>
                            <option value="Main Course">Main Course</option>
                            <option value="Appetizer">Appetizer</option>
                            <option value="Beverage">Beverage</option>
                            <option value="Dessert">Dessert</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price (₱)</label>
                        <input type="number" class="form-control" name="price" step="0.01" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitAddMenu()">Add Item</button>
            </div>
        </div>
    </div>
</div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="cashier">Cashier</option>
                                <option value="kitchen">Kitchen Staff</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitAddUser()">Add User</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/cafeteria-ordering-system/assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadDashboardData();
            setInterval(loadDashboardData, 30000); // Refresh every 30 seconds
        });

        function loadDashboardData() {
            loadStatistics();
            loadRecentOrders();
            loadMenuItems();
            loadUsers();
            loadInventory();
            loadReports();
        }

        function loadStatistics() {
            apiRequest('admin.php?action=get_dashboard_stats').then(response => {
                if (response.success && response.stats) {
                    document.getElementById('stat-orders').textContent = response.stats.orders_today;
                    document.getElementById('stat-revenue').textContent = '₱' + response.stats.revenue_today;
                    document.getElementById('stat-pending').textContent = response.stats.pending_orders;
                    document.getElementById('stat-stock').textContent = response.stats.low_stock_items;
                }
            });
        }

        function loadRecentOrders() {
            getOrders().then(response => {
                if (response.success) {
                    let html = '<table class="table table-sm"><thead><tr><th>Order #</th><th>Cashier</th><th>Total</th><th>Status</th><th>Time</th></tr></thead><tbody>';
                    response.orders.slice(0, 10).forEach(order => {
                        html += `
                            <tr>
                                <td>#${order.order_id}</td>
                                <td>${sanitize(order.cashier_name || 'N/A')}</td>
                                <td>₱${parseFloat(order.order_total).toFixed(2)}</td>
                                <td><span class="order-status status-${order.order_status}">${order.order_status}</span></td>
                                <td>${formatDate(order.created_at)}</td>
                            </tr>
                        `;
                    });
                    html += '</tbody></table>';
                    document.getElementById('recent-orders-list').innerHTML = html;
                }
            });
        }

        function loadMenuItems() {
            apiRequest('admin.php?action=get_menu_items').then(response => {
                if (response.success && response.items) {
                    let html = '<table class="table"><thead><tr><th>Item Name</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
                    response.items.forEach(item => {
                        html += `
                            <tr>
                                <td>${sanitize(item.item_name)}</td>
                                <td>${sanitize(item.category)}</td>
                                <td>₱${parseFloat(item.price).toFixed(2)}</td>
                                <td><span class="badge bg-${item.availability === 'available' ? 'success' : 'danger'}">${item.availability}</span></td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="editMenuItem(${item.item_id})">Edit</button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteMenuItem(${item.item_id})">Delete</button>
                                </td>
                            </tr>
                        `;
                    });
                    html += '</tbody></table>';
                    document.getElementById('menu-items-list').innerHTML = html;
                }
            });
        }

        function loadUsers() {
            apiRequest('admin.php?action=get_users').then(response => {
                if (response.success && response.users) {
                    let html = '<table class="table"><thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
                    response.users.forEach(user => {
                        html += `
                            <tr>
                                <td>${sanitize(user.username)}</td>
                                <td>${sanitize(user.email)}</td>
                                <td><span class="badge bg-info">${user.role}</span></td>
                                <td><span class="badge bg-${user.status === 'active' ? 'success' : 'danger'}">${user.status}</span></td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="editUser(${user.user_id})">Edit</button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteUser(${user.user_id})">Delete</button>
                                </td>
                            </tr>
                        `;
                    });
                    html += '</tbody></table>';
                    document.getElementById('users-list').innerHTML = html;
                }
            });
        }

        function loadInventory() {
    apiRequest('admin.php?action=get_inventory').then(response => {
        if (response.success && response.inventory) {
            displayInventory(response.inventory);
        }
    });
}

function displayInventory(inventory) {
    let html = `
        <div class="mb-3">
            <button class="btn btn-success" onclick="showAddMenuItemModal()">
                <i class="bi bi-plus-circle"></i> Add New Menu Item
            </button>
        </div>
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Available</th>
                    <th>Sold</th>
                    <th>Reorder Level</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    inventory.forEach(item => {
        const statusClass = item.low_stock ? 'danger' : 'success';
        const statusText = item.low_stock ? 'LOW STOCK' : 'OK';
        
        html += `
            <tr>
                <td>${sanitize(item.item_name)}</td>
                <td>${sanitize(item.category)}</td>
                <td>₱${parseFloat(item.price).toFixed(2)}</td>
                <td>
                    <span id="qty-${item.inventory_id}">${item.quantity_available}</span>
                </td>
                <td>${item.quantity_sold}</td>
                <td>
                    <span id="reorder-${item.inventory_id}">${item.reorder_level}</span>
                </td>
                <td><span class="badge bg-${statusClass}">${statusText}</span></td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="editInventory(${item.inventory_id})">
                        Edit Stock
                    </button>
                
                </td>
            </tr>
        `;
    });
    
    html += '</tbody></table>';
    document.getElementById('inventory-list').innerHTML = html;
}

    function loadReports(startDate = '', endDate = '') {
    let url = 'admin.php?action=get_sales_report';
    
    // Add date filters if provided
    if (startDate && endDate) {
        url += `&start_date=${startDate}&end_date=${endDate}`;
    }
    
    apiRequest(url).then(response => {
        if (response.success && response.reports) {
            displayReports(response);
        } else {
            document.getElementById('reports-list').innerHTML = '<div class="alert alert-warning">No reports available</div>';
        }
    });
}
              function displayReports(data) {
    const reports = data.reports;
    const totals = data.totals;
    const topItems = data.top_items || [];
    
    let html = `
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Date Range: ${data.date_range.start} to ${data.date_range.end}</h6>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number">${totals.total_orders}</div>
                                    <div class="stat-label">Total Orders</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card success">
                                    <div class="stat-number">₱${totals.total_revenue.toFixed(2)}</div>
                                    <div class="stat-label">Total Revenue</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number">₱${totals.cash_sales.toFixed(2)}</div>
                                    <div class="stat-label">Cash Sales</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number">₱${totals.card_sales.toFixed(2)}</div>
                                    <div class="stat-label">Card Sales</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Date filter controls
    html += `
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form class="row g-3" onsubmit="filterReports(event)">
                            <div class="col-md-4">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="startDate" value="${data.date_range.start}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" id="endDate" value="${data.date_range.end}">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <button type="button" class="btn btn-secondary ms-2" onclick="exportReports()">Export</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Daily sales table
    html += '<h5 class="mb-3">Daily Sales</h5>';
    html += '<table class="table table-hover"><thead><tr><th>Date</th><th>Orders</th><th>Revenue</th><th>Cash</th><th>Card</th></tr></thead><tbody>';
    
    reports.forEach(report => {
        html += `
            <tr>
                <td>${report.report_date}</td>
                <td>${report.total_orders}</td>
                <td>₱${parseFloat(report.total_revenue).toFixed(2)}</td>
                <td>₱${parseFloat(report.cash_sales || 0).toFixed(2)}</td>
                <td>₱${parseFloat(report.card_sales || 0).toFixed(2)}</td>
            </tr>
        `;
    });
    
    html += '</tbody></table>';
    
    // Top selling items
    if (topItems.length > 0) {
        html += '<h5 class="mb-3 mt-4">Top Selling Items</h5>';
        html += '<table class="table table-sm"><thead><tr><th>Item</th><th>Quantity Sold</th><th>Total Sales</th></tr></thead><tbody>';
        
        topItems.forEach(item => {
            html += `
                <tr>
                    <td>${sanitize(item.item_name)}</td>
                    <td>${item.total_quantity}</td>
                    <td>₱${parseFloat(item.total_sales).toFixed(2)}</td>
                </tr>
            `;
        });
        
        html += '</tbody></table>';
    }
    
    document.getElementById('reports-list').innerHTML = html;
}
           
function showAddMenuItemModal() {
    // Assuming you have a modal with id 'addMenuModal' from admin_dashboard.php
    const modal = new bootstrap.Modal(document.getElementById('addMenuModal'));
    modal.show();
}

function editInventory(inventoryId) {
    // Get current values
    const qtySpan = document.getElementById(`qty-${inventoryId}`);
    const reorderSpan = document.getElementById(`reorder-${inventoryId}`);
    
    const currentQty = qtySpan.innerText;
    const currentReorder = reorderSpan.innerText;
    
    // Replace with input fields
    qtySpan.innerHTML = `<input type="number" class="form-control form-control-sm" id="edit-qty-${inventoryId}" value="${currentQty}" min="0">`;
    reorderSpan.innerHTML = `<input type="number" class="form-control form-control-sm" id="edit-reorder-${inventoryId}" value="${currentReorder}" min="0">`;
    
    // Add save button in actions column
    const actionsCell = qtySpan.closest('tr').querySelector('td:last-child');
    const originalButtons = actionsCell.innerHTML;
    actionsCell.innerHTML = `
        <button class="btn btn-sm btn-success" onclick="saveInventory(${inventoryId})">Save</button>
        <button class="btn btn-sm btn-secondary" onclick="loadInventory()">Cancel</button>
    `;
    
    // Store original buttons to restore if needed
    actionsCell.setAttribute('data-original', originalButtons);
}

function saveInventory(inventoryId) {
    const newQty = document.getElementById(`edit-qty-${inventoryId}`).value;
    const newReorder = document.getElementById(`edit-reorder-${inventoryId}`).value;
    
    if (newQty === '' || newReorder === '') {
        showNotification('Please fill all fields', 'warning');
        return;
    }
    
    apiRequest('admin.php?action=update_inventory', 'POST', {
        inventory_id: inventoryId,
        quantity_available: parseInt(newQty),
        reorder_level: parseInt(newReorder)
    }).then(response => {
        if (response.success) {
            showNotification('Inventory updated', 'success');
            loadInventory(); // Reload the list
        } else {
            showNotification(response.message, 'danger');
        }
    });
}


function filterReports(event) {
    event.preventDefault();
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    
    if (!startDate || !endDate) {
        showNotification('Please select both dates', 'warning');
        return;
    }
    
    loadReports(startDate, endDate);
} 



        function showAddMenuModal() {
            const modal = new bootstrap.Modal(document.getElementById('addMenuModal'));
            modal.show();
        }

        function submitAddMenu() {
    const form = document.getElementById('addMenuForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);

    apiRequest('admin.php?action=add_menu_item', 'POST', data).then(response => {
        if (response.success) {
            showNotification('Menu item added successfully', 'success');
            bootstrap.Modal.getInstance(document.getElementById('addMenuModal')).hide();
            form.reset();
            loadMenuItems();   // Refresh menu tab
            loadInventory();   // Refresh inventory tab
        } else {
            showNotification(response.message, 'danger');
        }
    });
}

        function deleteMenuItem(itemId) {
            if (!confirm('Delete this menu item?')) return;
            apiRequest(`admin.php?action=delete_menu_item&item_id=${itemId}`).then(response => {
                if (response.success) {
                    showNotification('Menu item deleted', 'success');
                    loadMenuItems();
                } else {
                    showNotification(response.message, 'danger');
                }
            });
        }

        function showAddUserModal() {
            const modal = new bootstrap.Modal(document.getElementById('addUserModal'));
            modal.show();
        }

        function submitAddUser() {
            const form = document.getElementById('addUserForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData);

            apiRequest('admin.php?action=add_user', 'POST', data).then(response => {
                if (response.success) {
                    showNotification('User created successfully', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('addUserModal')).hide();
                    form.reset();
                    loadUsers();
                } else {
                    showNotification(response.message, 'danger');
                }
            });
        }

        function deleteUser(userId) {
            if (!confirm('Delete this user?')) return;
            apiRequest(`admin.php?action=delete_user&user_id=${userId}`).then(response => {
                if (response.success) {
                    showNotification('User deleted', 'success');
                    loadUsers();
                } else {
                    showNotification(response.message, 'danger');
                }
            });
        }

        function exportReports() {
    const startDate = document.getElementById('startDate')?.value || '';
    const endDate = document.getElementById('endDate')?.value || '';
    
    // Simple CSV export
    apiRequest(`admin.php?action=get_sales_report&start_date=${startDate}&end_date=${endDate}`).then(response => {
        if (response.success && response.reports) {
            let csv = "Date,Orders,Revenue,Cash,Card\n";
            response.reports.forEach(r => {
                csv += `${r.report_date},${r.total_orders},${r.total_revenue},${r.cash_sales || 0},${r.card_sales || 0}\n`;
            });
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `sales_report_${startDate}_to_${endDate}.csv`;
            a.click();
        }
    });
}
    </script>
</body>
</html>