<?php
/**
 * Common Helper Functions
 * MediVerse Project
 * 
 * Reusable utility functions used across the application
 */

/**
 * Redirect to a URL
 * 
 * @param string $url URL to redirect to
 * @param int $statusCode HTTP status code
 */
function redirect($url, $statusCode = 302) {
    header("Location: {$url}", true, $statusCode);
    exit;
}

/**
 * Redirect back to previous page
 */
function redirect_back() {
    $referer = $_SERVER['HTTP_REFERER'] ?? '/';
    redirect($referer);
}

/**
 * Get current URL
 */
function current_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Get base URL
 */
function base_url($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $base = $protocol . '://' . $_SERVER['HTTP_HOST'];
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/**
 * Check if request is POST
 */
function is_post() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Check if request is GET
 */
function is_get() {
    return $_SERVER['REQUEST_METHOD'] === 'GET';
}

/**
 * Check if request is AJAX
 */
function is_ajax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get POST value with default
 */
function post($key, $default = null) {
    return $_POST[$key] ?? $default;
}

/**
 * Get GET value with default
 */
function get($key, $default = null) {
    return $_GET[$key] ?? $default;
}

/**
 * Get session value with default
 */
function session($key, $default = null) {
    return $_SESSION[$key] ?? $default;
}

/**
 * Set session value
 */
function set_session($key, $value) {
    $_SESSION[$key] = $value;
}

/**
 * Remove session value
 */
function forget_session($key) {
    unset($_SESSION[$key]);
}

/**
 * Flash message - set
 */
function flash($key, $message) {
    $_SESSION['_flash'][$key] = $message;
}

/**
 * Flash message - get and remove
 */
function get_flash($key, $default = null) {
    $message = $_SESSION['_flash'][$key] ?? $default;
    unset($_SESSION['_flash'][$key]);
    return $message;
}

/**
 * Check if flash message exists
 */
function has_flash($key) {
    return isset($_SESSION['_flash'][$key]);
}

/**
 * Get current user ID
 */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Require user to be logged in
 */
function require_login($redirect_url = 'login.php') {
    if (!is_logged_in()) {
        $current = urlencode($_SERVER['REQUEST_URI']);
        redirect("{$redirect_url}?redirect_url={$current}");
    }
}

/**
 * Format date in Bengali
 */
function format_date($date, $format = 'd M, Y') {
    if (empty($date)) return '';
    $timestamp = is_string($date) ? strtotime($date) : $date;
    return date($format, $timestamp);
}

/**
 * Format datetime in Bengali
 */
function format_datetime($datetime, $format = 'd M, Y h:i A') {
    if (empty($datetime)) return '';
    $timestamp = is_string($datetime) ? strtotime($datetime) : $datetime;
    return date($format, $timestamp);
}

/**
 * Format time
 */
function format_time($time, $format = 'h:i A') {
    if (empty($time)) return '';
    $timestamp = is_string($time) ? strtotime($time) : $time;
    return date($format, $timestamp);
}

/**
 * Format currency (BDT)
 */
function format_currency($amount, $symbol = '৳') {
    return $symbol . ' ' . number_format($amount, 2);
}

/**
 * Format phone number
 */
function format_phone($phone) {
    // Remove non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Format as 01XXX-XXXXXX
    if (strlen($phone) === 11 && substr($phone, 0, 2) === '01') {
        return substr($phone, 0, 5) . '-' . substr($phone, 5);
    }
    
    return $phone;
}

/**
 * Truncate text
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * Generate random string
 */
function random_string($length = 16) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Generate unique filename
 */
function unique_filename($extension) {
    return uniqid() . '_' . time() . '.' . $extension;
}

/**
 * Get file extension
 */
function get_extension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Check if file is image
 */
function is_image($filename) {
    $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    return in_array(get_extension($filename), $extensions);
}

/**
 * Upload file
 * 
 * @param array $file $_FILES array element
 * @param string $directory Upload directory
 * @param array $allowedTypes Allowed MIME types
 * @param int $maxSize Maximum file size in bytes
 * @return string|false Uploaded file path or false on failure
 */
function upload_file($file, $directory, $allowedTypes = [], $maxSize = 5242880) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        return false;
    }
    
    // Check MIME type
    if (!empty($allowedTypes)) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, $allowedTypes)) {
            return false;
        }
    }
    
    // Create directory if not exists
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
    
    // Generate unique filename
    $extension = get_extension($file['name']);
    $filename = unique_filename($extension);
    $filepath = rtrim($directory, '/') . '/' . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    }
    
    return false;
}

/**
 * Delete file
 */
function delete_file($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return true;
}

/**
 * JSON response
 */
