<?php
require_once '../../config/Database.php';
require_once '../../utils/Response.php';
require_once '../../middleware/AuthMiddleware.php';

Config::setCorsHeaders();
$user_data = AuthMiddleware::authenticate();

$database = new Database();
$conn = $database->getConnection();

try {
    // Get filter parameters
    $status = $_GET['status'] ?? 'all';
    
    // Build query based on user role
    if ($user_data['role'] === 'admin') {
        $query = "
            SELECT o.*, u.name as customer_name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            WHERE 1=1
        ";
        $params = [];
        $types = "";
    } else {
        $query = "
            SELECT o.*, u.name as customer_name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            WHERE o.user_id = ?
        ";
        $params = [$user_data['user_id']];
        $types = "i";
    }
    
    // Filter by status
    if ($status != 'all') {
        $query .= " AND o.order_status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    $query .= " ORDER BY o.created_at DESC";
    
    // Execute query
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        // Get order items
        $item_stmt = $conn->prepare("
            SELECT oi.*, p.name as product_name
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.product_id
            WHERE oi.order_id = ?
        ");
        $item_stmt->bind_param("i", $row['order_id']);
        $item_stmt->execute();
        $item_result = $item_stmt->get_result();
        
        $row['items'] = [];
        while ($item = $item_result->fetch_assoc()) {
            $row['items'][] = $item;
        }
        
        $orders[] = $row;
    }
    
    Response::success('Orders retrieved successfully', [
        'orders' => $orders,
        'count' => count($orders)
    ]);
    
} catch(Exception $e) {
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>