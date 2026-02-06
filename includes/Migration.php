<?php
/**
 * Database Migration System
 * MediVerse Project
 * 
 * Manages database schema changes over time
 */

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/logger.php';

class Migration {
    private $conn;
    private $migrationsPath;
    private $migrationsTable = 'migrations';
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
        $this->migrationsPath = __DIR__ . '/../database/migrations';
        
        // Create migrations table if not exists
        $this->createMigrationsTable();
    }
    
    /**
     * Create the migrations tracking table
     */
    private function createMigrationsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->migrationsTable}` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `migration` VARCHAR(255) NOT NULL,
            `batch` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->conn->query($sql);
    }
    
    /**
     * Get all migration files
     */
    public function getMigrationFiles() {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }
        
        $files = glob($this->migrationsPath . '/*.sql');
        $migrations = [];
        
        foreach ($files as $file) {
            $filename = basename($file, '.sql');
            $migrations[] = [
                'name' => $filename,
                'file' => $file,
                'content' => file_get_contents($file)
            ];
        }
        
        usort($migrations, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        
        return $migrations;
    }
    
    /**
     * Get applied migrations
     */
    public function getAppliedMigrations() {
        $result = $this->conn->query("SELECT migration FROM {$this->migrationsTable} ORDER BY id");
        $migrations = [];
        
        while ($row = $result->fetch_assoc()) {
            $migrations[] = $row['migration'];
        }
        
        return $migrations;
    }
    
    /**
     * Get pending migrations
     */
    public function getPendingMigrations() {
        $files = $this->getMigrationFiles();
        $applied = $this->getAppliedMigrations();
        
        return array_filter($files, function($file) use ($applied) {
            return !in_array($file['name'], $applied);
        });
    }
    
    /**
     * Run all pending migrations
     */
    public function migrate() {
        $pending = $this->getPendingMigrations();
        
        if (empty($pending)) {
            return [
                'success' => true,
                'message' => 'Nothing to migrate.',
                'migrated' => 0
            ];
        }
        
        $batch = $this->getNextBatch();
        $migrated = 0;
        $errors = [];
        
        foreach ($pending as $migration) {
            try {
                $this->runMigration($migration, $batch);
                $migrated++;
                log_info('Migration applied', ['migration' => $migration['name']]);
            } catch (Exception $e) {
                $errors[] = [
                    'migration' => $migration['name'],
                    'error' => $e->getMessage()
                ];
                log_error('Migration failed', ['migration' => $migration['name'], 'error' => $e->getMessage()]);
            }
        }
        
        return [
            'success' => empty($errors),
            'message' => $migrated . ' migrations completed.',
            'migrated' => $migrated,
            'errors' => $errors
        ];
    }
    
    /**
     * Run a single migration
     */
    private function runMigration($migration, $batch) {
        // Execute the SQL
        $this->conn->multi_query($migration['content']);
        
        // Clear any results
        while ($this->conn->more_results()) {
            $this->conn->next_result();
            $result = $this->conn->store_result();
            if ($result) {
                $result->free();
            }
        }
        
        // Check for errors
        if ($this->conn->error) {
            throw new Exception($this->conn->error);
        }
        
        // Record the migration
        $stmt = $this->conn->prepare("INSERT INTO {$this->migrationsTable} (migration, batch) VALUES (?, ?)");
        $stmt->bind_param('si', $migration['name'], $batch);
        $stmt->execute();
        $stmt->close();
    }
    
    /**
     * Get the next batch number
     */
    private function getNextBatch() {
        $result = $this->conn->query("SELECT COALESCE(MAX(batch), 0) + 1 as next_batch FROM {$this->migrationsTable}");
        $row = $result->fetch_assoc();
        return (int)$row['next_batch'];
    }
    
    /**
     * Rollback the last migration batch
     */
    public function rollback() {
        $result = $this->conn->query("SELECT migration FROM {$this->migrationsTable} WHERE batch = (SELECT MAX(batch) FROM {$this->migrationsTable})");
        
        $migrations = [];
        while ($row = $result->fetch_assoc()) {
            $migrations[] = $row['migration'];
        }
        
        if (empty($migrations)) {
            return [
                'success' => true,
                'message' => 'Nothing to rollback.',
                'rolled_back' => 0
            ];
        }
        
        // Get the migration files to find rollback SQL
        $files = $this->getMigrationFiles();
        $fileMap = [];
        foreach ($files as $file) {
            $fileMap[$file['name']] = $file;
        }
        
        $rolledBack = 0;
        $errors = [];
        
        // Rollback in reverse order
        foreach (array_reverse($migrations) as $migrationName) {
            if (isset($fileMap[$migrationName])) {
                try {
                    $this->runRollback($fileMap[$migrationName]);
                    $rolledBack++;
                    log_info('Migration rolled back', ['migration' => $migrationName]);
                } catch (Exception $e) {
                    $errors[] = [
                        'migration' => $migrationName,
                        'error' => $e->getMessage()
                    ];
                    log_error('Rollback failed', ['migration' => $migrationName, 'error' => $e->getMessage()]);
                }
            }
        }
        
        return [
            'success' => empty($errors),
            'message' => $rolledBack . ' migrations rolled back.',
            'rolled_back' => $rolledBack,
            'errors' => $errors
        ];
    }
    
    /**
     * Run rollback SQL
     */
    private function runRollback($migration) {
        // Look for ROLLBACK section in the SQL file
        $content = $migration['content'];
        
        // Check if there's a ROLLBACK section
        if (preg_match('/-- ROLLBACK\s*(.*?)$/s', $content, $matches)) {
            $rollbackSql = trim($matches[1]);
            
            if (!empty($rollbackSql)) {
                $this->conn->multi_query($rollbackSql);
                
                while ($this->conn->more_results()) {
                    $this->conn->next_result();
                    $result = $this->conn->store_result();
                    if ($result) {
                        $result->free();
                    }
                }
                
                if ($this->conn->error) {
                    throw new Exception($this->conn->error);
                }
            }
        }
        
        // Remove from migrations table
        $stmt = $this->conn->prepare("DELETE FROM {$this->migrationsTable} WHERE migration = ?");
        $stmt->bind_param('s', $migration['name']);
        $stmt->execute();
        $stmt->close();
    }
    
    /**
     * Refresh all migrations (rollback all and re-run)
     */
    public function refresh() {
        $rollback = $this->rollback();
        
        if (!$rollback['success']) {
            return $rollback;
        }
        
        return $this->migrate();
    }
    
    /**
     * Get migration status
     */
    public function status() {
        $files = $this->getMigrationFiles();
        $applied = $this->getAppliedMigrations();
        $pending = $this->getPendingMigrations();
        
        return [
            'total_migrations' => count($files),
            'applied' => count($applied),
            'pending' => count($pending),
            'pending_list' => array_map(function($m) { return $m['name']; }, $pending),
            'applied_list' => $applied,
            'next_batch' => $this->getNextBatch()
        ];
    }
    
    /**
     * Create a new migration file
     */
    public static function create($name, $upSql, $downSql = '') {
        $filename = date('Y_m_d_His') . '_' . $name . '.sql';
        $path = __DIR__ . '/../database/migrations/' . $filename;
        
        $content = "-- Migration: {$name}\n";
        $content .= "-- Created at: " . date('Y-m-d H:i:s') . "\n\n";
        $content .= "-- UP\n";
        $content .= $upSql;
        $content .= "\n\n-- ROLLBACK\n";
        $content .= $downSql ?: "-- Add rollback SQL here\n";
        
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        
        file_put_contents($path, $content);
        
        return $filename;
    }
}

/**
 * Run migrations via CLI or browser
 */
function run_migrations() {
    $migration = new Migration();
    
    if (is_ajax() || isset($_GET['json'])) {
        header('Content-Type: application/json');
        echo json_encode($migration->migrate(), JSON_UNESCAPED_UNICODE);
    } else {
        $result = $migration->migrate();
        echo '<div style="font-family: Arial; padding: 20px;">';
        echo '<h2>Database Migration</h2>';
        echo '<p>' . e($result['message']) . '</p>';
        echo '<p>Migrated: ' . $result['migrated'] . '</p>';
        if (!empty($result['errors'])) {
            echo '<h3>Errors:</h3>';
            foreach ($result['errors'] as $error) {
                echo '<p style="color: red;">' . e($error['migration']) . ': ' . e($error['error']) . '</p>';
            }
        }
        echo '<p><a href="?">Refresh</a></p>';
        echo '</div>';
    }
}

/**
 * Run rollback via CLI or browser
 */
function run_rollback() {
    $migration = new Migration();
    
    if (is_ajax() || isset($_GET['json'])) {
        header('Content-Type: application/json');
        echo json_encode($migration->rollback(), JSON_UNESCAPED_UNICODE);
    } else {
        $result = $migration->rollback();
        echo '<div style="font-family: Arial; padding: 20px;">';
        echo '<h2>Database Rollback</h2>';
        echo '<p>' . e($result['message']) . '</p>';
        echo '<p>Rolled back: ' . $result['rolled_back'] . '</p>';
        if (!empty($result['errors'])) {
            echo '<h3>Errors:</h3>';
            foreach ($result['errors'] as $error) {
                echo '<p style="color: red;">' . e($error['migration']) . ': ' . e($error['error']) . '</p>';
            }
        }
        echo '<p><a href="?">Refresh</a></p>';
        echo '</div>';
    }
}
