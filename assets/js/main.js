// ==========================================
// Cafeteria Ordering System - Main JavaScript
// ==========================================

// Configuration
const API_BASE = '/cafeteria-ordering-system/api';
const WS_HOST = window.location.hostname;  // Get current hostname/IP automatically
const WS_PORT = 4005;
let ws = null;
let cart = [];
let reconnectAttempts = 0;
const maxReconnectAttempts = 10;

// Initialize WebSocket connection
function initializeWebSocket() {
    try {
        // Construct WebSocket URL using actual hostname/IP
        const wsUrl = `ws://${WS_HOST}:${WS_PORT}`;
        console.log('Connecting to WebSocket:', wsUrl);
        
        ws = new WebSocket(wsUrl);
        
        ws.onopen = function() {
            console.log('WebSocket connected!');
            reconnectAttempts = 0;
            showNotification('Connected to real-time server', 'success');
        };

        ws.onmessage = function(event) {
            const message = event.data;
            console.log('Message received:', message);
            
            // Broadcast received message to all pages
            handleWebSocketMessage(message);
        };

        ws.onerror = function(error) {
            console.error('WebSocket error:', error);
            console.error('Attempted connection to:', wsUrl);
            showNotification('WebSocket unavailable - using polling mode', 'warning');
            startPollingFallback();
        };

        ws.onclose = function() {
            console.log('WebSocket closed');
            
            // Try to reconnect
            if (reconnectAttempts < maxReconnectAttempts) {
                reconnectAttempts++;
                console.log('Reconnecting attempt', reconnectAttempts);
                setTimeout(initializeWebSocket, 3000);
            }
        };
    } catch (error) {
        console.error('WebSocket initialization error:', error);
        showNotification('WebSocket not available - using polling', 'info');
        startPollingFallback();
    }
}

// Handle incoming WebSocket messages
function handleWebSocketMessage(message) {
    try {
        const data = JSON.parse(message);
        
        switch(data.type) {
            case 'order_placed':
                console.log('New order:', data);
                if (typeof refreshOrdersList === 'function') {
                    refreshOrdersList();
                }
                break;
            case 'order_status_updated':
                console.log('Order updated:', data);
                if (typeof refreshOrdersList === 'function') {
                    refreshOrdersList();
                }
                break;
            case 'menu_updated':
                if (typeof refreshMenu === 'function') {
                    refreshMenu();
                }
                break;
            default:
                console.log('Unknown message:', data);
        }
    } catch (e) {
        console.error('Error parsing message:', e);
    }
}

// Send message through WebSocket
function sendWebSocketMessage(data) {
    if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify(data));
    } else {
        console.warn('WebSocket not connected');
    }
}

// Fallback to polling if WebSocket fails
function startPollingFallback() {
    console.log('Starting polling mode');
    setInterval(function() {
        if (typeof refreshOrdersList === 'function') {
            refreshOrdersList();
        }
    }, 3000);
}

// ==========================================
// AJAX Functions
// ==========================================

// Make AJAX request to API
function apiRequest(endpoint, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        }
    };

    // Ensure cookies/session are sent for same-origin requests
    options.credentials = 'include';

    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }

    return fetch(`${API_BASE}/${endpoint}`, options)
        .then(response => {
            return response.text().then(text => {
                if (!response.ok) {
                    const errMsg = text || `HTTP error! status: ${response.status}`;
                    throw new Error(errMsg);
                }

                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON from API:', text);
                    return { success: false, message: 'Invalid JSON response from server', raw: text };
                }
            });
        })
        .catch(error => {
            console.error('API request error:', error);
            showNotification('Error communicating with server', 'danger');
            return { success: false, message: error.message };
        });
}

// Get menu items
function getMenu() {
    return apiRequest('orders.php?action=get_menu');
}