function json_response($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Success JSON response
 */
function json_success($data = [], $message = 'Success') {
    json_response([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Error JSON response
 */
function json_error($message, $statusCode = 400, $errors = []) {
    json_response([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ], $statusCode);
}

/**
 * Get client IP address
 */
function get_client_ip() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }
    
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

/**
 * Get user agent
 */
function get_user_agent() {
    return $_SERVER['HTTP_USER_AGENT'] ?? '';
}

/**
 * Check if mobile device
 */
function is_mobile() {
    $userAgent = get_user_agent();
    return preg_match('/Mobile|Android|iPhone|iPad|iPod|webOS|BlackBerry|Opera Mini|IEMobile/i', $userAgent);
}

/**
 * Pluralize word (simple English)
 */
function pluralize($count, $singular, $plural = null) {
    if ($plural === null) {
        $plural = $singular . 's';
    }
    return $count == 1 ? $singular : $plural;
}

/**
 * Array to HTML select options
 */
function options_html($options, $selected = null, $placeholder = null) {
    $html = '';
    
    if ($placeholder !== null) {
        $html .= '<option value="">' . htmlspecialchars($placeholder) . '</option>';
    }
    
    foreach ($options as $value => $label) {
        $isSelected = $selected !== null && $value == $selected ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($value) . '"' . $isSelected . '>' . htmlspecialchars($label) . '</option>';
    }
    
    return $html;
}

/**
 * Generate pagination HTML
 */
function pagination_html($currentPage, $totalPages, $baseUrl, $queryParam = 'page') {
    if ($totalPages <= 1) return '';
    
    $html = '<nav class="pagination"><ul>';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<li><a href="' . $baseUrl . '?' . $queryParam . '=' . ($currentPage - 1) . '">&laquo; আগে</a></li>';
    }
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $html .= '<li><a href="' . $baseUrl . '?' . $queryParam . '=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li><span>...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i == $currentPage ? ' class="active"' : '';
        $html .= '<li' . $active . '><a href="' . $baseUrl . '?' . $queryParam . '=' . $i . '">' . $i . '</a></li>';
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li><span>...</span></li>';
        }
        $html .= '<li><a href="' . $baseUrl . '?' . $queryParam . '=' . $totalPages . '">' . $totalPages . '</a></li>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<li><a href="' . $baseUrl . '?' . $queryParam . '=' . ($currentPage + 1) . '">পরে &raquo;</a></li>';
    }
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * Calculate age from date of birth
 */
function calculate_age($dob) {
    $birthDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birthDate);
    return $age->y;
}

/**
 * Get time ago string
 */
function time_ago($datetime) {
    $timestamp = is_string($datetime) ? strtotime($datetime) : $datetime;
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'এইমাত্র';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' মিনিট আগে';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' ঘন্টা আগে';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' দিন আগে';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' সপ্তাহ আগে';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' মাস আগে';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' বছর আগে';
    }
}

/**
 * Mask email address
 */
function mask_email($email) {
    $parts = explode('@', $email);
    if (count($parts) !== 2) return $email;
    
    $name = $parts[0];
    $domain = $parts[1];
    
    $maskedName = substr($name, 0, 2) . str_repeat('*', max(0, strlen($name) - 2));
    
    return $maskedName . '@' . $domain;
}

/**
 * Mask phone number
 */
function mask_phone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) < 6) return $phone;
    
    return substr($phone, 0, 3) . str_repeat('*', strlen($phone) - 6) . substr($phone, -3);
}

/**
 * Generate breadcrumb HTML
 */
function breadcrumb_html($items) {
    $html = '<nav class="breadcrumb"><ol>';
    
    $count = count($items);
    foreach ($items as $index => $item) {
        $isLast = $index === $count - 1;
        
        if ($isLast) {
            $html .= '<li class="active">' . htmlspecialchars($item['label']) . '</li>';
        } else {
            $html .= '<li><a href="' . htmlspecialchars($item['url']) . '">' . htmlspecialchars($item['label']) . '</a></li>';
        }
    }
    
    $html .= '</ol></nav>';
    
    return $html;
}

/**
 * Debug dump and die
 */
function dd(...$vars) {
    echo '<pre style="background:#1e1e1e;color:#f8f8f2;padding:15px;border-radius:8px;overflow:auto;">';
    foreach ($vars as $var) {
        var_dump($var);
        echo "\n";
    }
    echo '</pre>';
    die;
}

/**
 * Debug dump without dying
 */
function dump(...$vars) {
    echo '<pre style="background:#1e1e1e;color:#f8f8f2;padding:15px;border-radius:8px;overflow:auto;">';
    foreach ($vars as $var) {
        var_dump($var);
        echo "\n";
    }
    echo '</pre>';
}
