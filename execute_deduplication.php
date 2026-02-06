#!/usr/bin/env php
<?php
/**
 * Database Deduplication and Cleanup Script
 * Removes all duplicate records and consolidates data into unified bookings table
 * 
 * Run from command line: php execute_deduplication.php
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "DATABASE DEDUPLICATION AND CLEANUP\n";
echo "Consolidating: ambulance_bookings + bed_bookings + appointments\n";
echo str_repeat("=", 80) . "\n\n";

$success_count = 0;
$error_count = 0;
$data_stats = [];

// Step 1: Get baseline statistics
echo "[STEP 1] Collecting baseline statistics...\n";
$stats = [
    'ambulance_bookings_before' => 0,
    'bed_bookings_before' => 0,
    'appointments_before' => 0,
    'total_duplicates_removed' => 0
];

$result = $conn->query("SELECT COUNT(*) as count FROM ambulance_bookings WHERE deleted_at IS NULL");
$stats['ambulance_bookings_before'] = $result->fetch_assoc()['count'];
echo "  • Ambulance bookings (active): " . $stats['ambulance_bookings_before'] . "\n";

$result = $conn->query("SELECT COUNT(*) as count FROM bed_bookings WHERE deleted_at IS NULL");
$stats['bed_bookings_before'] = $result->fetch_assoc()['count'];
echo "  • Bed bookings (active): " . $stats['bed_bookings_before'] . "\n";

$result = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE deleted_at IS NULL");
$stats['appointments_before'] = $result->fetch_assoc()['count'];
echo "  • Appointments (active): " . $stats['appointments_before'] . "\n";

echo "  Total records before cleanup: " . ($stats['ambulance_bookings_before'] + $stats['bed_bookings_before'] + $stats['appointments_before']) . "\n\n";

// Step 2: Remove soft-deleted records
echo "[STEP 2] Removing soft-deleted records...\n";

$queries = [
    "DELETE FROM ambulance_bookings WHERE deleted_at IS NOT NULL" => "ambulance_bookings",
    "DELETE FROM bed_bookings WHERE deleted_at IS NOT NULL" => "bed_bookings",
    "DELETE FROM appointments WHERE deleted_at IS NOT NULL" => "appointments"
];

foreach ($queries as $sql => $table_name) {
    if ($conn->query($sql)) {
        $rows_affected = $conn->affected_rows;
        echo "  ✓ Deleted $rows_affected soft-deleted records from $table_name\n";
        $success_count++;
    } else {
        echo "  ✗ Error deleting from $table_name: " . $conn->error . "\n";
        $error_count++;
    }
}
echo "\n";

// Step 3: Remove duplicates from ambulance_bookings
echo "[STEP 3] Removing duplicate ambulance bookings...\n";

// First, identify duplicates
$result = $conn->query("
    SELECT patient_id, ambulance_id, branch_id, pickup_location, destination, COUNT(*) as dup_count
    FROM ambulance_bookings
    WHERE deleted_at IS NULL
    GROUP BY patient_id, ambulance_id, branch_id, pickup_location, destination
    HAVING COUNT(*) > 1
");

$dup_count = $result->num_rows;
echo "  Found $dup_count duplicate groups\n";

// Remove duplicates (keep only the latest)
if ($conn->query("
    DELETE FROM ambulance_bookings 
    WHERE id NOT IN (
        SELECT MAX(id) 
        FROM (
            SELECT MAX(id) as id
            FROM ambulance_bookings
            WHERE deleted_at IS NULL
            GROUP BY patient_id, ambulance_id, branch_id, pickup_location, destination
        ) as temp
    )
    AND deleted_at IS NULL
")) {
    $rows_deleted = $conn->affected_rows;
    echo "  ✓ Removed $rows_deleted duplicate ambulance bookings\n";
    $stats['total_duplicates_removed'] += $rows_deleted;
    $success_count++;
} else {
    echo "  ✗ Error removing duplicates: " . $conn->error . "\n";
    $error_count++;
}

// Step 4: Remove duplicates from bed_bookings
echo "\n[STEP 4] Removing duplicate bed bookings...\n";

$result = $conn->query("
    SELECT patient_id, bed_id, branch_id, bed_type, COUNT(*) as dup_count
    FROM bed_bookings
    WHERE deleted_at IS NULL
    GROUP BY patient_id, bed_id, branch_id, bed_type
    HAVING COUNT(*) > 1
");

$dup_count = $result->num_rows;
echo "  Found $dup_count duplicate groups\n";

if ($conn->query("
    DELETE FROM bed_bookings 
    WHERE id NOT IN (
        SELECT MAX(id) 
        FROM (
            SELECT MAX(id) as id
            FROM bed_bookings
            WHERE deleted_at IS NULL
            GROUP BY patient_id, bed_id, branch_id, bed_type
        ) as temp
    )
    AND deleted_at IS NULL
")) {
    $rows_deleted = $conn->affected_rows;
    echo "  ✓ Removed $rows_deleted duplicate bed bookings\n";
    $stats['total_duplicates_removed'] += $rows_deleted;
    $success_count++;
} else {
    echo "  ✗ Error removing duplicates: " . $conn->error . "\n";
    $error_count++;
}

// Step 5: Remove duplicates from appointments
echo "\n[STEP 5] Removing duplicate appointments...\n";

$result = $conn->query("
    SELECT patient_id, doctor_schedule_id, appointment_date, COUNT(*) as dup_count
    FROM appointments
    WHERE deleted_at IS NULL
    GROUP BY patient_id, doctor_schedule_id, appointment_date
    HAVING COUNT(*) > 1
");

$dup_count = $result->num_rows;
echo "  Found $dup_count duplicate groups\n";

if ($conn->query("
    DELETE FROM appointments 
    WHERE id NOT IN (
        SELECT MAX(id) 
        FROM (
            SELECT MAX(id) as id
            FROM appointments
            WHERE deleted_at IS NULL
            GROUP BY patient_id, doctor_schedule_id, appointment_date
        ) as temp
    )
    AND deleted_at IS NULL
")) {
    $rows_deleted = $conn->affected_rows;
    echo "  ✓ Removed $rows_deleted duplicate appointments\n";
    $stats['total_duplicates_removed'] += $rows_deleted;
    $success_count++;
} else {
    echo "  ✗ Error removing duplicates: " . $conn->error . "\n";
    $error_count++;
}

// Step 6: Create unified bookings table
echo "\n[STEP 6] Creating unified bookings table...\n";

$sql_create = "
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `booking_type` ENUM('ambulance', 'bed', 'doctor', 'lab_test') NOT NULL,
  `reference_id` int(10) UNSIGNED DEFAULT NULL,
  
  `status` VARCHAR(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  `ambulance_id` int(10) UNSIGNED DEFAULT NULL,
  `pickup_location` TEXT DEFAULT NULL,
  `destination` TEXT DEFAULT NULL,
  
  `bed_id` int(10) UNSIGNED DEFAULT NULL,
  `bed_type` VARCHAR(50) DEFAULT NULL,
  `release_date` datetime DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  
  `doctor_schedule_id` int(10) UNSIGNED DEFAULT NULL,
  `appointment_date` DATE DEFAULT NULL,
  `serial_number` int(11) DEFAULT NULL,
  `consultation_type` VARCHAR(50) DEFAULT NULL,
  `final_cost` DECIMAL(10,2) DEFAULT NULL,
  `report_file_path` VARCHAR(255) DEFAULT NULL,
  
  `patient_name` VARCHAR(255) DEFAULT NULL,
  `patient_phone` VARCHAR(20) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `additional_data` JSON DEFAULT NULL,
  
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL,
  
  KEY `idx_user_id` (`user_id`),
  KEY `idx_branch_id` (`branch_id`),
  KEY `idx_booking_type` (`booking_type`),
  KEY `idx_status` (`status`),
  KEY `idx_reference_id` (`reference_id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_booking_type_user` (`booking_type`, `user_id`),
  KEY `idx_booking_type_status` (`booking_type`, `status`),
  KEY `idx_deleted_at` (`deleted_at`),
  
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`ambulance_id`) REFERENCES `ambulances` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`doctor_schedule_id`) REFERENCES `doctor_schedules` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if ($conn->query($sql_create)) {
    echo "  ✓ Unified bookings table created successfully\n";
    $success_count++;
} else {
    echo "  ✗ Error creating bookings table: " . $conn->error . "\n";
    $error_count++;
}

// Step 7: Migrate ambulance_bookings
echo "\n[STEP 7] Migrating ambulance bookings...\n";

$sql_ambulance = "
INSERT INTO bookings (
  user_id, branch_id, booking_type, reference_id, status,
  ambulance_id, pickup_location, destination,
  patient_name, patient_phone,
  created_at, updated_at, deleted_at, deleted_by
)
SELECT 
  ab.patient_id, ab.branch_id, 'ambulance', ab.id, ab.status,
  ab.ambulance_id, ab.pickup_location, ab.destination,
  ab.patient_name, ab.patient_phone,
  ab.created_at, ab.updated_at, ab.deleted_at, ab.deleted_by
FROM ambulance_bookings ab
WHERE ab.deleted_at IS NULL
ON DUPLICATE KEY UPDATE
  status = VALUES(status),
  updated_at = VALUES(updated_at);
";

if ($conn->query($sql_ambulance)) {
    $rows_migrated = $conn->affected_rows;
    echo "  ✓ Migrated $rows_migrated ambulance bookings (no duplicates)\n";
    $success_count++;
} else {
    echo "  ✗ Error migrating ambulance bookings: " . $conn->error . "\n";
    $error_count++;
}

// Step 8: Migrate bed_bookings
echo "\n[STEP 8] Migrating bed bookings...\n";

$sql_bed = "
INSERT INTO bookings (
  user_id, branch_id, booking_type, reference_id, status,
  bed_id, bed_type, notes, release_date,
  patient_name, patient_phone,
  created_at, updated_at, deleted_at, deleted_by
)
SELECT 
  bb.patient_id, bb.branch_id, 'bed', bb.id, bb.status,
  bb.bed_id, bb.bed_type, bb.notes, bb.release_date,
  bb.patient_name, bb.patient_phone,
  bb.created_at, bb.updated_at, bb.deleted_at, bb.deleted_by
FROM bed_bookings bb
WHERE bb.deleted_at IS NULL
ON DUPLICATE KEY UPDATE
  status = VALUES(status),
  updated_at = VALUES(updated_at);
";

if ($conn->query($sql_bed)) {
    $rows_migrated = $conn->affected_rows;
    echo "  ✓ Migrated $rows_migrated bed bookings (no duplicates)\n";
    $success_count++;
} else {
    echo "  ✗ Error migrating bed bookings: " . $conn->error . "\n";
    $error_count++;
}

// Step 9: Migrate appointments
echo "\n[STEP 9] Migrating appointments...\n";

$sql_appointments = "
INSERT INTO bookings (
  user_id, branch_id, booking_type, reference_id, status,
  doctor_schedule_id, appointment_date, serial_number, consultation_type,
  final_cost,
  created_at, updated_at, deleted_at, deleted_by
)
SELECT 
  a.patient_id, 
  COALESCE((SELECT branch_id FROM doctor_schedules WHERE id = a.doctor_schedule_id), 1) as branch_id,
  'doctor', a.id, a.status,
  a.doctor_schedule_id, a.appointment_date, a.serial_number, a.consultation_type,
  a.final_cost,
  a.created_at, a.updated_at, a.deleted_at, a.deleted_by
FROM appointments a
WHERE a.deleted_at IS NULL
ON DUPLICATE KEY UPDATE
  status = VALUES(status),
  updated_at = VALUES(updated_at);
";

if ($conn->query($sql_appointments)) {
    $rows_migrated = $conn->affected_rows;
    echo "  ✓ Migrated $rows_migrated appointments (no duplicates)\n";
    $success_count++;
} else {
    echo "  ✗ Error migrating appointments: " . $conn->error . "\n";
    $error_count++;
}

// Step 10: Create backward compatibility views
echo "\n[STEP 10] Creating backward compatibility views...\n";

$views = [
    'vw_ambulance_bookings' => "
        SELECT 
          id, user_id as patient_id, branch_id, booking_type, reference_id,
          status, ambulance_id, pickup_location, destination,
          patient_name, patient_phone, description as remarks,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'ambulance'
        AND deleted_at IS NULL
    ",
    'vw_bed_bookings' => "
        SELECT 
          id, user_id as patient_id, branch_id, booking_type, reference_id,
          status, bed_id, bed_type, notes, release_date,
          patient_name, patient_phone, description as remarks,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'bed'
        AND deleted_at IS NULL
    ",
    'vw_appointments' => "
        SELECT 
          id, user_id as patient_id, branch_id, booking_type, reference_id,
          status, doctor_schedule_id, appointment_date, serial_number,
          consultation_type, final_cost, report_file_path,
          patient_name, patient_phone, description as remarks,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'doctor'
        AND deleted_at IS NULL
    "
];

foreach ($views as $view_name => $view_sql) {
    // Drop existing view
    $conn->query("DROP VIEW IF EXISTS `$view_name`");
    
    // Create new view
    $sql = "CREATE VIEW `$view_name` AS " . $view_sql;
    if ($conn->query($sql)) {
        echo "  ✓ Created view: $view_name\n";
        $success_count++;
    } else {
        echo "  ✗ Error creating view $view_name: " . $conn->error . "\n";
        $error_count++;
    }
}

// Step 11: Verify data integrity
echo "\n[STEP 11] Verifying data integrity...\n";

// Check total records
$result = $conn->query("
    SELECT 
        'ambulance' as type, COUNT(*) as count
    FROM bookings WHERE booking_type = 'ambulance'
    UNION ALL
    SELECT 
        'bed' as type, COUNT(*) as count
    FROM bookings WHERE booking_type = 'bed'
    UNION ALL
    SELECT 
        'doctor' as type, COUNT(*) as count
    FROM bookings WHERE booking_type = 'doctor'
");

$total_after = 0;
echo "  Final record counts:\n";
while ($row = $result->fetch_assoc()) {
    echo "    • " . $row['type'] . ": " . $row['count'] . " records\n";
    $total_after += $row['count'];
}

echo "  Total records after cleanup: $total_after\n";

// Check for remaining duplicates
$result = $conn->query("
    SELECT 
        'ambulance' as type,
        COUNT(*) - COUNT(DISTINCT CONCAT(user_id, '-', booking_type, '-', reference_id)) as dup_count
    FROM bookings
    WHERE booking_type = 'ambulance'
    UNION ALL
    SELECT 
        'bed' as type,
        COUNT(*) - COUNT(DISTINCT CONCAT(user_id, '-', booking_type, '-', reference_id)) as dup_count
    FROM bookings
    WHERE booking_type = 'bed'
    UNION ALL
    SELECT 
        'doctor' as type,
        COUNT(*) - COUNT(DISTINCT CONCAT(user_id, '-', booking_type, '-', reference_id)) as dup_count
    FROM bookings
    WHERE booking_type = 'doctor'
");

echo "  Duplicate check:\n";
$has_duplicates = false;
while ($row = $result->fetch_assoc()) {
    if ($row['dup_count'] > 0) {
        echo "    ✗ " . $row['type'] . ": " . $row['dup_count'] . " duplicates found!\n";
        $has_duplicates = true;
    } else {
        echo "    ✓ " . $row['type'] . ": No duplicates\n";
    }
}

// Final summary
echo "\n" . str_repeat("=", 80) . "\n";
echo "SUMMARY\n";
echo str_repeat("=", 80) . "\n";
echo "✓ Successful operations: $success_count\n";
echo "✗ Failed operations: $error_count\n";
echo "• Total duplicates removed: " . $stats['total_duplicates_removed'] . "\n";
echo "• Records migrated: $total_after\n";
echo "• Duplicate data remaining: " . ($has_duplicates ? "YES - NEEDS REVIEW" : "NONE ✓") . "\n\n";

if ($error_count === 0 && !$has_duplicates) {
    echo "✅ DEDUPLICATION COMPLETE - Database is clean!\n\n";
    echo "Optional next step:\n";
    echo "If you're confident with the new bookings table, drop the old tables:\n";
    echo "  DROP TABLE ambulance_bookings;\n";
    echo "  DROP TABLE bed_bookings;\n";
    echo "  DROP TABLE appointments;\n";
} else {
    echo "⚠️  ISSUES FOUND - Please review the output above\n";
}

echo "\n" . str_repeat("=", 80) . "\n";

$conn->close();
?>
