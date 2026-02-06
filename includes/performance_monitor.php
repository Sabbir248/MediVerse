<?php
/**
 * Query Performance Monitor
 * MediVerse Project
 * 
 * Tracks and logs query execution times for performance optimization
 */

require_once __DIR__ . '/logger.php';

class QueryMonitor {
    private static $instance = null;
    private $queries = [];
    private $enabled = false;
    private $slowQueryThreshold = 1.0; // seconds
    
    private function __construct() {
        // Check if monitoring is enabled (default: disabled in production)
        $this->enabled = defined('QUERY_MONITORING') ? QUERY_MONITORING : (DEBUG_MODE === true);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Start monitoring a query
     */
    public function start($query, $params = []) {
        if (!$this->enabled) return;
        
        $this->queries[] = [
            'query' => $query,
            'params' => $params,
            'start_time' => microtime(true),
            'end_time' => null,
            'duration' => null,
            'memory' => memory_get_usage(true)
        ];
        
        return count($this->queries) - 1;
    }
    
    /**
     * Stop monitoring a query
     */
    public function stop($index) {
        if (!$this->enabled || !isset($this->queries[$index])) return;
        
        $this->queries[$index]['end_time'] = microtime(true);
        $this->queries[$index]['duration'] = 
            $this->queries[$index]['end_time'] - $this->queries[$index]['start_time'];
        $this->queries[$index]['memory_end'] = memory_get_usage(true);
        $this->queries[$index]['memory_diff'] = 
            $this->queries[$index]['memory_end'] - $this->queries[$index]['memory'];
        
        // Log slow queries
        if ($this->queries[$index]['duration'] > $this->slowQueryThreshold) {
            log_warning('Slow query detected', [
                'query' => substr($this->queries[$index]['query'], 0, 200),
                'duration' => round($this->queries[$index]['duration'] * 1000, 2) . 'ms',
                'params' => $this->queries[$index]['params']
            ]);
        }
    }
    
    /**
     * Get all queries
     */
    public function getQueries() {
        return $this->queries;
    }
    
    /**
     * Get total execution time
     */
    public function getTotalTime() {
        $total = 0;
        foreach ($this->queries as $q) {
            if ($q['duration'] !== null) {
                $total += $q['duration'];
            }
        }
        return $total;
    }
    
    /**
     * Get query count
     */
    public function getQueryCount() {
        return count($this->queries);
    }
    
    /**
     * Get slow queries
     */
    public function getSlowQueries() {
        return array_filter($this->queries, function($q) {
            return $q['duration'] !== null && $q['duration'] > $this->slowQueryThreshold;
        });
    }
    
    /**
     * Generate report
     */
    public function generateReport() {
        $totalTime = $this->getTotalTime();
        $queryCount = $this->getQueryCount();
        $slowQueries = $this->getSlowQueries();
        
        $report = [
            'total_queries' => $queryCount,
            'total_time' => round($totalTime * 1000, 2) . 'ms',
            'avg_time' => $queryCount > 0 ? round(($totalTime / $queryCount) * 1000, 2) . 'ms' : '0ms',
            'slow_queries' => count($slowQueries),
            'queries' => array_map(function($q) {
                return [
                    'query' => substr($q['query'], 0, 100) . (strlen($q['query']) > 100 ? '...' : ''),
                    'duration' => $q['duration'] ? round($q['duration'] * 1000, 2) . 'ms' : 'N/A',
                    'memory' => $q['memory_diff'] ? number_format($q['memory_diff']) . ' bytes' : 'N/A'
                ];
            }, $this->queries)
        ];
        
        return $report;
    }
    
    /**
     * Print report (for debugging)
     */
    public function printReport() {
        if (!$this->enabled) {
            echo '<pre>Query monitoring is disabled</pre>';
            return;
        }
        
        $report = $this->generateReport();
        
        echo '<div style="background:#1e1e1e;color:#f8f8f2;padding:15px;margin:10px;border-radius:8px;max-height:400px;overflow:auto;font-family:monospace;font-size:12px;">';
        echo '<h3 style="margin-top:0;color:#4ec9b0;">📊 Query Performance Report</h3>';
        echo '<p><strong>Total Queries:</strong> ' . $report['total_queries'] . '</p>';
        echo '<p><strong>Total Time:</strong> ' . $report['total_time'] . '</p>';
        echo '<p><strong>Avg Time:</strong> ' . $report['avg_time'] . '</p>';
        echo '<p><strong>Slow Queries:</strong> ' . $report['slow_queries'] . '</p>';
        
        if (!empty($report['queries'])) {
            echo '<table style="width:100%;border-collapse:collapse;margin-top:10px;">';
            echo '<tr style="background:#333;"><th style="padding:8px;text-align:left;">Query</th><th style="padding:8px;">Duration</th><th style="padding:8px;">Memory</th></tr>';
            
            foreach ($report['queries'] as $i => $q) {
                $bg = $i % 2 === 0 ? '#2d2d2d' : '#333';
                $color = (float)str_replace('ms', '', $q['duration']) > 100 ? '#f14c4c' : '#f8f8f2';
                echo '<tr style="background:' . $bg . ';">';
                echo '<td style="padding:8px;">' . htmlspecialchars($q['query']) . '</td>';
                echo '<td style="padding:8px;color:' . $color . ';">' . $q['duration'] . '</td>';
                echo '<td style="padding:8px;">' . $q['memory'] . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        
        echo '</div>';
    }
    
    /**
     * Clear all queries
     */
    public function reset() {
        $this->queries = [];
    }
    
    /**
     * Set slow query threshold
     */
    public function setSlowThreshold($seconds) {
        $this->slowQueryThreshold = (float)$seconds;
    }
}

/**
 * Helper function to measure query time
 */
function measure_query($query, $params = [], callable $callback) {
    $monitor = QueryMonitor::getInstance();
    $index = $monitor->start($query, $params);
    
    $result = $callback();
    
    $monitor->stop($index);
    
    return $result;
}

/**
 * Log performance metrics
 */
function log_performance($action, $metrics) {
    log_info('Performance: ' . $action, $metrics);
}

/**
 * Format bytes to human readable
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Measure page load time
 */
function measure_page_load() {
    static $startTime = null;
    
    if ($startTime === null) {
        $startTime = microtime(true);
        return 0;
    }
    
    return microtime(true) - $startTime;
}

/**
 * Get memory usage
 */
function get_memory_usage() {
    return memory_get_usage(true);
}

/**
 * Print page performance summary (call at end of page)
 */
function print_performance_summary() {
    $enabled = defined('QUERY_MONITORING') ? QUERY_MONITORING : (defined('DEBUG_MODE') && DEBUG_MODE);
    if (!$enabled) {
        return;
    }
    
    $loadTime = measure_page_load();
    $memory = get_memory_usage();
    $monitor = QueryMonitor::getInstance();
    
    echo '<div style="position:fixed;bottom:10px;right:10px;background:rgba(0,0,0,0.8);color:#0f0;padding:10px;border-radius:8px;font-family:monospace;font-size:12px;z-index:9999;">';
    echo '<strong>Performance Summary</strong><br>';
    echo 'Load Time: ' . round($loadTime * 1000, 2) . 'ms<br>';
    echo 'Memory: ' . format_bytes($memory) . '<br>';
    echo 'Queries: ' . $monitor->getQueryCount() . '<br>';
    echo 'DB Time: ' . round($monitor->getTotalTime() * 1000, 2) . 'ms';
    echo '</div>';
}
