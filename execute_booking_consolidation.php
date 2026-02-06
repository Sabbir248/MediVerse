<?php
/**
 * Booking Consolidation Migration Script
 * Consolidates ambulance_bookings, bed_bookings, and appointments into unified bookings table
 * 
 * Run from command line: php execute_booking_consolidation.php
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "BOOKING CONSOLIDATION MIGRATION WITH DEDUPLICATION\n";
echo str_repeat("=", 80) . "\n\n";

$success_count = 0;
$error_count = 0;
$duplicates_removed = 0;

// Step 0: Remove duplicates and soft-deleted records
echo "[0/6] Cleaning up duplicates and soft-deleted records...\n";

// Remove soft-deleted records
$tables_to_clean = [
    'ambulance_bookings' => "DELETE FROM ambulance_bookings WHERE deleted_at IS NOT NULL",
    'bed_bookings' => "DELETE FROM bed_bookings WHERE deleted_at IS NOT NULL",
    'appointments' => "DELETE FROM appointments WHERE deleted_at IS NOT NULL"
];

foreach ($tables_to_clean as $table => $sql) {
    if ($conn->query($sql)) {
        $rows = $conn->affected_rows;
        if ($rows > 0) {
            echo "  ✓ Removed $rows soft-deleted records from $table\n";
            $duplicates_removed += $rows;
        }
    }
}

// Remove duplicate ambulance_bookings
$dup_sql = "
    DELETE FROM ambulance_bookings 
    WHERE id NOT IN (
        SELECT MAX(id) 
        FROM (
            SELECT MAX(id) as id
            FROM ambulance_bookings
            WHERE deleted_at IS NULL
            GROUP BY patient_id, ambulance_id, branch_id
        ) as temp
    )
    AND deleted_at IS NULL
";
if ($conn->query($dup_sql)) {
    $rows = $conn->affected_rows;
    if ($rows > 0) {
        echo "  ✓ Removed $rows duplicate ambulance bookings\n";
        $duplicates_removed += $rows;
    }
}

// Remove duplicate bed_bookings
$dup_sql = "
    DELETE FROM bed_bookings 
    WHERE id NOT IN (
        SELECT MAX(id) 
        FROM (
            SELECT MAX(id) as id
            FROM bed_bookings
            WHERE deleted_at IS NULL
            GROUP BY patient_id, bed_id, branch_id
        ) as temp
    )
    AND deleted_at IS NULL
";
if ($conn->query($dup_sql)) {
    $rows = $conn->affected_rows;
    if ($rows > 0) {
        echo "  ✓ Removed $rows duplicate bed bookings\n";
        $duplicates_removed += $rows;
    }
}

// Remove duplicate appointments
$dup_sql = "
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
";
if ($conn->query($dup_sql)) {
    $rows = $conn->affected_rows;
    if ($rows > 0) {
        echo "  ✓ Removed $rows duplicate appointments\n";
        $duplicates_removed += $rows;
    }
}

echo "  Total duplicates/soft-deleted records removed: $duplicates_removed\n\n";

// Step 1: Create unified bookings table
echo "[1/5] Creating unified bookings table...\n";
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
    echo "✓ Unified bookings table created\n";
    $success_count++;
} else {
    echo "✗ Error creating bookings table: " . $conn->error . "\n";
    $error_count++;
}

// Step 2: Migrate ambulance_bookings
echo "\n[2/5] Migrating ambulance_bookings...\n";
$sql_ambulance = "
INSERT INTO bookings (
  id, user_id, branch_id, booking_type, reference_id, status,
  ambulance_id, pickup_location, destination,
  patient_name, patient_phone, 
  created_at, updated_at, deleted_at, deleted_by
)
SELECT 
  ab.id, ab.patient_id, ab.branch_id, 'ambulance', ab.id, ab.status,
  ab.ambulance_id, ab.pickup_location, ab.destination,
  ab.patient_name, ab.patient_phone,
  ab.created_at, ab.updated_at, ab.deleted_at, ab.deleted_by
FROM ambulance_bookings ab
WHERE ab.id NOT IN (SELECT id FROM bookings WHERE booking_type = 'ambulance')
";

if ($conn->query($sql_ambulance)) {
    $affected = $conn->affected_rows;
    echo "✓ Migrated $affected ambulance bookings\n";
    $success_count++;
} else {
    echo "✗ Error migrating ambulance_bookings: " . $conn->error . "\n";
    $error_count++;
}

// Step 3: Migrate bed_bookings
echo "\n[3/5] Migrating bed_bookings...\n";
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
WHERE bb.id NOT IN (SELECT reference_id FROM bookings WHERE booking_type = 'bed')
";

if ($conn->query($sql_bed)) {
    $affected = $conn->affected_rows;
    echo "✓ Migrated $affected bed bookings\n";
    $success_count++;
} else {
    echo "✗ Error migrating bed_bookings: " . $conn->error . "\n";
    $error_count++;
}

// Step 4: Migrate appointments
echo "\n[4/5] Migrating appointments...\n";
$sql_appointments = "
INSERT INTO bookings (
  user_id, branch_id, booking_type, reference_id, status,
  doctor_schedule_id, appointment_date, serial_number, consultation_type, final_cost, 
  created_at, updated_at, deleted_at, deleted_by
)
SELECT 
  ap.patient_id, 1, 'doctor', ap.id, ap.status,
  ap.doctor_schedule_id, ap.appointment_date, ap.serial_number, ap.consultation_type, ap.final_cost,
  ap.created_at, ap.updated_at, ap.deleted_at, ap.deleted_by
FROM appointments ap
WHERE ap.id NOT IN (SELECT reference_id FROM bookings WHERE booking_type = 'doctor')
";

if ($conn->query($sql_appointments)) {
    $affected = $conn->affected_rows;
    echo "✓ Migrated $affected appointments\n";
    $success_count++;
} else {
    echo "✗ Error migrating appointments: " . $conn->error . "\n";
    $error_count++;
}

// Step 5: Create views for backward compatibility
echo "\n[5/5] Creating backward compatibility views...\n";

$views = [
    "vw_ambulance_bookings" => "
        SELECT 
          id, user_id as patient_id, branch_id, 
          reference_id as original_id, 
          status, created_at, updated_at, deleted_at, deleted_by,
          ambulance_id, pickup_location, destination,
          patient_name, patient_phone
        FROM bookings
        WHERE booking_type = 'ambulance'
    ",
    "vw_bed_bookings" => "
        SELECT 
          id, user_id as patient_id, branch_id,
          reference_id as original_id,
          status, created_at, updated_at, deleted_at, deleted_by,
          bed_id, bed_type, release_date, notes,
          patient_name, patient_phone
        FROM bookings
        WHERE booking_type = 'bed'
    ",
    "vw_appointments" => "
        SELECT 
          id, user_id as patient_id, 
          doctor_schedule_id, appointment_date, serial_number,
          status, consultation_type, final_cost,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'doctor'
    "
];

foreach ($views as $view_name => $view_query) {
    $sql_view = "CREATE OR REPLACE VIEW $view_name AS $view_query";
    if ($conn->query($sql_view)) {
        echo "✓ Created view: $view_name\n";
        $success_count++;
    } else {
        echo "✗ Error creating view $view_name: " . $conn->error . "\n";
        $error_count++;
    }
}

// Summary
echo "\n" . str_repeat("=", 80) . "\n";
echo "MIGRATION SUMMARY\n";
echo str_repeat("=", 80) . "\n";
echo "Successful operations: $success_count\n";
echo "Failed operations: $error_count\n";

if ($error_count == 0) {
    echo "\n✓ BOOKING CONSOLIDATION COMPLETED SUCCESSFULLY!\n";
    echo "\nNext steps:\n";
    echo "1. Verify bookings table has all data\n";
    echo "2. Update PHP files to use 'bookings' table\n";
    echo "3. Update dashboard queries\n";
    echo "4. Update admin pages\n";
    exit(0);
} else {
    echo "\n✗ MIGRATION COMPLETED WITH ERRORS!\n";
    exit(1);
}

?>
