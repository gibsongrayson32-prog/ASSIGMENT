<?php
require_once '../../config/Database.php';
require_once '../../utils/Response.php';
require_once '../../middleware/AuthMiddleware.php';

Config::setCorsHeaders();

// Optional authentication for viewing products
$user_data = null;
try {
    $user_data = AuthMiddleware::authenticate();
} catch(Exception $e) {
    // Allow unauthenticated access for viewing products
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Get filter parameters
    $category = $_GET['category'] ?? 'all';
    $gender = $_GET['gender'] ?? 'all';
    $brand = $_GET['brand'] ?? 'all';
    $min_price = $_GET['min_price'] ?? null;
    $max_price = $_GET['max_price'] ?? null;
    $search = $_GET['search'] ?? '';
    $limit = $_GET['limit'] ?? 50;
    $page = $_GET['page'] ?? 1;
    $offset = ($page - 1) * $limit;
    
    // Build query
    $query = "
        SELECT p.*, c.category_name, 
        (SELECT image_url FROM product_images 
         WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image
        FROM products p
        LEFT JOIN product_categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1
    ";
    
    $params = [];
    $types = "";
    
    if ($category != 'all') {
        $query .= " AND c.category_name = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    if ($gender != 'all') {
        $query .= " AND p.gender = ?";
        $params[] = $gender;
        $types .= "s";
    }
    
    if ($brand != 'all') {
        $query .= " AND p.brand = ?";
        $params[] = $brand;
        $types .= "s";
    }
    
    if ($min_price !== null) {
        $query .= " AND p.price >= ?";
        $params[] = floatval($min_price);
        $types .= "d";
    }
    
    if ($max_price !== null) {
        $query .= " AND p.price <= ?";
        $params[] = floatval($max_price);
        $types .= "d";
    }
    
    if (!empty($search)) {
        $query .= " AND (p.name LIKE ? OR p.brand LIKE ? OR p.description LIKE ?)";
        $search_term = "%{$search}%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }
    
    $query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = intval($limit);
    $params[] = intval($offset);
    $types .= "ii";
    
    // Execute query
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    // Get total count for pagination
    $count_query = str_replace(
        ["SELECT p.*, c.category_name", "LIMIT ? OFFSET ?"], 
        ["SELECT COUNT(*) as total"], 
        $query
    );
    
    $count_query = explode("ORDER BY", $count_query)[0];
    
    $count_stmt = $conn->prepare($count_query);
    
    if (!empty($params)) {
        // Remove limit and offset params
        array_pop($params);
        array_pop($params);
        $types = substr($types, 0, -2);
        
        if (!empty($params)) {
            $count_stmt->bind_param($types, ...$params);
        }
    }
    
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total = $count_result->fetch_assoc()['total'];
    
    Response::success('Products retrieved successfully', [
        'products' => $products,
        'pagination' => [
            'total' => $total,
            'page' => intval($page),
            'limit' => intval($limit),
            'pages' => ceil($total / $limit)
        ]
    ]);
    
} catch(Exception $e) {
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>