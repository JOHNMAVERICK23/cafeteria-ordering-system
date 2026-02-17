<?php
// Set error handling to prevent HTML output
error_reporting(E_ALL);
// Temporarily enable display of errors for debugging (remove after fix)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);

header('Content-Type: application/json');
require_once '../config/db.php';
require_once '../config/socket-client.php';
require_once '../includes/session.php';

requireLogin();

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        case 'place_order':
            $response = placeOrder($conn);
            break;
        case 'get_orders':
            $response = getOrders($conn);
            break;
        case 'get_menu':
            $response = getMenu($conn);
            break;
        case 'update_order_status':
            $response = updateOrderStatus($conn);
            break;
        case 'get_order_details':
            $response = getOrderDetails($conn);
            break;
        case 'get_sales_report':
            $response = getSalesReport($conn);
            break;
        default:
            $response['message'] = 'Invalid action';
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
} catch (Throwable $t) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $t->getMessage();
}

// Make sure response is valid JSON
if (is_array($response)) {
    echo json_encode($response);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid response']);
}
exit();

// Place a new order
function placeOrder($conn) {
    if ($_SESSION['role'] !== 'cashier') {
        return ['success' => false, 'message' => 'Only cashiers can place orders'];
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $items = $data['items'] ?? [];
    $paymentMethod = $data['payment_method'] ?? 'cash';

    if (empty($items)) {
        return ['success' => false, 'message' => 'No items in order'];
    }

    // Calculate total
    $orderTotal = 0;
    foreach ($items as $item) {
        $orderTotal += $item['price'] * $item['quantity'];
    }

    // Insert order
    $cashierId = $_SESSION['user_id'];
    $stmt = $conn->prepare("INSERT INTO orders (cashier_id, order_total, payment_method) VALUES (?, ?, ?)");
    $stmt->bind_param("ids", $cashierId, $orderTotal, $paymentMethod);
    
    if (!$stmt->execute()) {
        return ['success' => false, 'message' => 'Failed to create order'];
    }

    $orderId = $conn->insert_id;

    // Insert order items
    foreach ($items as $item) {
        $itemId = $item['item_id'];
        $quantity = $item['quantity'];
        $unitPrice = $item['price'];
        $itemTotal = $unitPrice * $quantity;

        $stmt = $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity, unit_price, item_total) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiidd", $orderId, $itemId, $quantity, $unitPrice, $itemTotal);
        $stmt->execute();

        // Update inventory
        // Update inventory: bawasan ang quantity_available at dagdagan ang quantity_sold
$stmt = $conn->prepare("UPDATE inventory SET 
                        quantity_available = quantity_available - ?, 
                        quantity_sold = quantity_sold + ? 
                        WHERE item_id = ?");
$stmt->bind_param("iii", $quantity, $quantity, $itemId);
$stmt->execute();

// Optional: Check kung below reorder level na, pwede mag-log o mag-notify
$checkStmt = $conn->prepare("SELECT quantity_available, reorder_level FROM inventory WHERE item_id = ?");
$checkStmt->bind_param("i", $itemId);
$checkStmt->execute();
$inv = $checkStmt->get_result()->fetch_assoc();
if ($inv && $inv['quantity_available'] <= $inv['reorder_level']) {
    // Pwedeng mag-insert ng notification sa database o mag-log
    error_log("Low stock alert for item ID: $itemId");
}
    }

    // Log activity
    logActivity($conn, $_SESSION['user_id'], "ORDER_CREATED", "Order #$orderId created with total: $orderTotal");

    // Broadcast to connected clients
    SocketClient::notifyOrderPlaced($orderId, $orderTotal, $_SESSION['full_name'] ?? 'Unknown');

    return [
        'success' => true,
        'message' => 'Order placed successfully',
        'order_id' => $orderId,
        'total' => $orderTotal
    ];
}

// Get all orders with filtering
function getOrders($conn) {
    $status = $_GET['status'] ?? '';
    $limit = intval($_GET['limit'] ?? 50);

    $query = "SELECT o.*, u.full_name as cashier_name FROM orders o 
              LEFT JOIN users u ON o.cashier_id = u.user_id";

    if (!empty($status)) {
        $query .= " WHERE o.order_status = '" . $conn->real_escape_string($status) . "'";
    }

    $query .= " ORDER BY o.created_at DESC LIMIT $limit";

    $result = $conn->query($query);
    
    // Check if query failed
    if (!$result) {
        return ['success' => false, 'message' => 'Query error: ' . $conn->error, 'orders' => []];
    }
    
    $orders = [];

    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    return ['success' => true, 'orders' => $orders];
}

// Get menu items
function getMenu($conn) {
    $query = "SELECT * FROM menu_items WHERE availability = 'available' ORDER BY category, item_name";
    $result = $conn->query($query);
    
    // Check if query failed
    if (!$result) {
        return ['success' => false, 'message' => 'Query error: ' . $conn->error, 'menu' => []];
    }
    
    $menu = [];

    while ($row = $result->fetch_assoc()) {
        $menu[] = $row;
    }

    return ['success' => true, 'menu' => $menu];
}

// Update order status (Kitchen staff only)
function updateOrderStatus($conn) {
    if ($_SESSION['role'] !== 'kitchen') {
        return ['success' => false, 'message' => 'Only kitchen staff can update status'];
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = intval($data['order_id'] ?? 0);
    $newStatus = $data['status'] ?? '';

    if (!$orderId || !in_array($newStatus, ['pending', 'preparing', 'completed', 'cancelled'])) {
        return ['success' => false, 'message' => 'Invalid order or status'];
    }

    $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : null;
    
    $stmt = $conn->prepare("UPDATE orders SET order_status = ?, completed_at = ? WHERE order_id = ?");
    $stmt->bind_param("ssi", $newStatus, $completedAt, $orderId);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "ORDER_STATUS_UPDATED", "Order #$orderId updated to $newStatus");

        // Broadcast to connected clients
        SocketClient::notifyOrderStatusUpdated($orderId, $newStatus, $_SESSION['full_name'] ?? 'Unknown');

        return ['success' => true, 'message' => 'Order status updated'];
    }

    return ['success' => false, 'message' => 'Failed to update order status'];
}

