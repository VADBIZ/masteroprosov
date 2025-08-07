<?php
namespace Utils;

class ResponseFormatter {
    public static function json($data, $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    public static function error($message, $status = 400) {
        self::json(['error' => $message], $status);
    }
    public static function success($data = [], $status = 200) {
        self::json(['success' => true, 'data' => $data], $status);
    }
}