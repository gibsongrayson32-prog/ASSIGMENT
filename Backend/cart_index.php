<?php
require_once '../../config/Database.php';
require_once '../../utils/Response.php';
require_once '../../middleware/AuthMiddleware.php';

Config::setCorsHeaders();
$user_data = AuthMiddleware::requireCustomer();

$database = new Database();
$conn = $database->getConnection();

try {
    $stmt = $conn->prepare("
        SELECT c.*, p.name as product_name, p.price, p.stock_quantity,
        (SELECT image_url FROM product_images 
         WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as product_image
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = ?
        ORDER BY c.added_at DESC
    ");
    
    $stmt->bind_param("i", $user_data['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cart_items = [];
    $subtotal = 0;
    $item_count = 0;
    
    while ($row = $result->fetch_assoc()) {
        $row['item_total'] = $row['price'] * $row['quantity'];
        $subtotal += $row['item_total'];
        $item_count += $row['quantity'];
        $cart_items[] = $row;
    }
    
    Response::success('Cart retrieved successfully', [
        'items' => $cart_items,
        'item_count' => $item_count,
        'subtotal' => floatval($subtotal),
        'shipping' => 10.00,
        'tax' => floatval($subtotal * 0.08),
        'total' => floatval($subtotal + 10 + ($subtotal * 0.08))
    ]);
    
} catch(Exception $e) {
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>