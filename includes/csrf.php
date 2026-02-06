<?php
/**
 * CSRF Protection Helper
 * MediVerse Project
 */

class CSRF {
    private static $tokenName = 'csrf_token';
    private static $tokenExpiry = 3600; // 1 hour
    
    /**
     * Generate a new CSRF token
     */
    public static function generateToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::$tokenName] = [
            'token' => $token,
            'time' => time()
        ];
        
        return $token;
    }
    
    /**
     * Get the current CSRF token (generate if not exists)
     */
    public static function getToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if token exists and is not expired
        if (isset($_SESSION[self::$tokenName])) {
            $tokenData = $_SESSION[self::$tokenName];
            if (time() - $tokenData['time'] < self::$tokenExpiry) {
                return $tokenData['token'];
            }
        }
        
        // Generate new token if expired or doesn't exist
        return self::generateToken();
    }
    
    /**
     * Validate the CSRF token
     */
    public static function validateToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[self::$tokenName])) {
            return false;
        }
        
        $tokenData = $_SESSION[self::$tokenName];
        
        // Check if token is expired
        if (time() - $tokenData['time'] > self::$tokenExpiry) {
            unset($_SESSION[self::$tokenName]);
            return false;
        }
        
        // Validate token using timing-safe comparison
        return hash_equals($tokenData['token'], $token);
    }
    
    /**
     * Verify CSRF token from POST request
     * Returns true if valid, false otherwise
     */
    public static function verify() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true; // Only check POST requests
        }
        
        $token = $_POST[self::$tokenName] ?? '';
        return self::validateToken($token);
    }
    
    /**
     * Verify and die if invalid
     */
    public static function verifyOrDie($errorMessage = 'Invalid CSRF token. Please refresh the page and try again.') {
        if (!self::verify()) {
            http_response_code(403);
            die($errorMessage);
        }
    }
    
    /**
     * Generate hidden input field for forms
     */
    public static function inputField() {
        $token = self::getToken();
        return '<input type="hidden" name="' . self::$tokenName . '" value="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Generate meta tag for AJAX requests
     */
    public static function metaTag() {
        $token = self::getToken();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Regenerate token (call after successful form submission)
     */
    public static function regenerate() {
        return self::generateToken();
    }
    
    /**
     * Get token name for JavaScript
     */
    public static function getTokenName() {
        return self::$tokenName;
    }
}

/**
 * Helper functions for easy use
 */

/**
 * Generate CSRF hidden input field
 */
function csrf_field() {
    return CSRF::inputField();
}

/**
 * Get CSRF token value
 */
function csrf_token() {
    return CSRF::getToken();
}

/**
 * Verify CSRF token
 */
function csrf_verify() {
    return CSRF::verify();
}

/**
 * Verify CSRF or die with error
 */
function csrf_verify_or_die($message = 'অবৈধ অনুরোধ। অনুগ্রহ করে পেজ রিফ্রেশ করে আবার চেষ্টা করুন।') {
    CSRF::verifyOrDie($message);
}
