<?php
// Set error handling to prevent HTML output
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
require_once '../config/db.php';
require_once '../includes/session.php';

requireLogin();
requireRole('admin');

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        case 'add_menu_item':
            $response = addMenuItem($conn);
            break;
        case 'update_menu_item':
            $response = updateMenuItem($conn);
            break;
        case 'delete_menu_item':
            $response = deleteMenuItem($conn);
            break;
        case 'get_menu_items':
            $response = getMenuItems($conn);
            break;
        case 'add_user':
            $response = addUser($conn);
            break;
        case 'get_users':
            $response = getUsers($conn);
            break;
        case 'update_user':
            $response = updateUser($conn);
            break;
        case 'delete_user':
            $response = deleteUser($conn);
            break;
        case 'get_inventory':
            $response = getInventory($conn);
            break;
        case 'update_inventory':
            $response = updateInventory($conn);
            break;
        case 'get_dashboard_stats':
            $response = getDashboardStats($conn);
            break;
        case 'get_inventory_item':
            $response = getInventoryItem($conn);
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

// Add new menu item
function addMenuItem($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $itemName = $conn->real_escape_string($data['item_name'] ?? '');
    $category = $conn->real_escape_string($data['category'] ?? '');
    $description = $conn->real_escape_string($data['description'] ?? '');
    $price = floatval($data['price'] ?? 0);

    if (!$itemName || !$category || $price <= 0) {
        return ['success' => false, 'message' => 'Invalid input data'];
    }

    $stmt = $conn->prepare("INSERT INTO menu_items (item_name, category, description, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $itemName, $category, $description, $price);

    if ($stmt->execute()) {
        $itemId = $conn->insert_id;
        
        // Add inventory entry
        $qty = 50;
        $reorder = 10;
        $stmt2 = $conn->prepare("INSERT INTO inventory (item_id, quantity_available, reorder_level) VALUES (?, ?, ?)");
        $stmt2->bind_param("iii", $itemId, $qty, $reorder);
        $stmt2->execute();

        logActivity($conn, $_SESSION['user_id'], "MENU_ITEM_ADDED", "Added menu item: $itemName");
        return ['success' => true, 'message' => 'Menu item added successfully', 'item_id' => $itemId];
    }

    return ['success' => false, 'message' => 'Failed to add menu item'];
}

// Get single inventory item by ID
function getInventoryItem($conn) {
    $inventoryId = intval($_GET['inventory_id'] ?? 0);
    if (!$inventoryId) {
        return ['success' => false, 'message' => 'Invalid inventory ID'];
    }
    
    $stmt = $conn->prepare("SELECT i.*, m.item_name, m.category, m.price, m.description 
                           FROM inventory i 
                           JOIN menu_items m ON i.item_id = m.item_id 
                           WHERE i.inventory_id = ?");
    $stmt->bind_param("i", $inventoryId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return ['success' => true, 'item' => $row];
    } else {
        return ['success' => false, 'message' => 'Inventory item not found'];
    }
}

// Update menu item
function updateMenuItem($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $itemId = intval($data['item_id'] ?? 0);
    $itemName = $conn->real_escape_string($data['item_name'] ?? '');
    $category = $conn->real_escape_string($data['category'] ?? '');
    $description = $conn->real_escape_string($data['description'] ?? '');
    $price = floatval($data['price'] ?? 0);
    $availability = $conn->real_escape_string($data['availability'] ?? 'available');

    if (!$itemId || !$itemName || !$category || $price <= 0) {
        return ['success' => false, 'message' => 'Invalid input data'];
    }

    $stmt = $conn->prepare("UPDATE menu_items SET item_name = ?, category = ?, description = ?, price = ?, availability = ? WHERE item_id = ?");
    $stmt->bind_param("sssdsi", $itemName, $category, $description, $price, $availability, $itemId);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "MENU_ITEM_UPDATED", "Updated menu item ID: $itemId");
        return ['success' => true, 'message' => 'Menu item updated successfully'];
    }

    return ['success' => false, 'message' => 'Failed to update menu item'];
}

