<?php
/**
 * Activity Log System Setup Script
 * Run this once to create the required database tables
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

// SQL statements to create tables
$sql_statements = [
    // Table 1: Activity Categories
    "CREATE TABLE IF NOT EXISTS `activity_log_categories` (
        `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `category_name` varchar(50) NOT NULL UNIQUE,
        `category_description` text DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    // Table 2: Activity Log Actions
    "CREATE TABLE IF NOT EXISTS `activity_log_actions` (
        `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `category_id` int(10) UNSIGNED NOT NULL,
        `action_name` varchar(100) NOT NULL,
        `action_description` text DEFAULT NULL,
        `severity_level` enum('INFO', 'WARNING', 'CRITICAL') DEFAULT 'INFO',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        FOREIGN KEY (`category_id`) REFERENCES `activity_log_categories` (`id`) ON DELETE CASCADE,
        UNIQUE KEY `unique_action` (`category_id`, `action_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    // Table 3: Main Activity Logs
    "CREATE TABLE IF NOT EXISTS `activity_logs` (
        `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` int(10) UNSIGNED DEFAULT NULL,
        `action_id` int(10) UNSIGNED DEFAULT NULL,
        `action_name` varchar(100) NOT NULL DEFAULT '',
        `action_description` text DEFAULT NULL,
        `action_severity_level` enum('INFO', 'WARNING', 'CRITICAL') NOT NULL DEFAULT 'INFO',
        `category_name` varchar(50) NOT NULL DEFAULT '',
        `category_description` text DEFAULT NULL,
        `entity_type` varchar(50) DEFAULT NULL,
        `entity_id` int(10) UNSIGNED DEFAULT NULL,
        `description` text DEFAULT NULL,
        `ip_address` varchar(45) DEFAULT NULL,
        `user_agent` text DEFAULT NULL,
        `status` enum('SUCCESS', 'FAILED', 'PENDING') DEFAULT 'SUCCESS',
        `additional_data` json DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `created_at_date` date NOT NULL,
        `created_at_hour` int(2) NOT NULL,
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
        FOREIGN KEY (`action_id`) REFERENCES `activity_log_actions` (`id`) ON DELETE RESTRICT,
        KEY `idx_user_id` (`user_id`),
        KEY `idx_action_id` (`action_id`),
        KEY `idx_action_name` (`action_name`),
        KEY `idx_category_name` (`category_name`),
        KEY `idx_severity_level` (`action_severity_level`),
        KEY `idx_created_at` (`created_at`),
        KEY `idx_created_at_date` (`created_at_date`),
        KEY `idx_entity` (`entity_type`, `entity_id`),
        KEY `idx_status` (`status`),
        KEY `idx_user_date` (`user_id`, `created_at_date`),
        KEY `idx_action_date` (`action_id`, `created_at_date`),
        KEY `idx_user_action_date` (`user_id`, `action_id`, `created_at`),
        KEY `idx_entity_date` (`entity_type`, `created_at_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
];

// Insert categories
$insert_categories = [
    "INSERT IGNORE INTO `activity_log_categories` (`category_name`, `category_description`) VALUES
    ('AUTH', 'User authentication activities (login, logout, register)'),
    ('APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
    ('AMBULANCE', 'Ambulance booking and status changes'),
    ('BED', 'Bed booking and management activities'),
    ('LAB_TEST', 'Lab test booking and report upload'),
    ('PRESCRIPTION', 'Prescription creation and modification'),
    ('PROFILE', 'User profile updates'),
    ('ADMIN', 'Admin panel activities (user management, verification)'),
    ('PAYMENT', 'Payment transactions'),
    ('RATING', 'User ratings and reviews'),
    ('SYSTEM', 'System-level activities');"
];

// Insert actions
$insert_actions = "INSERT IGNORE INTO `activity_log_actions` (`category_id`, `action_name`, `action_description`, `severity_level`) 
SELECT c.id, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AUTH'
UNION ALL
SELECT c.id, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING' FROM activity_log_categories c WHERE c.category_name = 'AUTH'
UNION ALL
SELECT c.id, 'LOGOUT', 'User logged out', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AUTH'
UNION ALL
SELECT c.id, 'REGISTER_SUCCESS', 'New user registered', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AUTH'
UNION ALL
SELECT c.id, 'PASSWORD_CHANGE', 'User changed password', 'WARNING' FROM activity_log_categories c WHERE c.category_name = 'AUTH'
UNION ALL
SELECT c.id, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'APPOINTMENT'
UNION ALL
SELECT c.id, 'APPOINTMENT_CANCELLED', 'Appointment cancelled', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'APPOINTMENT'
UNION ALL
SELECT c.id, 'APPOINTMENT_COMPLETED', 'Appointment marked as completed', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'APPOINTMENT'
UNION ALL
SELECT c.id, 'APPOINTMENT_STATUS_CHANGED', 'Appointment status changed', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'APPOINTMENT'
UNION ALL
SELECT c.id, 'AMBULANCE_BOOKED', 'Ambulance booking request created', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AMBULANCE'
UNION ALL
SELECT c.id, 'AMBULANCE_ASSIGNED', 'Ambulance assigned to booking', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AMBULANCE'
UNION ALL
SELECT c.id, 'AMBULANCE_CANCELLED', 'Ambulance booking cancelled', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AMBULANCE'
UNION ALL
SELECT c.id, 'AMBULANCE_COMPLETED', 'Ambulance service completed', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'AMBULANCE'
UNION ALL
SELECT c.id, 'BED_BOOKED', 'Bed booking request created', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'BED'
UNION ALL
SELECT c.id, 'BED_ALLOCATED', 'Bed allocated to patient', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'BED'
UNION ALL
SELECT c.id, 'BED_RELEASED', 'Bed released by patient', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'BED'
UNION ALL
SELECT c.id, 'LAB_TEST_BOOKED', 'Lab test booking created', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'LAB_TEST'
UNION ALL
SELECT c.id, 'LAB_REPORT_UPLOADED', 'Lab report uploaded', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'LAB_TEST'
UNION ALL
SELECT c.id, 'LAB_REPORT_VIEWED', 'Lab report viewed by user', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'LAB_TEST'
UNION ALL
SELECT c.id, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'PRESCRIPTION'
UNION ALL
SELECT c.id, 'PRESCRIPTION_VIEWED', 'Prescription viewed by patient', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'PRESCRIPTION'
UNION ALL
SELECT c.id, 'PROFILE_UPDATED', 'User profile information updated', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'PROFILE'
UNION ALL
SELECT c.id, 'PROFILE_IMAGE_CHANGED', 'Profile picture changed', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'PROFILE'
UNION ALL
SELECT c.id, 'DOCTOR_VERIFIED', 'Doctor account verified by admin', 'WARNING' FROM activity_log_categories c WHERE c.category_name = 'ADMIN'
UNION ALL
SELECT c.id, 'TECHNICIAN_VERIFIED', 'Lab technician verified by admin', 'WARNING' FROM activity_log_categories c WHERE c.category_name = 'ADMIN'
UNION ALL
SELECT c.id, 'USER_ROLE_CHANGED', 'User role changed by admin', 'CRITICAL' FROM activity_log_categories c WHERE c.category_name = 'ADMIN'
UNION ALL
SELECT c.id, 'USER_DEACTIVATED', 'User account deactivated', 'CRITICAL' FROM activity_log_categories c WHERE c.category_name = 'ADMIN'
UNION ALL
SELECT c.id, 'PAYMENT_RECEIVED', 'Payment received', 'CRITICAL' FROM activity_log_categories c WHERE c.category_name = 'PAYMENT'
UNION ALL
SELECT c.id, 'PAYMENT_FAILED', 'Payment failed', 'WARNING' FROM activity_log_categories c WHERE c.category_name = 'PAYMENT'
UNION ALL
SELECT c.id, 'RATING_SUBMITTED', 'User submitted rating/review', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'RATING'
UNION ALL
SELECT c.id, 'DATABASE_BACKUP', 'Database backup created', 'INFO' FROM activity_log_categories c WHERE c.category_name = 'SYSTEM'
UNION ALL
SELECT c.id, 'SECURITY_ALERT', 'Security alert triggered', 'CRITICAL' FROM activity_log_categories c WHERE c.category_name = 'SYSTEM';";

// Execute table creation
echo "Creating database tables...\n";
foreach ($sql_statements as $sql) {
    if ($conn->query($sql)) {
        echo "✓ Table created successfully.\n";
    } else {
        echo "✗ Error: " . $conn->error . "\n";
        exit(1);
    }
}

// Insert categories
echo "Inserting categories...\n";
foreach ($insert_categories as $sql) {
    if ($conn->query($sql)) {
        echo "✓ Categories inserted.\n";
    } else {
        echo "✗ Error: " . $conn->error . "\n";
    }
}

// Insert actions
echo "Inserting actions...\n";
if ($conn->query($insert_actions)) {
    echo "✓ Actions inserted.\n";
} else {
    echo "✗ Error: " . $conn->error . "\n";
}

echo "\n✓ Activity Log system setup completed successfully!\n";
echo "You can now access activity logs in admin panel.\n";
?>