// Get detailed information about a specific order
function getOrderDetails($conn) {
    $orderId = intval($_GET['order_id'] ?? 0);

    if (!$orderId) {
        return ['success' => false, 'message' => 'Invalid order ID'];
    }

    $stmt = $conn->prepare("SELECT o.*, u.full_name as cashier_name FROM orders o 
                            LEFT JOIN users u ON o.cashier_id = u.user_id 
                            WHERE o.order_id = ?");
    $stmt->bind_param("i", $orderId);
    $stmt->execute();
    $orderResult = $stmt->get_result()->fetch_assoc();

    if (!$orderResult) {
        return ['success' => false, 'message' => 'Order not found'];
    }

    $stmt = $conn->prepare("SELECT oi.*, m.item_name FROM order_items oi 
                            LEFT JOIN menu_items m ON oi.item_id = m.item_id 
                            WHERE oi.order_id = ?");
    $stmt->bind_param("i", $orderId);
    $stmt->execute();
    $itemsResult = $stmt->get_result();

    $items = [];
    while ($row = $itemsResult->fetch_assoc()) {
        $items[] = $row;
    }

    return [
        'success' => true,
        'order' => $orderResult,
        'items' => $items
    ];
}

// Get sales report
function getSalesReport($conn) {
    if (!hasRole('admin')) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }

    $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $endDate = $_GET['end_date'] ?? date('Y-m-d');

    $query = "SELECT DATE(created_at) as report_date, COUNT(*) as total_orders, 
              SUM(order_total) as total_revenue FROM orders 
              WHERE DATE(created_at) BETWEEN ? AND ? AND order_status != 'cancelled'
              GROUP BY DATE(created_at) ORDER BY report_date DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();

    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }

    return ['success' => true, 'reports' => $reports];
}

// Log activity function
function logActivity($conn, $userId, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
}

// Note: role helper provided by includes/session.php; do not redeclare here.
?>