<?php
require_once '../../config/Database.php';
require_once '../../utils/Response.php';
require_once '../../utils/Validator.php';
require_once '../../middleware/AuthMiddleware.php';

Config::setCorsHeaders();
$user_data = AuthMiddleware::requireCustomer();
$data = Validator::validateJSON();

// Validate required fields
$required_fields = ['shipping_address', 'shipping_city', 'shipping_country', 'payment_method'];
$errors = Validator::validateRequired($data, $required_fields);

if (!empty($errors)) {
    Response::validationError($errors);
}

$database = new Database();
$conn = $database->getConnection();

// Start transaction
$conn->begin_transaction();

try {
    // Get cart items
    $stmt = $conn->prepare("
        SELECT c.*, p.name, p.price, p.stock_quantity
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $user_data['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cart_items = [];
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
    }
    
    if (empty($cart_items)) {
        Response::error('Cart is empty');
    }
    
    // Check stock availability
    foreach ($cart_items as $item) {
        if ($item['stock_quantity'] < $item['quantity']) {
            $conn->rollback();
            Response::error("Insufficient stock for {$item['name']}. Available: {$item['stock_quantity']}");
        }
    }
    
    // Calculate totals
    $subtotal = 0;
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    $shipping_cost = floatval($data['shipping_cost'] ?? 10.00);
    $tax_amount = $subtotal * 0.08;
    $total_amount = $subtotal + $shipping_cost + $tax_amount;
    
    // Generate order number
    $order_number = 'ORD-' . strtoupper(uniqid());
    
    // Create order
    $stmt = $conn->prepare("
        INSERT INTO orders (
            user_id, order_number, total_amount, shipping_address,
            shipping_city, shipping_country, shipping_cost,
            tax_amount, payment_method, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param(
        "isdsssdsss",
        $user_data['user_id'],
        $order_number,
        $total_amount,
        $data['shipping_address'],
        $data['shipping_city'],
        $data['shipping_country'],
        $shipping_cost,
        $tax_amount,
        $data['payment_method'],
        $data['notes'] ?? ''
    );
    
    if (!$stmt->execute()) {
        $conn->rollback();
        Response::error('Failed to create order: ' . $conn->error);
    }
    
    $order_id = $stmt->insert_id;
    
    // Create order items and update stock
    foreach ($cart_items as $item) {
        // Add order item
        $stmt = $conn->prepare("
            INSERT INTO order_items (
                order_id, product_id, product_name,
                product_price, quantity, subtotal
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $item_subtotal = $item['price'] * $item['quantity'];
        $stmt->bind_param(
            "iisdid",
            $order_id,
            $item['product_id'],
            $item['name'],
            $item['price'],
            $item['quantity'],
            $item_subtotal
        );
        
        if (!$stmt->execute()) {
            $conn->rollback();
            Response::error('Failed to add order item: ' . $conn->error);
        }
        
        // Update product stock
        $stmt = $conn->prepare("
            UPDATE products 
            SET stock_quantity = stock_quantity - ?
            WHERE product_id = ?
        ");
        $stmt->bind_param("ii", $item['quantity'], $item['product_id']);
        
        if (!$stmt->execute()) {
            $conn->rollback();
            Response::error('Failed to update stock: ' . $conn->error);
        }
    }
    
    // Clear cart
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_data['user_id']);
    
    if (!$stmt->execute()) {
        $conn->rollback();
        Response::error('Failed to clear cart: ' . $conn->error);
    }
    
    // Commit transaction
    $conn->commit();
    
    Response::success('Order placed successfully', [
        'order' => [
            'id' => $order_id,
            'order_number' => $order_number,
            'total_amount' => $total_amount
        ]
    ], 201);
    
} catch(Exception $e) {
    $conn->rollback();
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>