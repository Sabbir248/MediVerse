<?php
/**
 * Activity Log System
 * MediVerse Project
 * 
 * Provides centralized logging for all user and system activities
 * Follows 3NF database normalization
 */

class ActivityLog {
    private $conn;
    private $userId;
    private $ipAddress;
    private $userAgent;
    
    const CATEGORY_AUTH = 'AUTH';
    const CATEGORY_APPOINTMENT = 'APPOINTMENT';
    const CATEGORY_AMBULANCE = 'AMBULANCE';
    const CATEGORY_BED = 'BED';
    const CATEGORY_LAB_TEST = 'LAB_TEST';
    const CATEGORY_PRESCRIPTION = 'PRESCRIPTION';
    const CATEGORY_PROFILE = 'PROFILE';
    const CATEGORY_ADMIN = 'ADMIN';
    const CATEGORY_PAYMENT = 'PAYMENT';
    const CATEGORY_RATING = 'RATING';
    const CATEGORY_SYSTEM = 'SYSTEM';
    
    const STATUS_SUCCESS = 'SUCCESS';
    const STATUS_FAILED = 'FAILED';
    const STATUS_PENDING = 'PENDING';
    
    /**
     * Constructor
     * @param mysqli $conn Database connection
     * @param int|null $userId Current logged-in user ID
     */
    public function __construct($conn, $userId = null) {
        $this->conn = $conn;
        $this->userId = $userId ?? ($_SESSION['admin_user_id'] ?? null);
        $this->ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $this->userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    }
    
