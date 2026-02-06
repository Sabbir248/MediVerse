<?php
/**
 * Error Handler
 * MediVerse Project
 * 
 * Provides consistent error handling across the application
 */

// Define debug mode if not defined
if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', false);
}

require_once __DIR__ . '/logger.php';

class AppError extends Exception {
    protected $userMessage;
    protected $context;
    
    public function __construct($message, $userMessage = null, $context = [], $code = 0, Exception $previous = null) {
        parent::__construct($message, $code, $previous);
        $this->userMessage = $userMessage ?? 'একটি ত্রুটি ঘটেছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।';
        $this->context = $context;
    }
    
    public function getUserMessage() {
        return $this->userMessage;
    }
    
    public function getContext() {
        return $this->context;
    }
}

class ValidationError extends AppError {
    public function __construct($message, $context = []) {
        parent::__construct($message, $message, $context, 400);
    }
}

class AuthenticationError extends AppError {
    public function __construct($message = 'অনুগ্রহ করে লগইন করুন।', $context = []) {
        parent::__construct('Authentication required', $message, $context, 401);
    }
}

class AuthorizationError extends AppError {
    public function __construct($message = 'আপনার এই কাজ করার অনুমতি নেই।', $context = []) {
        parent::__construct('Authorization denied', $message, $context, 403);
    }
}

class NotFoundError extends AppError {
    public function __construct($message = 'অনুরোধকৃত তথ্য পাওয়া যায়নি।', $context = []) {
        parent::__construct('Resource not found', $message, $context, 404);
    }
}

class DatabaseError extends AppError {
    public function __construct($message, $context = []) {
        parent::__construct($message, 'ডাটাবেস ত্রুটি। অনুগ্রহ করে পরে আবার চেষ্টা করুন।', $context, 500);
    }
}

class RateLimitError extends AppError {
    public function __construct($message = 'অনেক বেশি অনুরোধ করা হয়েছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।', $context = []) {
        parent::__construct('Rate limit exceeded', $message, $context, 429);
    }
}

/**
 * Global Error Handler Class
 */
class GlobalErrorHandler {
    private static $registered = false;
    
    /**
     * Register error handlers
     */
    public static function register() {
        if (self::$registered) {
            return;
        }
        
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
        
        self::$registered = true;
    }
    
    /**
     * Handle PHP errors
     */
    public static function handleError($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $context = [
            'severity' => self::getSeverityName($severity),
            'file' => $file,
            'line' => $line
        ];
        
        // Log the error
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
            case E_NOTICE:
            case E_USER_NOTICE:
                Logger::info($message, $context);
                break;
            default:
                Logger::debug($message, $context);
        }
        
