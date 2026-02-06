<?php
/**
 * Database Abstraction Layer
 * MediVerse Project
 * 
 * Provides a clean interface for database operations with:
 * - Connection pooling simulation
 * - Query builder
 * - Prepared statement helpers
 * - Transaction support
 * - Query logging and performance monitoring
 */

require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/logger.php';

class Database {
    private static $instance = null;
    private $conn;
    private $queryCount = 0;
    private $queryTime = 0;
    private $lastQuery = '';
    private $inTransaction = false;
    
    /**
     * Private constructor for singleton pattern
     */
    private function __construct() {
        $this->connect();
    }
    
    /**
     * Get database instance (singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Connect to database
     */
    private function connect() {
        $host = 'localhost';
        $username = 'root';
        $password = '';
        $database = 'mediverse2_0';
        
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        $this->conn = new mysqli($host, $username, $password, $database);
        $this->conn->set_charset('utf8mb4');
    }
    
    /**
     * Get raw connection (for backward compatibility)
     */
    public function getConnection() {
        return $this->conn;
    }
    
    /**
     * Execute a prepared statement
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Parameter types (s=string, i=int, d=double, b=blob)
     * @return mysqli_result|bool
     */
    public function execute($query, $params = [], $types = '') {
        $startTime = microtime(true);
        $this->lastQuery = $query;
        
        try {
            $stmt = $this->conn->prepare($query);
            
            if (!empty($params)) {
                if (empty($types)) {
                    $types = $this->detectTypes($params);
                }
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            $this->queryCount++;
            $this->queryTime += microtime(true) - $startTime;
            
            // Log query in debug mode
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                Logger::query($query, $params, microtime(true) - $startTime);
            }
            
            return $result !== false ? $result : true;
            
        } catch (mysqli_sql_exception $e) {
            Logger::error('Database query failed', [
                'query' => $query,
                'params' => $params,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Fetch all rows from a query
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @param string $types Parameter types
     * @param int $cacheTTL Cache TTL in seconds (0 = no cache)
     * @return array
     */
    public function fetchAll($query, $params = [], $types = '', $cacheTTL = 0) {
        // Try cache first
        if ($cacheTTL > 0) {
            $cacheKey = 'db_' . md5($query . serialize($params));
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $result = $this->execute($query, $params, $types);
        $data = $result->fetch_all(MYSQLI_ASSOC);
        
        // Cache result
        if ($cacheTTL > 0) {
            Cache::set($cacheKey, $data, $cacheTTL);
        }
        
        return $data;
    }
    
    /**
     * Fetch single row from a query
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @param string $types Parameter types
     * @return array|null
     */
    public function fetchOne($query, $params = [], $types = '') {
        $result = $this->execute($query, $params, $types);
        return $result->fetch_assoc();
    }
    
    /**
     * Fetch single value from a query
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @param string $types Parameter types
     * @return mixed
     */
    public function fetchValue($query, $params = [], $types = '') {
        $row = $this->fetchOne($query, $params, $types);
        return $row ? reset($row) : null;
    }
    
    /**
     * Insert a row and return insert ID
     * 
     * @param string $table Table name
     * @param array $data Associative array of column => value
     * @return int Insert ID
     */
    public function insert($table, $data) {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($data), '?');
        $values = array_values($data);
        
        $query = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );
        
        $this->execute($query, $values);
        return $this->conn->insert_id;
    }
    
    /**
     * Update rows in a table
     * 
     * @param string $table Table name
     * @param array $data Associative array of column => value
     * @param string $where WHERE clause
     * @param array $whereParams Parameters for WHERE clause
     * @return int Affected rows
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setClauses = [];
        $values = [];
        
        foreach ($data as $column => $value) {
            $setClauses[] = "`{$column}` = ?";
            $values[] = $value;
        }
        
        $values = array_merge($values, $whereParams);
        
        $query = sprintf(
            "UPDATE `%s` SET %s WHERE %s",
            $table,
            implode(', ', $setClauses),
            $where
        );
        
        $this->execute($query, $values);
        return $this->conn->affected_rows;
    }
    
    /**
     * Delete rows from a table
     * 
     * @param string $table Table name
     * @param string $where WHERE clause
     * @param array $params Parameters for WHERE clause
     * @return int Affected rows
     */
    public function delete($table, $where, $params = []) {
        $query = sprintf("DELETE FROM `%s` WHERE %s", $table, $where);
        $this->execute($query, $params);
        return $this->conn->affected_rows;
    }
    
    /**
     * Count rows in a table
     * 
     * @param string $table Table name
     * @param string $where WHERE clause (optional)
     * @param array $params Parameters (optional)
     * @return int Row count
     */
    public function count($table, $where = '1', $params = []) {
        $query = sprintf("SELECT COUNT(*) FROM `%s` WHERE %s", $table, $where);
        return (int) $this->fetchValue($query, $params);
    }
    
    /**
     * Check if a row exists
     * 
     * @param string $table Table name
     * @param string $where WHERE clause
     * @param array $params Parameters
     * @return bool
     */
    public function exists($table, $where, $params = []) {
        return $this->count($table, $where, $params) > 0;
    }
    
    /**
     * Begin a transaction
     */
    public function beginTransaction() {
        if (!$this->inTransaction) {
            $this->conn->begin_transaction();
            $this->inTransaction = true;
        }
    }
    
    /**
     * Commit a transaction
     */
    public function commit() {
        if ($this->inTransaction) {
            $this->conn->commit();
            $this->inTransaction = false;
        }
    }
    
    /**
     * Rollback a transaction
     */
    public function rollback() {
        if ($this->inTransaction) {
            $this->conn->rollback();
            $this->inTransaction = false;
        }
    }
    
    /**
     * Execute callback within a transaction
     * 
     * @param callable $callback Function to execute
     * @return mixed Result of callback
     */
    public function transaction(callable $callback) {
        $this->beginTransaction();
        
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Auto-detect parameter types
     */
    private function detectTypes($params) {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif (is_null($param)) {
                $types .= 's';
            } else {
                $types .= 's';
            }
        }
        return $types;
    }
    
    /**
     * Escape string for LIKE queries
     */
    public function escapeLike($string) {
        return addcslashes($string, '%_');
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
    
    /**
     * Get affected rows from last query
     */
    public function affectedRows() {
        return $this->conn->affected_rows;
    }
    
    /**
     * Get last error
     */
    public function lastError() {
        return $this->conn->error;
    }
    
    /**
     * Get query statistics
     */
    public function getStats() {
        return [
            'query_count' => $this->queryCount,
            'total_time' => round($this->queryTime * 1000, 2) . 'ms',
            'avg_time' => $this->queryCount > 0 
                ? round(($this->queryTime / $this->queryCount) * 1000, 2) . 'ms' 
                : '0ms'
        ];
    }
    
    /**
     * Get last executed query
     */
    public function getLastQuery() {
        return $this->lastQuery;
    }
    
    /**
     * Close connection
     */
    public function close() {
        if ($this->conn) {
            $this->conn->close();
            $this->conn = null;
        }
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Query Builder Class
 */
class QueryBuilder {
    private $db;
    private $table;
    private $select = '*';
    private $where = [];
    private $whereParams = [];
    private $orderBy = [];
    private $limit = null;
    private $offset = null;
    private $joins = [];
    
    public function __construct($table) {
        $this->db = Database::getInstance();
        $this->table = $table;
    }
    
    /**
     * Static factory method
     */
    public static function table($table) {
        return new self($table);
    }
    
    /**
     * Set columns to select
     */
    public function select($columns) {
        $this->select = is_array($columns) ? implode(', ', $columns) : $columns;
        return $this;
    }
    
    /**
     * Add WHERE condition
     */
    public function where($column, $operator, $value = null) {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $this->where[] = "`{$column}` {$operator} ?";
        $this->whereParams[] = $value;
        return $this;
    }
    
    /**
     * Add WHERE IN condition
     */
    public function whereIn($column, array $values) {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->where[] = "`{$column}` IN ({$placeholders})";
        $this->whereParams = array_merge($this->whereParams, $values);
        return $this;
    }
    
    /**
     * Add WHERE LIKE condition
     */
    public function whereLike($column, $value) {
        $this->where[] = "`{$column}` LIKE ?";
        $this->whereParams[] = $value;
        return $this;
    }
    
    /**
     * Add ORDER BY
     */
    public function orderBy($column, $direction = 'ASC') {
        $this->orderBy[] = "`{$column}` {$direction}";
        return $this;
    }
    
    /**
     * Set LIMIT
     */
    public function limit($limit) {
        $this->limit = (int) $limit;
        return $this;
    }
    
    /**
     * Set OFFSET
     */
    public function offset($offset) {
        $this->offset = (int) $offset;
        return $this;
    }
    
    /**
     * Add JOIN
     */
    public function join($table, $condition, $type = 'INNER') {
        $this->joins[] = "{$type} JOIN `{$table}` ON {$condition}";
        return $this;
    }
    
    /**
     * Add LEFT JOIN
     */
    public function leftJoin($table, $condition) {
        return $this->join($table, $condition, 'LEFT');
    }
    
    /**
     * Build the query
     */
    private function buildQuery() {
        $query = "SELECT {$this->select} FROM `{$this->table}`";
        
        if (!empty($this->joins)) {
            $query .= ' ' . implode(' ', $this->joins);
        }
        
        if (!empty($this->where)) {
            $query .= ' WHERE ' . implode(' AND ', $this->where);
        }
        
        if (!empty($this->orderBy)) {
            $query .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        
        if ($this->limit !== null) {
            $query .= " LIMIT {$this->limit}";
            if ($this->offset !== null) {
                $query .= " OFFSET {$this->offset}";
            }
        }
        
        return $query;
    }
    
    /**
     * Get all results
     */
    public function get($cacheTTL = 0) {
        return $this->db->fetchAll($this->buildQuery(), $this->whereParams, '', $cacheTTL);
    }
    
    /**
     * Get first result
     */
    public function first() {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }
    
    /**
     * Get count
     */
    public function count() {
        $this->select = 'COUNT(*) as count';
        $result = $this->first();
        return $result ? (int) $result['count'] : 0;
    }
    
    /**
     * Check if exists
     */
    public function exists() {
        return $this->count() > 0;
    }
    
    /**
     * Insert data
     */
    public function insert(array $data) {
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Update data
     */
    public function update(array $data) {
        $where = !empty($this->where) ? implode(' AND ', $this->where) : '1=0';
        return $this->db->update($this->table, $data, $where, $this->whereParams);
    }
    
    /**
     * Delete rows
     */
    public function delete() {
        $where = !empty($this->where) ? implode(' AND ', $this->where) : '1=0';
        return $this->db->delete($this->table, $where, $this->whereParams);
    }
}

/**
 * Helper function to get database instance
 */
function db() {
    return Database::getInstance();
}

/**
 * Helper function to create query builder
 */
function query($table) {
    return QueryBuilder::table($table);
}
