<?php
/**
 * Soft Delete Manager Class
 * MediVerse Project
 * 
 * Handles soft deletion and restoration of records with automatic Activity Logging
 */

class SoftDeleteManager {
    private $conn;
    private $activityLog;
    private $currentUserId;
    
    /**
     * Constructor
     * @param mysqli $conn Database connection
     * @param ActivityLog $activityLog Activity logging instance
     * @param int $currentUserId Current user ID
     */
    public function __construct($conn, $activityLog, $currentUserId = null) {
        $this->conn = $conn;
        $this->activityLog = $activityLog;
        $this->currentUserId = $currentUserId ?? ($_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? null);
    }
    
    /**
     * Soft delete a record by setting deleted_at timestamp
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @param string $reason Optional reason for deletion
     * @return bool Success status
     */
    public function softDelete($tableName, $recordId, $reason = null) {
        try {
            $query = "UPDATE `$tableName` 
                     SET `deleted_at` = NOW(), `deleted_by` = ?
                     WHERE `id` = ? AND `deleted_at` IS NULL";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                error_log("SoftDelete Prepare Error: " . $this->conn->error);
                return false;
            }
            
            $stmt->bind_param("ii", $this->currentUserId, $recordId);
            $result = $stmt->execute();
            $stmt->close();
            
            if ($result) {
                // Log the soft deletion
                $additionalData = [
                    'table_name' => $tableName,
                    'record_id' => $recordId,
                    'reason' => $reason,
                    'deleted_by_user_id' => $this->currentUserId
                ];
                
                $this->activityLog->log(
                    'SOFT_DELETE',
                    'RECORD_SOFT_DELETED',
                    "Record soft deleted from {$tableName}#{$recordId}" . ($reason ? " - Reason: {$reason}" : ""),
                    $tableName,
                    $recordId,
                    'SUCCESS',
                    $additionalData
                );
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("SoftDelete Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Restore a soft deleted record
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @param string $reason Optional reason for restoration
     * @return bool Success status
     */
    public function restore($tableName, $recordId, $reason = null) {
        try {
            $query = "UPDATE `$tableName` 
                     SET `deleted_at` = NULL, `deleted_by` = NULL
                     WHERE `id` = ? AND `deleted_at` IS NOT NULL";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                error_log("Restore Prepare Error: " . $this->conn->error);
                return false;
            }
            
            $stmt->bind_param("i", $recordId);
            $result = $stmt->execute();
            $stmt->close();
            
            if ($result) {
                // Log the restoration
                $additionalData = [
                    'table_name' => $tableName,
                    'record_id' => $recordId,
                    'reason' => $reason,
                    'restored_by_user_id' => $this->currentUserId
                ];
                
                $this->activityLog->log(
                    'SOFT_DELETE',
                    'RECORD_RESTORED',
                    "Soft deleted record restored from {$tableName}#{$recordId}" . ($reason ? " - Reason: {$reason}" : ""),
                    $tableName,
                    $recordId,
                    'SUCCESS',
                    $additionalData
                );
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("Restore Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Permanently delete a soft-deleted record
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @return bool Success status
     */
    public function permanentlyDelete($tableName, $recordId) {
        try {
            // First verify it's soft deleted
            $checkStmt = $this->conn->prepare("SELECT id FROM `$tableName` WHERE `id` = ? AND `deleted_at` IS NOT NULL");
            $checkStmt->bind_param("i", $recordId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkStmt->close();
            
            if ($checkResult->num_rows === 0) {
                error_log("Record not found or not soft deleted: {$tableName}#{$recordId}");
                return false;
            }
            
            // Perform permanent deletion
            $query = "DELETE FROM `$tableName` WHERE `id` = ? AND `deleted_at` IS NOT NULL";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                error_log("PermanentDelete Prepare Error: " . $this->conn->error);
                return false;
            }
            
            $stmt->bind_param("i", $recordId);
            $result = $stmt->execute();
            $stmt->close();
            
            if ($result) {
                // Log permanent deletion
                $additionalData = [
                    'table_name' => $tableName,
                    'record_id' => $recordId,
                    'permanently_deleted_by' => $this->currentUserId
                ];
                
                $this->activityLog->log(
                    'SOFT_DELETE',
                    'RECORD_PERMANENTLY_DELETED',
                    "Soft deleted record permanently deleted from {$tableName}#{$recordId}",
                    $tableName,
                    $recordId,
                    'SUCCESS',
                    $additionalData
                );
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("PermanentDelete Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get soft deleted records from a table
     * @param string $tableName Table name
     * @param int $limit Records to retrieve
     * @param int $offset Starting position
     * @return array Array of deleted records
     */
    public function getDeletedRecords($tableName, $limit = 50, $offset = 0) {
        try {
            $query = "SELECT r.*, u.full_name as deleted_by_name 
                     FROM `$tableName` r
                     LEFT JOIN users u ON r.deleted_by = u.id
                     WHERE r.deleted_at IS NOT NULL
                     ORDER BY r.deleted_at DESC
                     LIMIT ? OFFSET ?";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                return [];
            }
            
            $stmt->bind_param("ii", $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            $records = [];
            
            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }
            
            $stmt->close();
            return $records;
        } catch (Exception $e) {
            error_log("GetDeletedRecords Exception: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all soft deleted records count from a table
     * @param string $tableName Table name
     * @return int Count of deleted records
     */
    public function getDeletedRecordsCount($tableName) {
        try {
            $query = "SELECT COUNT(*) as total FROM `$tableName` WHERE `deleted_at` IS NOT NULL";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                return 0;
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            
            return $row['total'] ?? 0;
        } catch (Exception $e) {
            error_log("GetDeletedRecordsCount Exception: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get active (non-deleted) records from a table
     * @param string $tableName Table name
     * @param int $limit Records to retrieve
     * @param int $offset Starting position
     * @return array Array of active records
     */
    public function getActiveRecords($tableName, $limit = 50, $offset = 0) {
        try {
            $query = "SELECT * FROM `$tableName` 
                     WHERE `deleted_at` IS NULL
                     ORDER BY created_at DESC
                     LIMIT ? OFFSET ?";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                return [];
            }
            
            $stmt->bind_param("ii", $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            $records = [];
            
            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }
            
            $stmt->close();
            return $records;
        } catch (Exception $e) {
            error_log("GetActiveRecords Exception: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Bulk soft delete multiple records
     * @param string $tableName Table name
     * @param array $recordIds Array of record IDs to delete
     * @param string $reason Optional reason for deletion
     * @return int Number of records deleted
     */
    public function bulkSoftDelete($tableName, $recordIds, $reason = null) {
        if (empty($recordIds)) {
            return 0;
        }
        
        try {
            $placeholders = implode(',', array_fill(0, count($recordIds), '?'));
            $query = "UPDATE `$tableName` 
                     SET `deleted_at` = NOW(), `deleted_by` = ?
                     WHERE `id` IN ($placeholders) AND `deleted_at` IS NULL";
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                return 0;
            }
            
            // Build type string and parameters
            $types = str_repeat('i', count($recordIds) + 1);
            $params = array_merge([$this->currentUserId], $recordIds);
            
            $stmt->bind_param($types, ...$params);
            $result = $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            if ($result && $affectedRows > 0) {
                $this->activityLog->log(
                    'SOFT_DELETE',
                    'BULK_SOFT_DELETE',
                    "Bulk soft deleted {$affectedRows} records from {$tableName}" . ($reason ? " - Reason: {$reason}" : ""),
                    $tableName,
                    null,
                    'SUCCESS',
                    [
                        'table_name' => $tableName,
                        'record_count' => $affectedRows,
                        'reason' => $reason
                    ]
                );
            }
            
            return $affectedRows;
        } catch (Exception $e) {
            error_log("BulkSoftDelete Exception: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Restore deletion - undo recent soft deletions within timeframe
     * @param string $tableName Table name
     * @param int $hoursAgo Hours to look back
     * @param int $deletedById User ID who performed deletion (optional)
     * @return int Number of records restored
     */
    public function undoRecentDeletions($tableName, $hoursAgo = 24, $deletedById = null) {
        try {
            $query = "UPDATE `$tableName` 
                     SET `deleted_at` = NULL, `deleted_by` = NULL
                     WHERE `deleted_at` IS NOT NULL
                     AND `deleted_at` > DATE_SUB(NOW(), INTERVAL ? HOUR)";
            
            $params = [$hoursAgo];
            $types = "i";
            
            if ($deletedById !== null) {
                $query .= " AND `deleted_by` = ?";
                $params[] = $deletedById;
                $types .= "i";
            }
            
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                return 0;
            }
            
            $stmt->bind_param($types, ...$params);
            $result = $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            if ($result && $affectedRows > 0) {
                $this->activityLog->log(
                    'SOFT_DELETE',
                    'UNDO_DELETIONS',
                    "Undid {$affectedRows} deletions from {$tableName}",
                    $tableName,
                    null,
                    'SUCCESS',
                    [
                        'table_name' => $tableName,
                        'restored_count' => $affectedRows,
                        'hours_ago' => $hoursAgo
                    ]
                );
            }
            
            return $affectedRows;
        } catch (Exception $e) {
            error_log("UndoRecentDeletions Exception: " . $e->getMessage());
            return 0;
        }
    }
}
?>
