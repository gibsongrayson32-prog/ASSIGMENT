<?php
class Validator {
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public static function validatePassword($password) {
        return strlen($password) >= 8;
    }
    
    public static function validateRequired($data, $fields) {
        $errors = [];
        
        foreach ($fields as $field) {
            if (empty($data[$field])) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }
        
        return $errors;
    }
    
    public static function sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (is_string($value)) {
                    $data[$key] = htmlspecialchars(strip_tags(trim($value)));
                } elseif (is_array($value)) {
                    $data[$key] = self::sanitize($value);
                }
            }
        } else {
            $data = htmlspecialchars(strip_tags(trim($data)));
        }
        
        return $data;
    }
    
    public static function validateJSON() {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Response::error('Invalid JSON format');
        }
        
        return self::sanitize($data);
    }
}
?>