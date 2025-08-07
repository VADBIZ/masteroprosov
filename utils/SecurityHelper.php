<?php
namespace Utils;

class SecurityHelper {
    public static function sanitize($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
    }
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    public static function verifyToken($token, $validToken) {
        return hash_equals($validToken, $token);
    }
}