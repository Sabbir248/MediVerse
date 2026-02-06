<?php
/**
 * Logging System
 * MediVerse Project
 * 
 * Provides logging functionality for errors, security events, and general application logs
 */

class Logger {
    const LEVEL_DEBUG = 'DEBUG';
    const LEVEL_INFO = 'INFO';
    const LEVEL_WARNING = 'WARNING';
    const LEVEL_ERROR = 'ERROR';
    const LEVEL_CRITICAL = 'CRITICAL';
    const LEVEL_SECURITY = 'SECURITY';
    
    private static $logDir = null;
    private static $minLevel = self::LEVEL_INFO;
    
    private static $levelPriority = [
        self::LEVEL_DEBUG => 0,
        self::LEVEL_INFO => 1,
        self::LEVEL_WARNING => 2,
        self::LEVEL_ERROR => 3,
        self::LEVEL_CRITICAL => 4,
        self::LEVEL_SECURITY => 5
    ];
    
    /**
     * Initialize log directory
     */
    private static function init() {
        if (self::$logDir === null) {
            self::$logDir = dirname(__DIR__) . '/logs';
            if (!is_dir(self::$logDir)) {
                mkdir(self::$logDir, 0755, true);
            }
        }
    }
    
    /**
     * Set minimum log level
     */
    public static function setMinLevel($level) {
        self::$minLevel = $level;
    }
    
    /**
     * Get log file path for a specific type
     */
    private static function getLogFile($type = 'app') {
        self::init();
        $date = date('Y-m-d');
        return self::$logDir . "/{$type}_{$date}.log";
    }
    
    /**
     * Format log message
     */
    private static function formatMessage($level, $message, $context = []) {
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $userId = $_SESSION['user_id'] ?? 'guest';
        $requestUri = $_SERVER['REQUEST_URI'] ?? 'N/A';
        
        $contextStr = !empty($context) ? ' | Context: ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        
        return "[{$timestamp}] [{$level}] [IP: {$ip}] [User: {$userId}] [URI: {$requestUri}] {$message}{$contextStr}" . PHP_EOL;
    }
    
    /**
     * Write log entry
     */
    private static function write($level, $message, $context = [], $type = 'app') {
        // Check if level meets minimum threshold
        if (self::$levelPriority[$level] < self::$levelPriority[self::$minLevel]) {
            return;
        }
        
        $file = self::getLogFile($type);
        $formattedMessage = self::formatMessage($level, $message, $context);
        
        file_put_contents($file, $formattedMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Log debug message
     */
    public static function debug($message, $context = []) {
        self::write(self::LEVEL_DEBUG, $message, $context);
    }
    
    /**
     * Log info message
     */
    public static function info($message, $context = []) {
        self::write(self::LEVEL_INFO, $message, $context);
    }
    
    /**
     * Log warning message
     */
    public static function warning($message, $context = []) {
        self::write(self::LEVEL_WARNING, $message, $context);
    }
    
    /**
     * Log error message
     */
    public static function error($message, $context = []) {
        self::write(self::LEVEL_ERROR, $message, $context, 'error');
    }
    
    /**
     * Log critical message
     */
    public static function critical($message, $context = []) {
        self::write(self::LEVEL_CRITICAL, $message, $context, 'error');
    }
    
    /**
     * Log security event
     */
    public static function security($message, $context = []) {
        self::write(self::LEVEL_SECURITY, $message, $context, 'security');
    }
    
    /**
     * Log exception
     */
    public static function exception($exception, $context = []) {
        $context['exception_class'] = get_class($exception);
        $context['file'] = $exception->getFile();
        $context['line'] = $exception->getLine();
        $context['trace'] = $exception->getTraceAsString();
        
        self::error($exception->getMessage(), $context);
    }
    
    /**
     * Log database query (for debugging)
     */
    public static function query($query, $params = [], $executionTime = null) {
        $context = [
            'query' => $query,
            'params' => $params
        ];
        
        if ($executionTime !== null) {
            $context['execution_time_ms'] = round($executionTime * 1000, 2);
        }
        
        self::write(self::LEVEL_DEBUG, 'Database Query', $context, 'query');
    }
    
    /**
     * Log authentication event
     */
    public static function auth($event, $email = null, $success = true) {
        $context = [
            'event' => $event,
            'email' => $email,
            'success' => $success
        ];
        
        $level = $success ? self::LEVEL_INFO : self::LEVEL_WARNING;
        self::write($level, "Auth: {$event}", $context, 'auth');
    }
    
    /**
     * Log API request
     */
    public static function api($endpoint, $method, $statusCode, $responseTime = null) {
        $context = [
            'endpoint' => $endpoint,
            'method' => $method,
            'status_code' => $statusCode
        ];
        
        if ($responseTime !== null) {
            $context['response_time_ms'] = round($responseTime * 1000, 2);
        }
        
        self::write(self::LEVEL_INFO, "API Request: {$method} {$endpoint}", $context, 'api');
    }
    
    /**
     * Clean old log files
     * 
     * @param int $daysToKeep Number of days to keep logs
     * @return int Number of files deleted
     */
    public static function cleanup($daysToKeep = 30) {
        self::init();
        $files = glob(self::$logDir . '/*.log');
        $deleted = 0;
        $cutoff = time() - ($daysToKeep * 24 * 60 * 60);
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                unlink($file);
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    /**
     * Get recent log entries
     * 
     * @param string $type Log type
     * @param int $lines Number of lines to return
     * @return array Log entries
     */
    public static function getRecent($type = 'app', $lines = 100) {
        $file = self::getLogFile($type);
        
        if (!file_exists($file)) {
            return [];
        }
        
        $content = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_slice($content, -$lines);
    }
}

/**
 * Error Handler Integration
 */
class ErrorHandler {
    /**
     * Register error and exception handlers
     */
    public static function register() {
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }
    
    /**
     * Handle PHP errors
     */
    public static function handleError($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $context = [
            'severity' => $severity,
            'file' => $file,
            'line' => $line
        ];
        
        switch ($severity) {
            case E_ERROR:
            case E_CORE_ERROR:
            case E_COMPILE_ERROR:
            case E_USER_ERROR:
                Logger::error($message, $context);
                break;
            case E_WARNING:
            case E_CORE_WARNING:
            case E_COMPILE_WARNING:
            case E_USER_WARNING:
                Logger::warning($message, $context);
                break;
            default:
                Logger::info($message, $context);
        }
        
        return true;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handleException($exception) {
        Logger::exception($exception);
        
        // Display user-friendly error in production
        if (!defined('DEBUG_MODE') || !DEBUG_MODE) {
            http_response_code(500);
            echo "একটি ত্রুটি ঘটেছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।";
            exit;
        }
        
        throw $exception;
    }
    
    /**
     * Handle fatal errors on shutdown
     */
    public static function handleShutdown() {
        $error = error_get_last();
        
        if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR])) {
            Logger::critical('Fatal Error: ' . $error['message'], [
                'file' => $error['file'],
                'line' => $error['line']
            ]);
        }
    }
}

/**
 * Helper functions for easy use
 */

function log_debug($message, $context = []) {
    Logger::debug($message, $context);
}

function log_info($message, $context = []) {
    Logger::info($message, $context);
}

function log_warning($message, $context = []) {
    Logger::warning($message, $context);
}

function log_error($message, $context = []) {
    Logger::error($message, $context);
}

function log_security($message, $context = []) {
    Logger::security($message, $context);
}

function log_auth($event, $email = null, $success = true) {
    Logger::auth($event, $email, $success);
}
