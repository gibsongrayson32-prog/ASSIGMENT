<?php
require_once '../../config/Database.php';
require_once '../../config/Config.php';
require_once '../../utils/Response.php';
require_once '../../utils/Validator.php';

Config::setCorsHeaders();
$data = Validator::validateJSON();

// Validate required fields
if (empty($data['email']) || empty($data['password'])) {
    Response::error('Email and password are required');
}

$database = new Database();
$conn = $database->getConnection();

try {
    $stmt = $conn->prepare("
        SELECT user_id, name, email, password_hash, role 
        FROM users WHERE email = ?
    ");
    
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        Response::error('Invalid email or password');
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    $password_hash = hash('sha256', $data['password']);
    
    if ($user['password_hash'] !== $password_hash) {
        Response::error('Invalid email or password');
    }
    
    // Generate token
    $token = Config::generateToken($user['user_id'], $user['email'], $user['role']);
    
    Response::success('Login successful', [
        'user' => [
            'id' => $user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'token' => $token
    ]);
    
} catch(Exception $e) {
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>