// Display menu items on page
function displayMenu(menuItems) {
    const menuContainer = document.getElementById('menu-container');
    if (!menuContainer) return;

    menuContainer.innerHTML = '';

    const categories = {};
    menuItems.forEach(item => {
        if (!categories[item.category]) {
            categories[item.category] = [];
        }
        categories[item.category].push(item);
    });

    for (const [category, items] of Object.entries(categories)) {
        const categoryDiv = document.createElement('div');
        categoryDiv.className = 'mb-20';
        categoryDiv.innerHTML = `<h3 class="text-muted" style="margin-bottom: 15px;">${category}</h3>`;

        const itemsDiv = document.createElement('div');
        itemsDiv.className = 'row';

        items.forEach(item => {
            const itemDiv = document.createElement('div');
            itemDiv.className = 'col-md-6 col-lg-4';
            itemDiv.innerHTML = `
                <div class="menu-item">
                    <div class="menu-item-header">
                        <div>
                            <div class="menu-item-name">${sanitize(item.item_name)}</div>
                            <span class="menu-item-category">${sanitize(item.category)}</span>
                        </div>
                        <div class="menu-item-price">₱${parseFloat(item.price).toFixed(2)}</div>
                    </div>
                    <div class="menu-item-description">${sanitize(item.description || 'No description')}</div>
                    <div class="input-group" style="margin-bottom: 10px;">
                        <input type="number" class="form-control" value="1" min="1" id="qty-${item.item_id}">
                        <button class="btn btn-secondary" onclick="addToCart(${item.item_id}, '${sanitize(item.item_name)}', ${item.price})">
                            Add to Cart
                        </button>
                    </div>
                </div>
            `;
            itemsDiv.appendChild(itemDiv);
        });

        categoryDiv.appendChild(itemsDiv);
        menuContainer.appendChild(categoryDiv);
    }
}

// Add item to cart
function addToCart(itemId, itemName, price) {
    const qtyInput = document.getElementById(`qty-${itemId}`);
    const quantity = parseInt(qtyInput.value) || 1;

    // Check if item already in cart
    const existingItem = cart.find(item => item.item_id === itemId);
    
    if (existingItem) {
        existingItem.quantity += quantity;
    } else {
        cart.push({
            item_id: itemId,
            item_name: itemName,
            price: price,
            quantity: quantity
        });
    }

    updateCartDisplay();
    showNotification(`${itemName} added to cart`, 'success');
}

// Update cart display
function updateCartDisplay() {
    const cartContainer = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');

    if (!cartContainer) return;

    if (cart.length === 0) {
        cartContainer.innerHTML = '<div class="cart-empty">Your cart is empty</div>';
        if (cartTotal) cartTotal.textContent = '₱0.00';
        return;
    }

    let total = 0;
    cartContainer.innerHTML = '';

    cart.forEach((item, index) => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;

        const cartItemDiv = document.createElement('div');
        cartItemDiv.className = 'cart-item';
        cartItemDiv.innerHTML = `
            <div class="cart-item-info">
                <div class="cart-item-name">${sanitize(item.item_name)}</div>
                <div class="cart-item-qty">Qty: ${item.quantity}</div>
            </div>
            <div class="cart-item-price">₱${itemTotal.toFixed(2)}</div>
            <button class="btn btn-danger btn-sm" onclick="removeFromCart(${index})" style="margin-left: 10px;">
                Remove
            </button>
        `;
        cartContainer.appendChild(cartItemDiv);
    });

    if (cartTotal) {
        cartTotal.textContent = '₱' + total.toFixed(2);
    }
}

// Remove item from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

// Clear cart
function clearCart() {
    cart = [];
    updateCartDisplay();
}

