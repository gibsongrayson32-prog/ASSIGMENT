<?php
class Response {
    public static function json($data, $status_code = 200) {
        http_response_code($status_code);
        echo json_encode($data);
        exit();
    }
    
    public static function success($message, $data = null, $status_code = 200) {
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        self::json($response, $status_code);
    }
    
    public static function error($message, $status_code = 400) {
        self::json([
            'success' => false,
            'message' => $message
        ], $status_code);
    }
    
    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, 401);
    }
    
    public static function notFound($message = 'Resource not found') {
        self::error($message, 404);
    }
    
    public static function validationError($errors) {
        self::json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errors
        ], 422);
    }
}
?>