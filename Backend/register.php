<?php
require_once '../../config/Database.php';
require_once '../../config/Config.php';
require_once '../../utils/Response.php';
require_once '../../utils/Validator.php';

Config::setCorsHeaders();
$data = Validator::validateJSON();

// Validate required fields
$required_fields = ['name', 'email', 'password'];
$errors = Validator::validateRequired($data, $required_fields);

if (!empty($errors)) {
    Response::validationError($errors);
}

if (!Validator::validateEmail($data['email'])) {
    Response::error('Invalid email format');
}

if (!Validator::validatePassword($data['password'])) {
    Response::error('Password must be at least 8 characters long');
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if email exists
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        Response::error('Email already registered');
    }
    
    // Hash password
    $password_hash = hash('sha256', $data['password']);
    
    // Insert user
    $stmt = $conn->prepare("
        INSERT INTO users (name, email, password_hash, phone, address, city, country) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param(
        "sssssss",
        $data['name'],
        $data['email'],
        $password_hash,
        $data['phone'] ?? '',
        $data['address'] ?? '',
        $data['city'] ?? '',
        $data['country'] ?? ''
    );
    
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        
        // Generate token
        $token = Config::generateToken($user_id, $data['email'], 'customer');
        
        Response::success('Registration successful', [
            'user' => [
                'id' => $user_id,
                'name' => $data['name'],
                'email' => $data['email']
            ],
            'token' => $token
        ], 201);
    } else {
        Response::error('Registration failed: ' . $conn->error);
    }
    
} catch(Exception $e) {
    Response::error('Server error: ' . $e->getMessage());
} finally {
    $database->closeConnection();
}
?>