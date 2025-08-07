<?php
namespace Utils;

class ValidationHelper {
    public static function isValidQuestion($text, $type) {
        if (!is_string($text) || mb_strlen($text) < 3) return false;
        $types = ['text','single','multiple','rating','date','number'];
        return in_array($type, $types, true);
    }
    public static function isValidOption($option) {
        return is_string($option) && mb_strlen($option) > 0 && mb_strlen($option) <= 255;
    }
    public static function isValidAccessCode($code) {
        return preg_match('/^[A-Za-z0-9]{4,20}$/', $code);
    }
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    public static function isValidLimit($value) {
        return is_numeric($value) && $value >= 0;
    }
}