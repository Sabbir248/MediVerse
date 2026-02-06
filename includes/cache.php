<?php
/**
 * Simple File-Based Cache Helper
 * MediVerse Project
 * 
 * Provides caching for frequently accessed data to reduce database load
 */

class Cache {
    private static $cacheDir = null;
    private static $defaultTTL = 300; // 5 minutes default
    
    /**
     * Initialize cache directory
     */
    private static function init() {
        if (self::$cacheDir === null) {
            self::$cacheDir = sys_get_temp_dir() . '/mediverse_cache';
            if (!is_dir(self::$cacheDir)) {
                mkdir(self::$cacheDir, 0755, true);
            }
        }
    }
    
    /**
     * Generate cache key from string
     */
    private static function getKey($key) {
        return md5($key);
    }
    
    /**
     * Get cache file path
     */
    private static function getFilePath($key) {
        self::init();
        return self::$cacheDir . '/' . self::getKey($key) . '.cache';
    }
    
    /**
     * Get cached value
     * 
     * @param string $key Cache key
     * @return mixed|null Cached value or null if not found/expired
     */
    public static function get($key) {
        $file = self::getFilePath($key);
        
        if (!file_exists($file)) {
            return null;
        }
        
        $data = unserialize(file_get_contents($file));
        
        if (!$data || !isset($data['expires']) || !isset($data['value'])) {
            return null;
        }
        
        // Check if expired
        if ($data['expires'] < time()) {
            unlink($file);
            return null;
        }
        
        return $data['value'];
    }
    
    /**
     * Set cached value
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $ttl Time to live in seconds
     * @return bool Success status
     */
    public static function set($key, $value, $ttl = null) {
        $file = self::getFilePath($key);
        $ttl = $ttl ?? self::$defaultTTL;
        
        $data = [
            'expires' => time() + $ttl,
            'value' => $value
        ];
        
        return file_put_contents($file, serialize($data), LOCK_EX) !== false;
    }
    
    /**
     * Delete cached value
     * 
     * @param string $key Cache key
     * @return bool Success status
     */
    public static function delete($key) {
        $file = self::getFilePath($key);
        
        if (file_exists($file)) {
            return unlink($file);
        }
        
        return true;
    }
    
    /**
     * Check if cache exists and is valid
     * 
     * @param string $key Cache key
     * @return bool
     */
    public static function has($key) {
        return self::get($key) !== null;
    }
    
    /**
     * Get or set cache (remember pattern)
     * 
     * @param string $key Cache key
     * @param callable $callback Function to generate value if not cached
     * @param int $ttl Time to live in seconds
     * @return mixed Cached or generated value
     */
    public static function remember($key, callable $callback, $ttl = null) {
        $value = self::get($key);
        
        if ($value !== null) {
            return $value;
        }
        
        $value = $callback();
        self::set($key, $value, $ttl);
        
        return $value;
    }
    
    /**
     * Clear all cache
     * 
     * @return bool Success status
     */
    public static function flush() {
        self::init();
        $files = glob(self::$cacheDir . '/*.cache');
        
        foreach ($files as $file) {
            unlink($file);
        }
        
        return true;
    }
    
    /**
     * Clear expired cache files
     * 
     * @return int Number of files cleaned
     */
    public static function cleanup() {
        self::init();
        $files = glob(self::$cacheDir . '/*.cache');
        $cleaned = 0;
        
        foreach ($files as $file) {
            $data = unserialize(file_get_contents($file));
            if (!$data || !isset($data['expires']) || $data['expires'] < time()) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Clear cache by prefix/pattern
     * 
     * @param string $prefix Key prefix to match
     * @return int Number of files deleted
     */
    public static function clearByPrefix($prefix) {
        self::init();
        $files = glob(self::$cacheDir . '/*.cache');
        $deleted = 0;
        
        foreach ($files as $file) {
            $data = unserialize(file_get_contents($file));
            if ($data && isset($data['key']) && strpos($data['key'], $prefix) === 0) {
                unlink($file);
                $deleted++;
            }
        }
        
        return $deleted;
    }
}

/**
 * Database Query Cache Helper
 * Caches database query results
 */
class QueryCache {
    private static $enabled = true;
    
    /**
     * Enable/disable query caching
     */
    public static function setEnabled($enabled) {
        self::$enabled = $enabled;
    }
    
    /**
     * Generate cache key from query and params
     */
    private static function generateKey($query, $params = []) {
        return 'query_' . md5($query . serialize($params));
    }
    
    /**
     * Get cached query result
     * 
     * @param string $query SQL query
     * @param array $params Query parameters
     * @return array|null Cached result or null
     */
    public static function get($query, $params = []) {
        if (!self::$enabled) {
            return null;
        }
        
        $key = self::generateKey($query, $params);
        return Cache::get($key);
    }
    
    /**
     * Cache query result
     * 
     * @param string $query SQL query
     * @param array $params Query parameters
     * @param array $result Query result
     * @param int $ttl Time to live in seconds
     */
    public static function set($query, $params, $result, $ttl = 300) {
        if (!self::$enabled) {
            return;
        }
        
        $key = self::generateKey($query, $params);
        Cache::set($key, $result, $ttl);
    }
    
    /**
     * Execute query with caching
     * 
     * @param mysqli $conn Database connection
     * @param string $query SQL query
     * @param array $params Query parameters
     * @param string $types Parameter types for bind_param
     * @param int $ttl Cache TTL
     * @return array Query result
     */
    public static function query($conn, $query, $params = [], $types = '', $ttl = 300) {
        // Try to get from cache
        $cached = self::get($query, $params);
        if ($cached !== null) {
            return $cached;
        }
        
        // Execute query
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Cache result
        self::set($query, $params, $data, $ttl);
        
        return $data;
    }
    
    /**
     * Invalidate cache for a table
     * 
     * @param string $table Table name
     */
    public static function invalidateTable($table) {
        // Clear all query cache (simple approach)
        // In production, you might want more sophisticated invalidation
        Cache::flush();
    }
}

/**
 * Helper functions for easy use
 */

/**
 * Get cached value or compute and cache
 */
function cache_remember($key, $callback, $ttl = 300) {
    return Cache::remember($key, $callback, $ttl);
}

/**
 * Get cached value
 */
function cache_get($key) {
    return Cache::get($key);
}

/**
 * Set cached value
 */
function cache_set($key, $value, $ttl = 300) {
    return Cache::set($key, $value, $ttl);
}

/**
 * Delete cached value
 */
function cache_delete($key) {
    return Cache::delete($key);
}

/**
 * Clear all cache
 */
function cache_flush() {
    return Cache::flush();
}
