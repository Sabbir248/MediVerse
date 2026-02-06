#!/usr/bin/env php
<?php
/**
 * Final Cleanup Script - Drop Old Booking Tables
 * Run this AFTER confirming bookings table is working properly
 * 
 * WARNING: This will permanently drop the old tables
 * Make sure you have a backup before running this!
 * 
 * Run from command line: php cleanup_old_tables.php
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "CLEANUP: REMOVING OLD BOOKING TABLES\n";
echo str_repeat("=", 80) . "\n\n";

echo "⚠️  WARNING: This will permanently delete the following tables:\n";
echo "   • ambulance_bookings\n";
echo "   • bed_bookings\n";
echo "   • appointments\n\n";

echo "Ensure you have:\n";
echo "   ✓ Created and tested the new 'bookings' table\n";
echo "   ✓ Migrated all data successfully\n";
echo "   ✓ Updated all PHP files to use the new bookings table\n";
echo "   ✓ Created a database backup\n\n";

// Verify new bookings table exists and has data
echo "[1/4] Verifying new bookings table...\n";

$result = $conn->query("SELECT COUNT(*) as count FROM bookings");
if (!$result) {
    echo "✗ Error: bookings table not found!\n";
    echo "  Please run execute_deduplication.php first\n";
    $conn->close();
    exit(1);
}

$row = $result->fetch_assoc();
$bookings_count = $row['count'];
echo "  ✓ bookings table found with $bookings_count records\n\n";

// Verify views exist
echo "[2/4] Verifying backward compatibility views...\n";

$views = ['vw_ambulance_bookings', 'vw_bed_bookings', 'vw_appointments'];
$views_ok = true;

foreach ($views as $view) {
    $result = $conn->query("SELECT COUNT(*) as count FROM $view");
    if (!$result) {
        echo "  ✗ View $view not found!\n";
        $views_ok = false;
    } else {
        $row = $result->fetch_assoc();
        echo "  ✓ View $view exists with " . $row['count'] . " records\n";
    }
}

if (!$views_ok) {
    echo "\n✗ Not all views exist. Please verify setup.\n";
    $conn->close();
    exit(1);
}

echo "\n";

// Ask for confirmation
echo "[3/4] Confirmation required\n";
echo "Type 'YES' to proceed with cleanup: ";
$confirmation = trim(fgets(STDIN));

if ($confirmation !== 'YES') {
    echo "\n✓ Cleanup cancelled\n";
    $conn->close();
    exit(0);
}

// Drop old tables
echo "\n[4/4] Dropping old tables...\n";

$tables_to_drop = ['ambulance_bookings', 'bed_bookings', 'appointments'];
$success_count = 0;

foreach ($tables_to_drop as $table) {
    if ($conn->query("DROP TABLE IF EXISTS `$table`")) {
        echo "  ✓ Dropped table: $table\n";
        $success_count++;
    } else {
        echo "  ✗ Error dropping $table: " . $conn->error . "\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "CLEANUP COMPLETE\n";
echo str_repeat("=", 80) . "\n";
echo "✓ Successfully dropped $success_count old tables\n";
echo "✓ Database is now using the unified bookings table\n";
echo "✓ Views are available for backward compatibility\n";
echo "✓ All new code uses the bookings table directly\n\n";

$conn->close();
?>
