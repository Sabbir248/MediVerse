<?php
/**
 * Input Validation and Sanitization Helper
 * MediVerse Project
 */

class Validator {
    private $errors = [];
    private $data = [];
    
    /**
     * Sanitize string input
     */
    public static function sanitizeString($input) {
        if ($input === null) return '';
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitize email
     */
    public static function sanitizeEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }
    
    /**
     * Sanitize integer
     */
    public static function sanitizeInt($input) {
        return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
    }
    
    /**
     * Sanitize float
     */
    public static function sanitizeFloat($input) {
        return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }
    
    /**
     * Sanitize phone number (Bangladesh format)
     */
    public static function sanitizePhone($phone) {
        // Remove all non-numeric characters except +
        return preg_replace('/[^0-9+]/', '', $phone);
    }
    
    /**
     * Validate required field
     */
    public function required($field, $value, $fieldName = null) {
        $displayName = $fieldName ?? $field;
        if (empty(trim($value))) {
            $this->errors[$field] = "{$displayName} আবশ্যক।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate email format
     */
    public function email($field, $value, $fieldName = 'ইমেইল') {
        $sanitized = self::sanitizeEmail($value);
        if (!filter_var($sanitized, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "সঠিক {$fieldName} দিন।";
            return false;
        }
        $this->data[$field] = $sanitized;
        return true;
    }
    
    /**
     * Validate phone number (Bangladesh format)
     */
    public function phone($field, $value, $fieldName = 'ফোন নম্বর') {
        $sanitized = self::sanitizePhone($value);
        // Bangladesh phone: 01XXXXXXXXX (11 digits) or +8801XXXXXXXXX (14 chars)
        if (!preg_match('/^(\+?880)?01[3-9]\d{8}$/', $sanitized)) {
            $this->errors[$field] = "সঠিক {$fieldName} দিন (যেমন: 01712345678)।";
            return false;
        }
        $this->data[$field] = $sanitized;
        return true;
    }
    
    /**
     * Validate minimum length
     */
    public function minLength($field, $value, $min, $fieldName = null) {
        $displayName = $fieldName ?? $field;
        if (mb_strlen($value) < $min) {
            $this->errors[$field] = "{$displayName} কমপক্ষে {$min} অক্ষরের হতে হবে।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate maximum length
     */
    public function maxLength($field, $value, $max, $fieldName = null) {
        $displayName = $fieldName ?? $field;
        if (mb_strlen($value) > $max) {
            $this->errors[$field] = "{$displayName} সর্বোচ্চ {$max} অক্ষরের হতে পারবে।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate password strength
     */
    public function password($field, $value, $minLength = 6) {
        if (mb_strlen($value) < $minLength) {
            $this->errors[$field] = "পাসওয়ার্ড কমপক্ষে {$minLength} অক্ষরের হতে হবে।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate password confirmation
     */
    public function confirmPassword($field, $password, $confirmPassword) {
        if ($password !== $confirmPassword) {
            $this->errors[$field] = "পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মিলছে না।";
            return false;
        }
        return true;
    }
    
    /**
     * Validate integer
     */
    public function integer($field, $value, $fieldName = null) {
        $displayName = $fieldName ?? $field;
        if (!filter_var($value, FILTER_VALIDATE_INT)) {
            $this->errors[$field] = "{$displayName} একটি পূর্ণসংখ্যা হতে হবে।";
            return false;
        }
        $this->data[$field] = (int)$value;
        return true;
    }
    
    /**
     * Validate positive integer
     */
    public function positiveInt($field, $value, $fieldName = null) {
        $displayName = $fieldName ?? $field;
        if (!filter_var($value, FILTER_VALIDATE_INT) || (int)$value <= 0) {
            $this->errors[$field] = "{$displayName} একটি ধনাত্মক সংখ্যা হতে হবে।";
            return false;
        }
        $this->data[$field] = (int)$value;
        return true;
    }
    
    /**
     * Validate date format
     */
    public function date($field, $value, $format = 'Y-m-d', $fieldName = 'তারিখ') {
        $date = DateTime::createFromFormat($format, $value);
        if (!$date || $date->format($format) !== $value) {
            $this->errors[$field] = "সঠিক {$fieldName} দিন।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate future date
     */
    public function futureDate($field, $value, $format = 'Y-m-d', $fieldName = 'তারিখ') {
        if (!$this->date($field, $value, $format, $fieldName)) {
            return false;
        }
        $date = DateTime::createFromFormat($format, $value);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if ($date < $today) {
            $this->errors[$field] = "{$fieldName} ভবিষ্যতের হতে হবে।";
            return false;
        }
        return true;
    }
    
    /**
     * Validate time format
     */
    public function time($field, $value, $fieldName = 'সময়') {
        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $value)) {
            $this->errors[$field] = "সঠিক {$fieldName} দিন।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate value is in array
     */
    public function inArray($field, $value, $allowedValues, $fieldName = null) {
        $displayName = $fieldName ?? $field;
        if (!in_array($value, $allowedValues)) {
            $this->errors[$field] = "{$displayName} সঠিক নয়।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate blood group
     */
    public function bloodGroup($field, $value) {
        $validGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        if (!in_array($value, $validGroups)) {
            $this->errors[$field] = "সঠিক রক্তের গ্রুপ নির্বাচন করুন।";
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Validate file upload
     */
    public function file($field, $file, $allowedTypes = [], $maxSize = 5242880, $fieldName = 'ফাইল') {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $this->errors[$field] = "{$fieldName} আপলোড করুন।";
            return false;
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[$field] = "{$fieldName} আপলোড করতে সমস্যা হয়েছে।";
            return false;
        }
        
        if ($file['size'] > $maxSize) {
            $maxSizeMB = $maxSize / 1048576;
            $this->errors[$field] = "{$fieldName} সর্বোচ্চ {$maxSizeMB}MB হতে পারবে।";
            return false;
        }
        
        if (!empty($allowedTypes)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            if (!in_array($mimeType, $allowedTypes)) {
                $this->errors[$field] = "{$fieldName} এর ফরম্যাট সঠিক নয়।";
                return false;
            }
        }
        
        $this->data[$field] = $file;
        return true;
    }
    
    /**
     * Validate image file
     */
    public function image($field, $file, $maxSize = 5242880, $fieldName = 'ছবি') {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        return $this->file($field, $file, $allowedTypes, $maxSize, $fieldName);
    }
    
    /**
     * Custom validation with callback
     */
    public function custom($field, $value, callable $callback, $errorMessage) {
        if (!$callback($value)) {
            $this->errors[$field] = $errorMessage;
            return false;
        }
        $this->data[$field] = $value;
        return true;
    }
    
    /**
     * Check if validation passed
     */
    public function passes() {
        return empty($this->errors);
    }
    
    /**
     * Check if validation failed
     */
    public function fails() {
        return !empty($this->errors);
    }
    
    /**
     * Get all errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get first error
     */
    public function getFirstError() {
        return reset($this->errors) ?: null;
    }
    
    /**
     * Get error for specific field
     */
    public function getError($field) {
        return $this->errors[$field] ?? null;
    }
    
    /**
     * Get validated data
     */
    public function getData() {
        return $this->data;
    }
    
    /**
     * Get specific validated field
     */
    public function get($field) {
        return $this->data[$field] ?? null;
    }
    
    /**
     * Clear errors and data
     */
    public function reset() {
        $this->errors = [];
        $this->data = [];
    }
}

/**
 * Quick validation functions for simple use cases
 */
function validate_email($email) {
    return filter_var(filter_var($email, FILTER_SANITIZE_EMAIL), FILTER_VALIDATE_EMAIL);
}

function validate_phone($phone) {
    $sanitized = preg_replace('/[^0-9+]/', '', $phone);
    return preg_match('/^(\+?880)?01[3-9]\d{8}$/', $sanitized) ? $sanitized : false;
}

function validate_int($value) {
    return filter_var($value, FILTER_VALIDATE_INT);
}

function validate_positive_int($value) {
    $int = filter_var($value, FILTER_VALIDATE_INT);
    return ($int !== false && $int > 0) ? $int : false;
}

function sanitize_string($input) {
    return Validator::sanitizeString($input);
}

function sanitize_email($email) {
    return Validator::sanitizeEmail($email);
}

function sanitize_int($input) {
    return Validator::sanitizeInt($input);
}

function sanitize_phone($phone) {
    return Validator::sanitizePhone($phone);
}

/**
 * XSS Prevention - Output escaping
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Escape for HTML attribute
 */
function attr($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Escape for JavaScript
 */
function js_escape($string) {
    return json_encode($string, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
}