// Delete menu item
function deleteMenuItem($conn) {
    $itemId = intval($_GET['item_id'] ?? 0);

    if (!$itemId) {
        return ['success' => false, 'message' => 'Invalid item ID'];
    }

    $stmt = $conn->prepare("DELETE FROM menu_items WHERE item_id = ?");
    $stmt->bind_param("i", $itemId);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "MENU_ITEM_DELETED", "Deleted menu item ID: $itemId");
        return ['success' => true, 'message' => 'Menu item deleted successfully'];
    }

    return ['success' => false, 'message' => 'Failed to delete menu item'];
}

// Get all menu items
function getMenuItems($conn) {
    $query = "SELECT * FROM menu_items ORDER BY category, item_name";
    $result = $conn->query($query);
    
    if (!$result) {
        return ['success' => false, 'message' => 'Query error: ' . $conn->error, 'items' => []];
    }
    
    $items = [];

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    return ['success' => true, 'items' => $items];
}

// Add new user
function addUser($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $username = $conn->real_escape_string($data['username'] ?? '');
    $email = $conn->real_escape_string($data['email'] ?? '');
    $fullName = $conn->real_escape_string($data['full_name'] ?? '');
    $password = $data['password'] ?? '';
    $role = $conn->real_escape_string($data['role'] ?? 'cashier');

    if (!$username || !$email || !$password || !in_array($role, ['admin', 'cashier', 'kitchen'])) {
        return ['success' => false, 'message' => 'Invalid input data'];
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, full_name, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $email, $fullName, $hashedPassword, $role);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "USER_CREATED", "Created user: $username with role: $role");
        return ['success' => true, 'message' => 'User created successfully'];
    }

    return ['success' => false, 'message' => 'Failed to create user (possibly duplicate username/email)'];
}

// Get all users
function getUsers($conn) {
    $query = "SELECT user_id, username, email, full_name, role, status FROM users ORDER BY role, username";
    $result = $conn->query($query);
    
    if (!$result) {
        return ['success' => false, 'message' => 'Query error: ' . $conn->error, 'users' => []];
    }
    
    $users = [];

    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    return ['success' => true, 'users' => $users];
}

// Update user
function updateUser($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = intval($data['user_id'] ?? 0);
    $fullName = $conn->real_escape_string($data['full_name'] ?? '');
    $role = $conn->real_escape_string($data['role'] ?? '');
    $status = $conn->real_escape_string($data['status'] ?? 'active');

    if (!$userId || !$fullName || !in_array($role, ['admin', 'cashier', 'kitchen'])) {
        return ['success' => false, 'message' => 'Invalid input data'];
    }

    $stmt = $conn->prepare("UPDATE users SET full_name = ?, role = ?, status = ? WHERE user_id = ?");
    $stmt->bind_param("sssi", $fullName, $role, $status, $userId);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "USER_UPDATED", "Updated user ID: $userId");
        return ['success' => true, 'message' => 'User updated successfully'];
    }

    return ['success' => false, 'message' => 'Failed to update user'];
}

// Delete user
function deleteUser($conn) {
    $userId = intval($_GET['user_id'] ?? 0);

    if (!$userId || $userId == $_SESSION['user_id']) {
        return ['success' => false, 'message' => 'Invalid user ID or cannot delete yourself'];
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $userId);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "USER_DELETED", "Deleted user ID: $userId");
        return ['success' => true, 'message' => 'User deleted successfully'];
    }

    return ['success' => false, 'message' => 'Failed to delete user'];
}

// Get inventory status
function getInventory($conn) {
    $query = "SELECT i.*, m.item_name, m.category FROM inventory i 
              LEFT JOIN menu_items m ON i.item_id = m.item_id 
              ORDER BY m.category, m.item_name";
    $result = $conn->query($query);
    
    if (!$result) {
        return ['success' => false, 'message' => 'Query error: ' . $conn->error, 'inventory' => []];
    }
    
    $inventory = [];

    while ($row = $result->fetch_assoc()) {
        $row['low_stock'] = $row['quantity_available'] <= $row['reorder_level'];
        $inventory[] = $row;
    }

    return ['success' => true, 'inventory' => $inventory];
}

