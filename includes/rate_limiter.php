<?php
/**
 * Rate Limiter Helper
 * MediVerse Project
 * 
 * Simple file-based rate limiting for authentication endpoints
 */

class RateLimiter {
    private $storageDir;
    private $maxAttempts;
    private $decayMinutes;
    
    /**
     * Constructor
     * 
     * @param int $maxAttempts Maximum number of attempts allowed
     * @param int $decayMinutes Time window in minutes
     * @param string $storageDir Directory to store rate limit data
     */
    public function __construct($maxAttempts = 5, $decayMinutes = 15, $storageDir = null) {
        $this->maxAttempts = $maxAttempts;
        $this->decayMinutes = $decayMinutes;
        $this->storageDir = $storageDir ?? sys_get_temp_dir() . '/mediverse_rate_limits';
        
        // Create storage directory if it doesn't exist
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }
    
    /**
     * Get the key for rate limiting (based on IP and action)
     */
    private function getKey($action, $identifier = null) {
        $ip = $this->getClientIP();
        $identifier = $identifier ?? $ip;
        return md5($action . '_' . $identifier);
    }
    
    /**
     * Get client IP address
     */
    private function getClientIP() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        // Check for proxy headers (be careful with these in production)
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }
    
    /**
     * Get the file path for storing attempts
     */
    private function getFilePath($key) {
        return $this->storageDir . '/' . $key . '.json';
    }
    
    /**
     * Get current attempts data
     */
    private function getAttempts($key) {
        $file = $this->getFilePath($key);
        
        if (!file_exists($file)) {
            return ['attempts' => [], 'blocked_until' => null];
        }
        
        $data = json_decode(file_get_contents($file), true);
        
        if (!$data) {
            return ['attempts' => [], 'blocked_until' => null];
        }
        
        // Clean up old attempts
        $cutoff = time() - ($this->decayMinutes * 60);
        $data['attempts'] = array_filter($data['attempts'], function($timestamp) use ($cutoff) {
            return $timestamp > $cutoff;
        });
        
        return $data;
    }
    
    /**
     * Save attempts data
     */
    private function saveAttempts($key, $data) {
        $file = $this->getFilePath($key);
        file_put_contents($file, json_encode($data), LOCK_EX);
    }
    
    /**
     * Check if the action is rate limited
     * 
     * @param string $action The action being rate limited (e.g., 'login', 'register')
     * @param string|null $identifier Optional identifier (e.g., email, username)
     * @return bool True if rate limited, false otherwise
     */
    public function isLimited($action, $identifier = null) {
        $key = $this->getKey($action, $identifier);
        $data = $this->getAttempts($key);
        
        // Check if blocked
        if ($data['blocked_until'] && $data['blocked_until'] > time()) {
            return true;
        }
        
        // Check attempt count
        return count($data['attempts']) >= $this->maxAttempts;
    }
    
    /**
     * Record an attempt
     * 
     * @param string $action The action being rate limited
     * @param string|null $identifier Optional identifier
     */
    public function hit($action, $identifier = null) {
        $key = $this->getKey($action, $identifier);
        $data = $this->getAttempts($key);
        
        $data['attempts'][] = time();
        
        // If max attempts reached, set block time
        if (count($data['attempts']) >= $this->maxAttempts) {
            $data['blocked_until'] = time() + ($this->decayMinutes * 60);
        }
        
        $this->saveAttempts($key, $data);
    }
    
    /**
     * Clear attempts for an action (call on successful login)
     * 
     * @param string $action The action
     * @param string|null $identifier Optional identifier
     */
    public function clear($action, $identifier = null) {
        $key = $this->getKey($action, $identifier);
        $file = $this->getFilePath($key);
        
        if (file_exists($file)) {
            unlink($file);
        }
    }
    
    /**
     * Get remaining attempts
     * 
     * @param string $action The action
     * @param string|null $identifier Optional identifier
     * @return int Number of remaining attempts
     */
    public function remainingAttempts($action, $identifier = null) {
        $key = $this->getKey($action, $identifier);
        $data = $this->getAttempts($key);
        
        return max(0, $this->maxAttempts - count($data['attempts']));
    }
    
    /**
     * Get seconds until rate limit resets
     * 
     * @param string $action The action
     * @param string|null $identifier Optional identifier
     * @return int Seconds until reset
     */
    public function availableIn($action, $identifier = null) {
        $key = $this->getKey($action, $identifier);
        $data = $this->getAttempts($key);
        
        if ($data['blocked_until'] && $data['blocked_until'] > time()) {
            return $data['blocked_until'] - time();
        }
        
        if (empty($data['attempts'])) {
            return 0;
        }
        
        $oldestAttempt = min($data['attempts']);
        $resetTime = $oldestAttempt + ($this->decayMinutes * 60);
        
        return max(0, $resetTime - time());
    }
    
    /**
     * Clean up old rate limit files
     */
    public function cleanup() {
        $files = glob($this->storageDir . '/*.json');
        $cutoff = time() - ($this->decayMinutes * 60 * 2); // Double the decay time
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                unlink($file);
            }
        }
    }
}

/**
 * Helper functions for easy use
 */

/**
 * Check if login is rate limited
 */
function is_login_limited($email = null) {
    $limiter = new RateLimiter(5, 15); // 5 attempts per 15 minutes
    return $limiter->isLimited('login', $email);
}

/**
 * Record a login attempt
 */
function record_login_attempt($email = null) {
    $limiter = new RateLimiter(5, 15);
    $limiter->hit('login', $email);
}

/**
 * Clear login attempts (on successful login)
 */
function clear_login_attempts($email = null) {
    $limiter = new RateLimiter(5, 15);
    $limiter->clear('login', $email);
}

/**
 * Get remaining login attempts
 */
function remaining_login_attempts($email = null) {
    $limiter = new RateLimiter(5, 15);
    return $limiter->remainingAttempts('login', $email);
}

/**
 * Get seconds until login rate limit resets
 */
function login_available_in($email = null) {
    $limiter = new RateLimiter(5, 15);
    return $limiter->availableIn('login', $email);
}

/**
 * Check if registration is rate limited
 */
function is_registration_limited() {
    $limiter = new RateLimiter(3, 60); // 3 registrations per hour
    return $limiter->isLimited('register');
}

/**
 * Record a registration attempt
 */
function record_registration_attempt() {
    $limiter = new RateLimiter(3, 60);
    $limiter->hit('register');
}
