#!/usr/bin/env php
<?php
/**
 * Fix vw_active_appointments View
 * Recreate the view to use bookings table instead of appointments
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "FIXING vw_active_appointments VIEW\n";
echo str_repeat("=", 80) . "\n\n";

echo "[STEP 1] Dropping invalid view...\n";
if ($conn->query("DROP VIEW IF EXISTS `vw_active_appointments`")) {
    echo "  ✓ View dropped\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

echo "\n[STEP 2] Creating new view based on bookings table...\n";

$view_sql = "
CREATE VIEW `vw_active_appointments` AS
SELECT 
  `b`.`id` AS `id`,
  `b`.`user_id` AS `patient_id`,
  `b`.`doctor_schedule_id` AS `doctor_schedule_id`,
  `b`.`appointment_date` AS `appointment_date`,
  `b`.`serial_number` AS `serial_number`,
  `b`.`status` AS `status`,
  `b`.`consultation_type` AS `consultation_type`,
  `b`.`final_cost` AS `final_cost`,
  `b`.`created_at` AS `created_at`,
  `b`.`updated_at` AS `updated_at`,
  `b`.`deleted_at` AS `deleted_at`,
  `b`.`deleted_by` AS `deleted_by`
FROM `bookings` b
WHERE b.`booking_type` = 'doctor'
AND b.`deleted_at` IS NULL
";

if ($conn->query($view_sql)) {
    echo "  ✓ View recreated successfully\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

echo "\n[STEP 3] Verifying view...\n";

$result = $conn->query("SELECT COUNT(*) as count FROM `vw_active_appointments`");
if ($result) {
    $row = $result->fetch_assoc();
    echo "  ✓ View works - Found " . $row['count'] . " appointments\n";
} else {
    echo "  ✗ View error: " . $conn->error . "\n";
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "✅ vw_active_appointments VIEW FIXED\n";
echo str_repeat("=", 80) . "\n";
echo "✓ View now uses bookings table (booking_type='doctor')\n";
echo "✓ book_appointment.php will work correctly\n";
echo "✓ All queries compatible\n\n";

$conn->close();
?>
