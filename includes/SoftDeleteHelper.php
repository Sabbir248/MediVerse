<?php
/**
 * Soft Delete Helpers
 * MediVerse Project
 * 
 * Utility functions to manage soft deletion across the application
 * Ensures consistent and safe deletion operations
 */

/**
 * Global soft delete helper
 */
class SoftDeleteHelper {
    
    /**
     * Soft delete a record with activity logging
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param int $recordId Record ID to delete
     * @param int|null $userId User ID performing deletion
     * @param string|null $reason Reason for deletion
     * @param ActivityLog|null $activityLog Activity logger instance
     * @return bool Success status
     */
    public static function delete($conn, $tableName, $recordId, $userId = null, $reason = null, $activityLog = null) {
        $userId = $userId ?? ($_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? null);
        
        try {
            // Check if table has soft delete columns
            if (!self::hasSoftDeleteColumns($conn, $tableName)) {
                error_log("Warning: Table {$tableName} does not have soft delete columns");
                return false;
            }
            
            $query = "UPDATE `$tableName` SET `deleted_at` = NOW(), `deleted_by` = ? 
                     WHERE `id` = ? AND `deleted_at` IS NULL";
            
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                error_log("SoftDelete Prepare Error: " . $conn->error);
                return false;
            }
            
            $stmt->bind_param("ii", $userId, $recordId);
            $result = $stmt->execute();
            $stmt->close();
            
            if ($result && $activityLog) {
                $activityLog->log(
                    'SOFT_DELETE',
                    'RECORD_SOFT_DELETED',
                    "Record soft deleted from {$tableName}#{$recordId}" . ($reason ? " - {$reason}" : ""),
                    $tableName,
                    $recordId,
                    'SUCCESS',
                    ['reason' => $reason, 'deleted_by' => $userId]
                );
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("SoftDelete Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Restore a soft-deleted record
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param int $recordId Record ID to restore
     * @param int|null $userId User ID performing restoration
     * @param ActivityLog|null $activityLog Activity logger instance
     * @return bool Success status
     */
    public static function restore($conn, $tableName, $recordId, $userId = null, $activityLog = null) {
        $userId = $userId ?? ($_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? null);
        
        try {
            if (!self::hasSoftDeleteColumns($conn, $tableName)) {
                return false;
            }
            
            $query = "UPDATE `$tableName` SET `deleted_at` = NULL, `deleted_by` = NULL 
                     WHERE `id` = ? AND `deleted_at` IS NOT NULL";
            
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                return false;
            }
            
            $stmt->bind_param("i", $recordId);
            $result = $stmt->execute();
            $stmt->close();
            
            if ($result && $activityLog) {
                $activityLog->log(
                    'SOFT_DELETE',
                    'RECORD_RESTORED',
                    "Soft deleted record restored from {$tableName}#{$recordId}",
                    $tableName,
                    $recordId,
                    'SUCCESS',
                    ['restored_by' => $userId]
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
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param int $recordId Record ID to permanently delete
     * @param int|null $userId User ID performing deletion
     * @param ActivityLog|null $activityLog Activity logger instance
     * @return bool Success status
     */
    public static function permanentlyDelete($conn, $tableName, $recordId, $userId = null, $activityLog = null) {
        $userId = $userId ?? ($_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? null);
        
        try {
            // Verify it's soft deleted before permanent deletion
            $checkStmt = $conn->prepare("SELECT id FROM `$tableName` WHERE `id` = ? AND `deleted_at` IS NOT NULL");
            $checkStmt->bind_param("i", $recordId);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $checkStmt->close();
            
            if ($result->num_rows === 0) {
                return false;
            }
            
            // Perform permanent deletion
            $deleteStmt = $conn->prepare("DELETE FROM `$tableName` WHERE `id` = ?");
            $deleteStmt->bind_param("i", $recordId);
            $deleteResult = $deleteStmt->execute();
            $deleteStmt->close();
            
            if ($deleteResult && $activityLog) {
                $activityLog->log(
                    'SOFT_DELETE',
                    'RECORD_PERMANENTLY_DELETED',
                    "Record permanently deleted from {$tableName}#{$recordId}",
                    $tableName,
                    $recordId,
                    'SUCCESS',
                    ['permanently_deleted_by' => $userId]
                );
            }
            
            return $deleteResult;
        } catch (Exception $e) {
            error_log("PermanentDelete Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get soft deleted records from a table
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param int $limit Records to retrieve
     * @param int $offset Starting position
     * @return array Array of soft deleted records
     */
    public static function getDeleted($conn, $tableName, $limit = 50, $offset = 0) {
        try {
            $query = "SELECT r.*, u.full_name as deleted_by_name 
                     FROM `$tableName` r
                     LEFT JOIN users u ON r.deleted_by = u.id
                     WHERE r.deleted_at IS NOT NULL
                     ORDER BY r.deleted_at DESC
                     LIMIT ? OFFSET ?";
            
            $stmt = $conn->prepare($query);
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
            error_log("GetDeleted Exception: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Count soft deleted records
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @return int Count of deleted records
     */
    public static function getDeletedCount($conn, $tableName) {
        try {
            $query = "SELECT COUNT(*) as total FROM `$tableName` WHERE `deleted_at` IS NOT NULL";
            
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                return 0;
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            
            return $row['total'] ?? 0;
        } catch (Exception $e) {
            error_log("GetDeletedCount Exception: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get active (non-deleted) records
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param int $limit Records to retrieve
     * @param int $offset Starting position
     * @return array Array of active records
     */
    public static function getActive($conn, $tableName, $limit = 50, $offset = 0) {
        try {
            $query = "SELECT * FROM `$tableName` 
                     WHERE `deleted_at` IS NULL
                     ORDER BY created_at DESC
                     LIMIT ? OFFSET ?";
            
            $stmt = $conn->prepare($query);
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
            error_log("GetActive Exception: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Bulk soft delete multiple records
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param array $recordIds Array of record IDs to delete
     * @param int|null $userId User ID performing deletion
     * @param string|null $reason Reason for deletion
     * @return int Number of records deleted
     */
    public static function bulkDelete($conn, $tableName, $recordIds, $userId = null, $reason = null) {
        if (empty($recordIds)) {
            return 0;
        }
        
        $userId = $userId ?? ($_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? null);
        
        try {
            $placeholders = implode(',', array_fill(0, count($recordIds), '?'));
            $query = "UPDATE `$tableName` 
                     SET `deleted_at` = NOW(), `deleted_by` = ?
                     WHERE `id` IN ($placeholders) AND `deleted_at` IS NULL";
            
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                return 0;
            }
            
            // Build type string and parameters
            $types = 'i' . str_repeat('i', count($recordIds));
            $params = array_merge([$userId], $recordIds);
            
            $stmt->bind_param($types, ...$params);
            $result = $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            return $affectedRows;
        } catch (Exception $e) {
            error_log("BulkDelete Exception: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Check if table has soft delete columns
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @return bool True if table has soft delete columns
     */
    public static function hasSoftDeleteColumns($conn, $tableName) {
        try {
            $result = $conn->query("DESCRIBE `$tableName` `deleted_at`");
            return $result && $result->num_rows > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Restore multiple records
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @param array $recordIds Array of record IDs to restore
     * @return int Number of records restored
     */
    public static function bulkRestore($conn, $tableName, $recordIds) {
        if (empty($recordIds)) {
            return 0;
        }
        
        try {
            $placeholders = implode(',', array_fill(0, count($recordIds), '?'));
            $query = "UPDATE `$tableName` 
                     SET `deleted_at` = NULL, `deleted_by` = NULL
                     WHERE `id` IN ($placeholders) AND `deleted_at` IS NOT NULL";
            
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                return 0;
            }
            
            $types = str_repeat('i', count($recordIds));
            $stmt->bind_param($types, ...$recordIds);
            $result = $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            return $affectedRows;
        } catch (Exception $e) {
            error_log("BulkRestore Exception: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get soft delete statistics for a table
     * 
     * @param mysqli $conn Database connection
     * @param string $tableName Table name
     * @return array Statistics array
     */
    public static function getStats($conn, $tableName) {
        try {
            $totalStmt = $conn->prepare("SELECT COUNT(*) as total FROM `$tableName`");
            $totalStmt->execute();
            $totalResult = $totalStmt->get_result();
            $total = $totalResult->fetch_assoc()['total'];
            $totalStmt->close();
            
            $deletedStmt = $conn->prepare("SELECT COUNT(*) as deleted FROM `$tableName` WHERE `deleted_at` IS NOT NULL");
            $deletedStmt->execute();
            $deletedResult = $deletedStmt->get_result();
            $deleted = $deletedResult->fetch_assoc()['deleted'];
            $deletedStmt->close();
            
            $activeStmt = $conn->prepare("SELECT COUNT(*) as active FROM `$tableName` WHERE `deleted_at` IS NULL");
            $activeStmt->execute();
            $activeResult = $activeStmt->get_result();
            $active = $activeResult->fetch_assoc()['active'];
            $activeStmt->close();
            
            return [
                'total' => $total,
                'active' => $active,
                'deleted' => $deleted,
                'delete_percentage' => $total > 0 ? round(($deleted / $total) * 100, 2) : 0
            ];
        } catch (Exception $e) {
            error_log("GetStats Exception: " . $e->getMessage());
            return ['total' => 0, 'active' => 0, 'deleted' => 0, 'delete_percentage' => 0];
        }
    }
}

?>
