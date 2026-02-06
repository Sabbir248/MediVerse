<?php
// Recreate vw_active_appointments view to use bookings table
include_once('includes/db_config.php');

echo "=== Fixing vw_active_appointments View ===\n\n";

try {
    // Step 1: Drop the old view if it exists
    echo "Step 1: Dropping old vw_active_appointments view...\n";
    $conn->query("DROP VIEW IF EXISTS `vw_active_appointments`");
    echo "✓ View dropped\n\n";
    
    // Step 2: Create new view based on bookings table
    echo "Step 2: Creating new vw_active_appointments view...\n";
    $create_view_sql = "CREATE VIEW `vw_active_appointments` AS
    SELECT 
        b.id,
        b.user_id AS patient_id,
        b.branch_id,
        b.booking_type,
        b.status,
        b.doctor_schedule_id,
        b.appointment_date,
        b.serial_number,
        b.consultation_type,
        b.final_cost,
        b.created_at,
        b.updated_at,
        b.deleted_at
    FROM `bookings` b
    WHERE b.booking_type = 'doctor'
    AND b.deleted_at IS NULL
    AND b.status IN ('Scheduled', 'Confirmed')";
    
    if ($conn->query($create_view_sql)) {
        echo "✓ View created successfully\n\n";
    } else {
        echo "✗ Error creating view: " . $conn->error . "\n";
        exit(1);
    }
    
    // Step 3: Verify the view works
    echo "Step 3: Verifying view...\n";
    $result = $conn->query("SELECT COUNT(*) as total FROM vw_active_appointments");
    $count_row = $result->fetch_assoc();
    $total = $count_row['total'];
    echo "✓ View verified - Found {$total} active appointments\n\n";
    
    // Step 4: Test the exact query from dashboard.php
    echo "Step 4: Testing dashboard query...\n";
    $test_user_id = 1;
    $test_result = $conn->query("SELECT COUNT(id) AS count FROM vw_active_appointments WHERE patient_id = {$test_user_id}");
    if ($test_result) {
        echo "✓ Dashboard query works correctly\n\n";
    } else {
        echo "✗ Error: " . $conn->error . "\n";
    }
    
    echo "=== COMPLETED SUCCESSFULLY ===\n";
    echo "vw_active_appointments view has been recreated and is now using the bookings table.\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

$conn->close();
?>