    /**
     * Log an activity
     * @param string $categoryName Category name (e.g., 'AUTH', 'APPOINTMENT')
     * @param string $actionName Action name (e.g., 'LOGIN_SUCCESS', 'APPOINTMENT_BOOKED')
     * @param string|null $description Custom description
     * @param string|null $entityType Type of entity affected (e.g., 'appointment', 'user')
     * @param int|null $entityId ID of the entity
     * @param string $status Success/Failed/Pending
     * @param array|null $additionalData JSON data for extra information
     * @return bool Success status
     */
    public function log($categoryName, $actionName, $description = null, $entityType = null, $entityId = null, $status = self::STATUS_SUCCESS, $additionalData = null) {
        try {
            // Get action ID from category and action names
            $actionId = $this->getActionId($categoryName, $actionName);
            
            if (!$actionId) {
                return false;
            }
            
            $currentDate = date('Y-m-d');
            $currentHour = date('H');
            $additionalDataJson = $additionalData ? json_encode($additionalData, JSON_UNESCAPED_UNICODE) : null;
            
            // Get action details from lookup
            $actionDetails = $this->getActionDetails($categoryName, $actionName);
            
            $stmt = $this->conn->prepare("
                INSERT INTO activity_logs 
                (user_id, action_id, action_name, action_description, action_severity_level, category_name, category_description, entity_type, entity_id, description, ip_address, user_agent, status, additional_data, created_at_date, created_at_hour) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if (!$stmt) {
                error_log("ActivityLog Prepare Error: " . $this->conn->error);
                return false;
            }
            
            $stmt->bind_param(
                "iissssssissssssi",
                $this->userId,
                $actionId,
                $actionName,
                $actionDetails['action_description'],
                $actionDetails['severity_level'],
                $categoryName,
                $actionDetails['category_description'],
                $entityType,
                $entityId,
                $description,
                $this->ipAddress,
                $this->userAgent,
                $status,
                $additionalDataJson,
                $currentDate,
                $currentHour
            );
            
            $result = $stmt->execute();
            $stmt->close();
            
            return $result;
        } catch (Exception $e) {
            error_log("ActivityLog Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get action ID from category and action names
     * @param string $categoryName
     * @param string $actionName
     * @return int|null Action ID or null if not found
     */
    private function getActionId($categoryName, $actionName) {
        // Try to get from consolidated activity_logs first (for recently logged actions)
        $stmt = $this->conn->prepare("
            SELECT id FROM activity_logs
            WHERE category_name = ? AND action_name = ? 
            AND deleted_at IS NULL
            LIMIT 1
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("ss", $categoryName, $actionName);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $actionId = $row['id'];
            $stmt->close();
            return $actionId;
        }
        
        // Fallback to lookup tables for backward compatibility
        $stmt = $this->conn->prepare("
            SELECT ala.id FROM activity_log_actions ala
            INNER JOIN activity_log_categories alc ON ala.category_id = alc.id
            WHERE alc.category_name = ? AND ala.action_name = ? 
            AND ala.deleted_at IS NULL AND alc.deleted_at IS NULL
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("ss", $categoryName, $actionName);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $actionId = $row['id'];
            $stmt->close();
            return $actionId;
        }
        
        $stmt->close();
        return null;
    }
    
    /**
     * Get action and category details
     * @param string $categoryName
     * @param string $actionName
     * @return array Details including description and severity
     */
    private function getActionDetails($categoryName, $actionName) {
        $defaults = [
            'action_description' => null,
            'severity_level' => 'INFO',
            'category_description' => null
        ];
        
        // Try from activity_log_actions first
        $stmt = $this->conn->prepare("
            SELECT ala.action_description, ala.severity_level, alc.category_description
            FROM activity_log_actions ala
            INNER JOIN activity_log_categories alc ON ala.category_id = alc.id
            WHERE alc.category_name = ? AND ala.action_name = ? 
            AND ala.deleted_at IS NULL AND alc.deleted_at IS NULL
        ");
        
        if ($stmt) {
            $stmt->bind_param("ss", $categoryName, $actionName);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $stmt->close();
                return [
                    'action_description' => $row['action_description'],
                    'severity_level' => $row['severity_level'] ?? 'INFO',
                    'category_description' => $row['category_description']
                ];
            }
            $stmt->close();
        }
        
        return $defaults;
    }
    
    /**
     * Convenience methods for common actions
     */
    
    public function loginSuccess($userId = null, $additionalData = null) {
        $this->userId = $userId ?? $this->userId;
        return $this->log(self::CATEGORY_AUTH, 'LOGIN_SUCCESS', 'User logged in successfully', 'user', $this->userId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function loginFailed($email, $additionalData = null) {
        return $this->log(self::CATEGORY_AUTH, 'LOGIN_FAILED', "Failed login attempt for email: $email", 'user', null, self::STATUS_FAILED, $additionalData);
    }
    
    public function logout($additionalData = null) {
        return $this->log(self::CATEGORY_AUTH, 'LOGOUT', 'User logged out', 'user', $this->userId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function appointmentBooked($appointmentId, $patientId, $doctorId, $description = null, $additionalData = null) {
        return $this->log(self::CATEGORY_APPOINTMENT, 'APPOINTMENT_BOOKED', $description ?? "Appointment ID: $appointmentId booked", 'appointment', $appointmentId, self::STATUS_SUCCESS, array_merge($additionalData ?? [], ['patient_id' => $patientId, 'doctor_id' => $doctorId]));
    }
    
    public function appointmentCancelled($appointmentId, $reason = null, $additionalData = null) {
        $description = $reason ? "Appointment cancelled: $reason" : "Appointment cancelled";
        return $this->log(self::CATEGORY_APPOINTMENT, 'APPOINTMENT_CANCELLED', $description, 'appointment', $appointmentId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function ambulanceBooked($bookingId, $patientId, $additionalData = null) {
        return $this->log(self::CATEGORY_AMBULANCE, 'AMBULANCE_BOOKED', "Ambulance booking ID: $bookingId", 'ambulance_booking', $bookingId, self::STATUS_SUCCESS, array_merge($additionalData ?? [], ['patient_id' => $patientId]));
    }
    
    public function bedBooked($bookingId, $patientId, $bedType, $additionalData = null) {
        return $this->log(self::CATEGORY_BED, 'BED_BOOKED', "Bed booking ID: $bookingId for $bedType", 'bed_booking', $bookingId, self::STATUS_SUCCESS, array_merge($additionalData ?? [], ['patient_id' => $patientId, 'bed_type' => $bedType]));
    }
    
    public function labTestBooked($testId, $patientId, $testName, $additionalData = null) {
        return $this->log(self::CATEGORY_LAB_TEST, 'LAB_TEST_BOOKED', "Lab test: $testName booked for patient", 'lab_test', $testId, self::STATUS_SUCCESS, array_merge($additionalData ?? [], ['patient_id' => $patientId]));
    }
    
    public function labReportUploaded($reportId, $testId, $additionalData = null) {
        return $this->log(self::CATEGORY_LAB_TEST, 'LAB_REPORT_UPLOADED', "Lab report uploaded for test ID: $testId", 'lab_report', $reportId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function prescriptionCreated($prescriptionId, $patientId, $doctorId, $additionalData = null) {
        return $this->log(self::CATEGORY_PRESCRIPTION, 'PRESCRIPTION_CREATED', "Prescription created for patient", 'prescription', $prescriptionId, self::STATUS_SUCCESS, array_merge($additionalData ?? [], ['patient_id' => $patientId, 'doctor_id' => $doctorId]));
    }
    
    public function profileUpdated($userId, $fieldName = null, $additionalData = null) {
        $description = $fieldName ? "Profile field updated: $fieldName" : "User profile updated";
        return $this->log(self::CATEGORY_PROFILE, 'PROFILE_UPDATED', $description, 'user', $userId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function userRoleChanged($targetUserId, $oldRole, $newRole) {
        $description = "User role changed from $oldRole to $newRole by admin";
        $additionalData = ['old_role' => $oldRole, 'new_role' => $newRole, 'target_user_id' => $targetUserId];
        return $this->log(self::CATEGORY_ADMIN, 'USER_ROLE_CHANGED', $description, 'user', $targetUserId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function doctorVerified($doctorUserId, $verifiedBy) {
        $description = "Doctor account verified";
        $additionalData = ['verified_by' => $verifiedBy];
        return $this->log(self::CATEGORY_ADMIN, 'DOCTOR_VERIFIED', $description, 'doctor', $doctorUserId, self::STATUS_SUCCESS, $additionalData);
    }
    
    public function ratingSubmitted($ratingId, $ratingValue, $rateableType, $rateableId) {
        $description = "Rating submitted: $ratingValue stars for $rateableType";
        $additionalData = ['rating_value' => $ratingValue, 'rateable_type' => $rateableType, 'rateable_id' => $rateableId];
        return $this->log(self::CATEGORY_RATING, 'RATING_SUBMITTED', $description, 'rating', $ratingId, self::STATUS_SUCCESS, $additionalData);
    }
    
    /**
     * Get activity logs with filtering
     * @param array $filters Filter criteria
     * @param int $limit Number of records to return
     * @param int $offset Starting position
     * @return array Array of activity logs
     */
    public function getActivityLogs($filters = [], $limit = 50, $offset = 0) {
        $query = "
            SELECT 
                al.id,
                al.user_id,
                u.full_name,
                u.role,
                al.category_name,
                al.action_name,
                al.action_severity_level as severity_level,
                al.entity_type,
                al.entity_id,
                al.description,
                al.ip_address,
                al.status,
                al.additional_data,
                al.created_at,
                DATE_FORMAT(al.created_at, '%Y-%m-%d %H:%i:%s') as formatted_time
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE 1=1 AND al.deleted_at IS NULL
        ";
        
        $params = [];
        $types = "";
        
        // Apply filters
        if (!empty($filters['user_id'])) {
            $query .= " AND al.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= "i";
        }
        
        if (!empty($filters['category'])) {
            $query .= " AND al.category_name = ?";
            $params[] = $filters['category'];
            $types .= "s";
        }
        
        if (!empty($filters['action'])) {
            $query .= " AND al.action_name = ?";
            $params[] = $filters['action'];
            $types .= "s";
        }
        
        if (!empty($filters['severity'])) {
            $query .= " AND al.action_severity_level = ?";
            $params[] = $filters['severity'];
            $types .= "s";
        }
        
        if (!empty($filters['entity_type'])) {
            $query .= " AND al.entity_type = ?";
            $params[] = $filters['entity_type'];
            $types .= "s";
        }
        
        if (!empty($filters['start_date'])) {
            $query .= " AND DATE(al.created_at) >= ?";
            $params[] = $filters['start_date'];
            $types .= "s";
        }
        
        if (!empty($filters['end_date'])) {
            $query .= " AND DATE(al.created_at) <= ?";
            $params[] = $filters['end_date'];
            $types .= "s";
        }
        
        if (!empty($filters['status'])) {
            $query .= " AND al.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        $query .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            error_log("ActivityLog Query Error: " . $this->conn->error);
            return [];
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = [];
        
        while ($row = $result->fetch_assoc()) {
            $row['additional_data'] = $row['additional_data'] ? json_decode($row['additional_data'], true) : [];
            $logs[] = $row;
        }
        
        $stmt->close();
        return $logs;
    }
    
    /**
     * Get activity count with filters
     * @param array $filters
     * @return int Total count
     */
    public function getActivityLogsCount($filters = []) {
        $query = "
            SELECT COUNT(*) as total FROM activity_logs al
            WHERE 1=1 AND al.deleted_at IS NULL
        ";
        
        $params = [];
        $types = "";
        
        // Apply same filters as getActivityLogs
        if (!empty($filters['user_id'])) {
            $query .= " AND al.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= "i";
        }
        
        if (!empty($filters['category'])) {
            $query .= " AND al.category_name = ?";
            $params[] = $filters['category'];
            $types .= "s";
        }
        
        if (!empty($filters['start_date'])) {
            $query .= " AND DATE(al.created_at) >= ?";
            $params[] = $filters['start_date'];
            $types .= "s";
        }
        
        if (!empty($filters['end_date'])) {
            $query .= " AND DATE(al.created_at) <= ?";
            $params[] = $filters['end_date'];
            $types .= "s";
        }
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return 0;
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return $row['total'] ?? 0;
    }
    
    /**
     * Get security logs (WARNING and CRITICAL)
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getSecurityLogs($limit = 50, $offset = 0) {
        $filters = [];
        
        $query = "
            SELECT 
                al.id,
                al.user_id,
                u.full_name,
                al.action_name,
                al.action_severity_level,
                al.description,
                al.ip_address,
                al.status,
                al.created_at,
                DATE_FORMAT(al.created_at, '%Y-%m-%d %H:%i:%s') as formatted_time
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE al.deleted_at IS NULL AND al.action_severity_level IN ('WARNING', 'CRITICAL')
            ORDER BY al.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = [];
        
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        
        $stmt->close();
        return $logs;
    }
    
    /**
     * Get user activity summary
     * @param int $userId
     * @return array
     */
    public function getUserActivitySummary($userId) {
        $query = "
            SELECT 
                al.category_name,
                COUNT(*) as activity_count,
                MAX(al.created_at) as last_activity
            FROM activity_logs al
            WHERE al.user_id = ? AND al.deleted_at IS NULL
            GROUP BY al.category_name
            ORDER BY activity_count DESC
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $summary = [];
        
        while ($row = $result->fetch_assoc()) {
            $summary[] = $row;
        }
        
        $stmt->close();
        return $summary;
    }
    
    /**
     * Get activity statistics for dashboard
     * @param string $period 'today', 'week', 'month'
     * @return array
     */
    public function getActivityStats($period = 'today') {
        $dateFilter = "";
        switch ($period) {
            case 'week':
                $dateFilter = "AND DATE(al.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $dateFilter = "AND DATE(al.created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'today':
            default:
                $dateFilter = "AND DATE(al.created_at) = CURDATE()";
        }
        
        $query = "
            SELECT 
                al.category_name,
                COUNT(*) as activity_count,
                SUM(CASE WHEN al.status = 'SUCCESS' THEN 1 ELSE 0 END) as success_count,
                SUM(CASE WHEN al.status = 'FAILED' THEN 1 ELSE 0 END) as failed_count
            FROM activity_logs al
            WHERE 1=1 AND al.deleted_at IS NULL $dateFilter
            GROUP BY al.category_name
            ORDER BY activity_count DESC
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats = [];
        
        while ($row = $result->fetch_assoc()) {
            $stats[] = $row;
        }
        
        $stmt->close();
        return $stats;
    }
}
?>
