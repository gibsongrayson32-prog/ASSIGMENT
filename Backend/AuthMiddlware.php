<?php
require_once '../config/Config.php';
require_once '../utils/Response.php';

class AuthMiddleware {
    public static function authenticate() {
        $token = Config::getBearerToken();
        
        if (!$token) {
            Response::unauthorized('Token is missing');
        }
        
        $user_data = Config::validateToken($token);
        
        if (!$user_data) {
            Response::unauthorized('Invalid or expired token');
        }
        
        return $user_data;
    }
    
    public static function requireRole($required_role) {
        $user_data = self::authenticate();
        
        if ($user_data['role'] !== $required_role) {
            Response::unauthorized('Insufficient permissions');
        }
        
        return $user_data;
    }
    
    public static function requireCustomer() {
        return self::requireRole('customer');
    }
    
    public static function requireAdmin() {
        return self::requireRole('admin');
    }
}
?>