        // Convert to exception for fatal errors
        if (in_array($severity, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }
        
        return true;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handleException($exception) {
        // Log the exception
        if ($exception instanceof AppError) {
            Logger::error($exception->getMessage(), $exception->getContext());
        } else {
            Logger::exception($exception);
        }
        
        // Determine response format
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        
        // Get appropriate status code
        $statusCode = $exception instanceof AppError ? $exception->getCode() : 500;
        if ($statusCode < 100 || $statusCode > 599) {
            $statusCode = 500;
        }
        
        http_response_code($statusCode);
        
        // Get user-friendly message
        $userMessage = $exception instanceof AppError 
            ? $exception->getUserMessage() 
            : 'একটি ত্রুটি ঘটেছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।';
        
        if ($isAjax) {
            header('Content-Type: application/json');
            $response = [
                'success' => false,
                'error' => $userMessage
            ];
            
            if (DEBUG_MODE) {
                $response['debug'] = [
                    'message' => $exception->getMessage(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                    'trace' => $exception->getTraceAsString()
                ];
            }
            
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
        } else {
            if (DEBUG_MODE) {
                self::displayDebugError($exception);
            } else {
                self::displayUserError($userMessage, $statusCode);
            }
        }
        
        exit;
    }
    
    /**
     * Handle fatal errors on shutdown
     */
    public static function handleShutdown() {
        $error = error_get_last();
        
        if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            Logger::critical('Fatal Error: ' . $error['message'], [
                'file' => $error['file'],
                'line' => $error['line']
            ]);
            
            if (!headers_sent()) {
                http_response_code(500);
                if (DEBUG_MODE) {
                    echo "<h1>Fatal Error</h1>";
                    echo "<p><strong>Message:</strong> " . htmlspecialchars($error['message']) . "</p>";
                    echo "<p><strong>File:</strong> " . htmlspecialchars($error['file']) . "</p>";
                    echo "<p><strong>Line:</strong> " . $error['line'] . "</p>";
                } else {
                    echo "একটি গুরুতর ত্রুটি ঘটেছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।";
                }
            }
        }
    }
    
    /**
     * Display debug error page
     */
    private static function displayDebugError($exception) {
        ?>
        <!DOCTYPE html>
        <html lang="bn">
        <head>
            <meta charset="UTF-8">
            <title>Error - Debug Mode</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
                .error-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                h1 { color: #dc3545; }
                .error-details { background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 10px 0; }
                .trace { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 4px; overflow-x: auto; font-family: monospace; font-size: 12px; }
                .label { font-weight: bold; color: #666; }
            </style>
        </head>
        <body>
            <div class="error-container">
                <h1>⚠️ <?= htmlspecialchars(get_class($exception)) ?></h1>
                <div class="error-details">
                    <p><span class="label">Message:</span> <?= htmlspecialchars($exception->getMessage()) ?></p>
                    <p><span class="label">File:</span> <?= htmlspecialchars($exception->getFile()) ?></p>
                    <p><span class="label">Line:</span> <?= $exception->getLine() ?></p>
                </div>
                <h3>Stack Trace:</h3>
                <pre class="trace"><?= htmlspecialchars($exception->getTraceAsString()) ?></pre>
            </div>
        </body>
        </html>
        <?php
    }
    
    /**
     * Display user-friendly error page
     */
    private static function displayUserError($message, $statusCode) {
        $title = match($statusCode) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            429 => 'Too Many Requests',
            500 => 'Server Error',
            default => 'Error'
        };
        
        ?>
        <!DOCTYPE html>
        <html lang="bn">
        <head>
            <meta charset="UTF-8">
            <title><?= $title ?> - MediVerse</title>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
                .error-box { background: white; padding: 40px; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); text-align: center; max-width: 400px; }
                .error-code { font-size: 72px; font-weight: bold; color: #667eea; margin: 0; }
                .error-title { font-size: 24px; color: #333; margin: 10px 0; }
                .error-message { color: #666; margin: 20px 0; }
                .back-btn { display: inline-block; padding: 12px 24px; background: linear-gradient(45deg, #667eea, #764ba2); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: transform 0.3s; }
                .back-btn:hover { transform: translateY(-2px); }
            </style>
        </head>
        <body>
            <div class="error-box">
                <p class="error-code"><?= $statusCode ?></p>
                <h1 class="error-title"><?= $title ?></h1>
                <p class="error-message"><?= htmlspecialchars($message) ?></p>
                <a href="javascript:history.back()" class="back-btn">← পেছনে যান</a>
            </div>
        </body>
        </html>
        <?php
    }
    
    /**
     * Get severity name from code
     */
    private static function getSeverityName($severity) {
        return match($severity) {
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_STRICT => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED',
            default => 'UNKNOWN'
        };
    }
}

/**
 * Helper functions
 */

/**
 * Throw validation error
 */
function throw_validation_error($message, $context = []) {
    throw new ValidationError($message, $context);
}

/**
 * Throw authentication error
 */
function throw_auth_error($message = 'অনুগ্রহ করে লগইন করুন।') {
    throw new AuthenticationError($message);
}

/**
 * Throw authorization error
 */
function throw_forbidden($message = 'আপনার এই কাজ করার অনুমতি নেই।') {
    throw new AuthorizationError($message);
}

/**
 * Throw not found error
 */
function throw_not_found($message = 'অনুরোধকৃত তথ্য পাওয়া যায়নি।') {
    throw new NotFoundError($message);
}

/**
 * Throw database error
 */
function throw_db_error($message, $context = []) {
    throw new DatabaseError($message, $context);
}

/**
 * Throw rate limit error
 */
function throw_rate_limit($message = 'অনেক বেশি অনুরোধ করা হয়েছে।') {
    throw new RateLimitError($message);
}

// Register error handlers
GlobalErrorHandler::register();