// Update inventory
function updateInventory($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $inventoryId = intval($data['inventory_id'] ?? 0);
    $quantity = intval($data['quantity_available'] ?? 0);
    $reorderLevel = intval($data['reorder_level'] ?? 10);

    if (!$inventoryId || $quantity < 0 || $reorderLevel < 0) {
        return ['success' => false, 'message' => 'Invalid input data'];
    }

    $stmt = $conn->prepare("UPDATE inventory SET quantity_available = ?, reorder_level = ? WHERE inventory_id = ?");
    $stmt->bind_param("iii", $quantity, $reorderLevel, $inventoryId);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "INVENTORY_UPDATED", "Updated inventory ID: $inventoryId");
        return ['success' => true, 'message' => 'Inventory updated successfully'];
    }

    return ['success' => false, 'message' => 'Failed to update inventory'];
}

// Get dashboard statistics
function getDashboardStats($conn) {
    // Total orders today
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = ? AND order_status != 'cancelled'");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $todayOrders = $stmt->get_result()->fetch_assoc()['count'];

    // Revenue today
    $stmt = $conn->prepare("SELECT COALESCE(SUM(order_total), 0) as total FROM orders WHERE DATE(created_at) = ? AND order_status != 'cancelled'");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $todayRevenue = $stmt->get_result()->fetch_assoc()['total'];

    // Pending orders
    $pending = "pending";
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE order_status = ?");
    $stmt->bind_param("s", $pending);
    $stmt->execute();
    $pendingOrders = $stmt->get_result()->fetch_assoc()['count'];

    // Low stock items
    $stmt = $conn->query("SELECT COUNT(*) as count FROM inventory WHERE quantity_available <= reorder_level");
    $lowStockItems = $stmt->fetch_assoc()['count'];

    return [
        'success' => true,
        'stats' => [
            'orders_today' => $todayOrders,
            'revenue_today' => $todayRevenue,
            'pending_orders' => $pendingOrders,
            'low_stock_items' => $lowStockItems
        ]
    ];
}

// Log activity function
function logActivity($conn, $userId, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
}


// Get sales report with date range
function getSalesReport($conn) {
    // Get date parameters (default: last 30 days)
    $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $endDate = $_GET['end_date'] ?? date('Y-m-d');
    
    // Validate dates
    if (!strtotime($startDate) || !strtotime($endDate)) {
        return ['success' => false, 'message' => 'Invalid date format'];
    }
    
    // Query for daily sales
    $query = "SELECT 
                DATE(created_at) as report_date,
                COUNT(*) as total_orders,
                SUM(order_total) as total_revenue,
                SUM(CASE WHEN order_status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN payment_method = 'cash' THEN order_total ELSE 0 END) as cash_sales,
                SUM(CASE WHEN payment_method = 'card' THEN order_total ELSE 0 END) as card_sales
              FROM orders 
              WHERE DATE(created_at) BETWEEN ? AND ? 
                AND order_status != 'cancelled'
              GROUP BY DATE(created_at) 
              ORDER BY report_date DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reports = [];
    $totals = [
        'total_orders' => 0,
        'total_revenue' => 0,
        'cash_sales' => 0,
        'card_sales' => 0
    ];
    
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
        $totals['total_orders'] += $row['total_orders'];
        $totals['total_revenue'] += $row['total_revenue'];
        $totals['cash_sales'] += $row['cash_sales'];
        $totals['card_sales'] += $row['card_sales'];
    }
    
    // Get top selling items
    $itemQuery = "SELECT 
                    m.item_name,
                    SUM(oi.quantity) as total_quantity,
                    SUM(oi.item_total) as total_sales
                  FROM order_items oi
                  JOIN menu_items m ON oi.item_id = m.item_id
                  JOIN orders o ON oi.order_id = o.order_id
                  WHERE DATE(o.created_at) BETWEEN ? AND ?
                    AND o.order_status != 'cancelled'
                  GROUP BY oi.item_id
                  ORDER BY total_quantity DESC
                  LIMIT 5";
    
    $stmt2 = $conn->prepare($itemQuery);
    $stmt2->bind_param("ss", $startDate, $endDate);
    $stmt2->execute();
    $itemsResult = $stmt2->get_result();
    
    $topItems = [];
    while ($row = $itemsResult->fetch_assoc()) {
        $topItems[] = $row;
    }
    
    return [
        'success' => true,
        'reports' => $reports,
        'totals' => $totals,
        'top_items' => $topItems,
        'date_range' => [
            'start' => $startDate,
            'end' => $endDate
        ]
    ];
}
?>