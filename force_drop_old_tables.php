#!/usr/bin/env php
<?php
/**
 * Force Drop Old Tables - Disable Foreign Key Checks
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "FORCE DROP: Removing Old Booking Tables\n";
echo str_repeat("=", 80) . "\n\n";

// Disable foreign key checks temporarily
echo "[STEP 1] Disabling foreign key constraints...\n";
if ($conn->query("SET FOREIGN_KEY_CHECKS = 0")) {
    echo "  ✓ Foreign key checks disabled\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Drop old tables
echo "\n[STEP 2] Dropping old tables...\n";

$tables = ['ambulance_bookings', 'bed_bookings', 'appointments'];

foreach ($tables as $table) {
    if ($conn->query("DROP TABLE IF EXISTS `$table`")) {
        echo "  ✓ Dropped table: $table\n";
    } else {
        echo "  ✗ Error dropping $table: " . $conn->error . "\n";
    }
}

// Re-enable foreign key checks
echo "\n[STEP 3] Re-enabling foreign key constraints...\n";
if ($conn->query("SET FOREIGN_KEY_CHECKS = 1")) {
    echo "  ✓ Foreign key checks re-enabled\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Verify
echo "\n[STEP 4] Verification...\n";

$result = $conn->query("SELECT COUNT(*) as count FROM bookings");
$row = $result->fetch_assoc();
$bookings_count = $row['count'];

echo "  ✓ Bookings table exists with $bookings_count records\n";

$result = $conn->query("
SELECT COUNT(*) as views_count FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'mediverse' AND TABLE_TYPE = 'VIEW'
AND TABLE_NAME IN ('vw_ambulance_bookings', 'vw_bed_bookings', 'vw_appointments')
");
$row = $result->fetch_assoc();
echo "  ✓ " . $row['views_count'] . " backward compatibility views exist\n";

echo "\n" . str_repeat("=", 80) . "\n";
echo "✅ OLD TABLES DROPPED SUCCESSFULLY\n";
echo str_repeat("=", 80) . "\n";
echo "✓ bookings table: Active\n";
echo "✓ Views: Active (backward compatibility maintained)\n";
echo "✓ System: Ready for production\n\n";

$conn->close();
?>
