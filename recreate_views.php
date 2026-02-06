#!/usr/bin/env php
<?php
/**
 * Recreate Backward Compatibility Views
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "RECREATING BACKWARD COMPATIBILITY VIEWS\n";
echo str_repeat("=", 80) . "\n\n";

$views = [
    'vw_ambulance_bookings' => "
        SELECT 
          id, user_id as patient_id, branch_id, booking_type, reference_id,
          status, ambulance_id, pickup_location, destination,
          patient_name, patient_phone,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'ambulance'
        AND deleted_at IS NULL
    ",
    'vw_bed_bookings' => "
        SELECT 
          id, user_id as patient_id, branch_id, booking_type, reference_id,
          status, bed_id, bed_type, notes, release_date,
          patient_name, patient_phone,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'bed'
        AND deleted_at IS NULL
    ",
    'vw_appointments' => "
        SELECT 
          id, user_id as patient_id, branch_id, booking_type, reference_id,
          status, doctor_schedule_id, appointment_date, serial_number,
          consultation_type, final_cost,
          created_at, updated_at, deleted_at, deleted_by
        FROM bookings
        WHERE booking_type = 'doctor'
        AND deleted_at IS NULL
    "
];

foreach ($views as $view_name => $view_sql) {
    // Drop existing view if it exists
    $conn->query("DROP VIEW IF EXISTS `$view_name`");
    
    // Create new view
    $sql = "CREATE VIEW `$view_name` AS " . $view_sql;
    if ($conn->query($sql)) {
        echo "  ✓ Created view: $view_name\n";
    } else {
        echo "  ✗ Error creating view $view_name: " . $conn->error . "\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "✅ ALL VIEWS RECREATED\n";
echo str_repeat("=", 80) . "\n";
echo "✓ vw_ambulance_bookings - ambulance bookings view\n";
echo "✓ vw_bed_bookings - bed bookings view\n";
echo "✓ vw_appointments - appointments view\n";
echo "✓ Old code can still use these views\n\n";

$conn->close();
?>
