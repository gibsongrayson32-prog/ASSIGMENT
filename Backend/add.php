<?php
require_once '../../config/Database.php';
require_once '../../utils/Response.php';
require_once '../../utils/Validator.php';
require_once '../../middleware/AuthMiddleware.php';

Config::setCorsHeaders();
$user_data = AuthMiddleware::requireCustomer();
$data = Validator::validateJSON();

// Validate required fields
if (empty($data['product_id']) || empty($data['quantity'])) {
    Response::error('Product ID and quantity are required');
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if product exists and has stock
    $stmt = $conn->prepare("
        SELECT stock_quantity FROM products 
        WHERE product_id = ? AND is_active = 1
    ");
    $stmt->bind_param("i", $data['product_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        Response::error('Product not found');
    }
    
    $product = $result->fetch_assoc();
    
    if ($product['stock_quantity'] < $data['quantity']) {
        Response::error("Only {$product['stock_quantity']} items available in stock");
    }
    
    // Check if already in cart
    $stmt = $conn->prepare("
        SELECT * FROM cart 
        WHERE user_id = ? AND product_id = ?
    ");
    $stmt->bind_param("ii", $user_data['user_id'], $data['product_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity
        $existing_item = $result->fetch_assoc();
        $new_quantity = $existing_item['quantity'] + $data['quantity'];
        
        $stmt = $conn->prepare("
            UPDATE cart SET quantity = ? 
            WHERE cart_id = ?
        ");
        $stmt->bind_param("ii", $new_quantity, $existing_item['cart_id']);
    } else {
        // Add new item
        $stmt = $conn->prepare("
            INSERT INTO cart (user_id, product_id, quantity)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iii", $user_data['user_id'], $data['product_id'], $data['quantity']);
    }
    
    if ($stmt->execute()) {
        Response::success('Product added to cart');
    } else {
        Response::error('Failed to add to cart: ' . $conn->error);
    }
    
} catch(Exception $e) {
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>