// Place order
function placeOrder(paymentMethod = 'cash') {
    if (cart.length === 0) {
        showNotification('Cart is empty', 'warning');
        return;
    }

    const data = {
        items: cart,
        payment_method: paymentMethod
    };

    apiRequest('orders.php?action=place_order', 'POST', data).then(response => {
        if (response.success) {
            showNotification(`Order #${response.order_id} placed successfully!`, 'success');
            
            // Broadcast to all connected clients via WebSocket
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

// Get orders list
function getOrders(status = '') {
    let url = 'orders.php?action=get_orders';
    if (status) {
        url += `&status=${status}`;
    }
    return apiRequest(url);
}

// Display orders on page
function displayOrders(orders, elementId = 'orders-list') {
    const container = document.getElementById(elementId);
    if (!container) return;

    if (!orders || orders.length === 0) {
        container.innerHTML = '<div class="alert alert-info">No orders found</div>';
        return;
    }

    container.innerHTML = '';

    orders.forEach(order => {
        const orderDiv = document.createElement('div');
        orderDiv.className = 'card mb-20';
        orderDiv.innerHTML = `
            <div class="card-header">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>Order #${order.order_id}</div>
                    <span class="order-status status-${order.order_status}">${order.order_status.toUpperCase()}</span>
                </div>
            </div>
            <div class="card-body">
                <div style="margin-bottom: 15px;">
                    <strong>Cashier:</strong> ${sanitize(order.cashier_name || 'N/A')}<br>
                    <strong>Total:</strong> ₱${parseFloat(order.order_total).toFixed(2)}<br>
                    <strong>Payment:</strong> ${order.payment_method.toUpperCase()}<br>
                    <strong>Time:</strong> ${formatDate(order.created_at)}<br>
                    ${order.completed_at ? `<strong>Completed:</strong> ${formatDate(order.completed_at)}<br>` : ''}
                </div>
                <button class="btn btn-primary btn-sm" onclick="viewOrderDetails(${order.order_id})">
                    View Details
                </button>
            </div>
        `;
        container.appendChild(orderDiv);
    });
}

// View order details
function viewOrderDetails(orderId) {
    apiRequest(`orders.php?action=get_order_details&order_id=${orderId}`).then(response => {
        if (response.success) {
            displayOrderDetailsModal(response.order, response.items);
        } else {
            showNotification(response.message, 'danger');
        }
    });
}

// Display order details in modal
function displayOrderDetailsModal(order, items) {
    let itemsHtml = '';
    items.forEach(item => {
        itemsHtml += `
            <tr>
                <td>${sanitize(item.item_name)}</td>
                <td class="text-right">${item.quantity}</td>
                <td class="text-right">₱${parseFloat(item.unit_price).toFixed(2)}</td>
                <td class="text-right">₱${parseFloat(item.item_total).toFixed(2)}</td>
            </tr>
        `;
    });

    const modal = document.getElementById('orderDetailsModal') || createModal('orderDetailsModal');
    modal.innerHTML = `
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details #${order.order_id}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-20">
                        <strong>Order ID:</strong> ${order.order_id}<br>
                        <strong>Status:</strong> <span class="order-status status-${order.order_status}">${order.order_status.toUpperCase()}</span><br>
                        <strong>Cashier:</strong> ${sanitize(order.cashier_name)}<br>
                        <strong>Payment Method:</strong> ${order.payment_method.toUpperCase()}<br>
                        <strong>Created:</strong> ${formatDate(order.created_at)}<br>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Price</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsHtml}
                        </tbody>
                    </table>
                    <div style="text-align: right; margin-top: 15px;">
                        <strong style="font-size: 1.2rem;">Total: ₱${parseFloat(order.order_total).toFixed(2)}</strong>
                    </div>
                </div>
            </div>
        </div>
    `;

    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

// Refresh orders list
function refreshOrdersList() {
    getOrders().then(response => {
        if (response.success) {
            displayOrders(response.orders);
        }
    });
}

// Refresh menu
function refreshMenu() {
    getMenu().then(response => {
        if (response.success) {
            displayMenu(response.menu);
        }
    });
}

// ==========================================
// Utility Functions
// ==========================================

// Show notification
function showNotification(message, type = 'info') {
    const container = document.getElementById('notification-container') || createNotificationContainer();
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    container.appendChild(alertDiv);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Create notification container
function createNotificationContainer() {
    const container = document.createElement('div');
    container.id = 'notification-container';
    container.style.position = 'fixed';
    container.style.top = '80px';
    container.style.right = '20px';
    container.style.zIndex = '9999';
    container.style.maxWidth = '400px';
    document.body.appendChild(container);
    return container;
}

// Create modal element
function createModal(id) {
    const modal = document.createElement('div');
    modal.id = id;
    modal.className = 'modal fade';
    modal.setAttribute('tabindex', '-1');
    document.body.appendChild(modal);
    return modal;
}

// Sanitize HTML input
function sanitize(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Format date
function formatDate(dateString) {
    const options = {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

// Format currency
function formatCurrency(amount) {
    return '₱' + parseFloat(amount).toFixed(2);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeWebSocket();
});