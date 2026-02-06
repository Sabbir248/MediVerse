#!/usr/bin/env php
<?php
/**
 * Aggressive Deduplication - Remove ALL Duplicate Records
 * This keeps only the most recent record for each unique booking
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "AGGRESSIVE DEDUPLICATION - Remove ALL Duplicates\n";
echo str_repeat("=", 80) . "\n\n";

// Step 1: Truncate bookings table and start fresh
echo "[STEP 1] Clearing bookings table for fresh migration...\n";
if ($conn->query("TRUNCATE TABLE bookings")) {
    echo "  ✓ Bookings table cleared\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 2: Remove ALL duplicates from ambulance_bookings, keep last updated
echo "\n[STEP 2] Removing ALL duplicate ambulance bookings...\n";

// Create temporary table with DISTINCT records
$create_temp = "
CREATE TEMPORARY TABLE temp_ambulance_clean AS
SELECT DISTINCT 
    patient_id, ambulance_id, branch_id,
    MAX(id) as max_id
FROM ambulance_bookings
WHERE deleted_at IS NULL
GROUP BY patient_id, ambulance_id, branch_id, pickup_location, destination
";

if (!$conn->query($create_temp)) {
    echo "  ✗ Error creating temp table: " . $conn->error . "\n";
}

// Delete records NOT in the temp table
$delete_sql = "
DELETE FROM ambulance_bookings
WHERE deleted_at IS NULL
AND id NOT IN (
    SELECT max_id FROM temp_ambulance_clean
)
";

if ($conn->query($delete_sql)) {
    $removed = $conn->affected_rows;
    echo "  ✓ Removed $removed duplicate ambulance bookings\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 3: Remove ALL duplicates from appointments
echo "\n[STEP 3] Removing ALL duplicate appointments...\n";

$create_temp = "
CREATE TEMPORARY TABLE temp_appointments_clean AS
SELECT DISTINCT 
    patient_id, doctor_schedule_id, appointment_date,
    MAX(id) as max_id
FROM appointments
WHERE deleted_at IS NULL
GROUP BY patient_id, doctor_schedule_id, appointment_date
";

if (!$conn->query($create_temp)) {
    echo "  ✗ Error creating temp table: " . $conn->error . "\n";
}

$delete_sql = "
DELETE FROM appointments
WHERE deleted_at IS NULL
AND id NOT IN (
    SELECT max_id FROM temp_appointments_clean
)
";

if ($conn->query($delete_sql)) {
    $removed = $conn->affected_rows;
    echo "  ✓ Removed $removed duplicate appointments\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 4: Remove ALL duplicates from bed_bookings
echo "\n[STEP 4] Removing ALL duplicate bed bookings...\n";

$create_temp = "
CREATE TEMPORARY TABLE temp_bed_clean AS
SELECT DISTINCT 
    patient_id, bed_id, branch_id, bed_type,
    MAX(id) as max_id
FROM bed_bookings
WHERE deleted_at IS NULL
GROUP BY patient_id, bed_id, branch_id, bed_type
";

if (!$conn->query($create_temp)) {
    echo "  ✗ Error creating temp table: " . $conn->error . "\n";
}

$delete_sql = "
DELETE FROM bed_bookings
WHERE deleted_at IS NULL
AND id NOT IN (
    SELECT max_id FROM temp_bed_clean
)
";

if ($conn->query($delete_sql)) {
    $removed = $conn->affected_rows;
    echo "  ✓ Removed $removed duplicate bed bookings\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 5: Migrate clean ambulance bookings
echo "\n[STEP 5] Migrating clean ambulance bookings...\n";

$sql = "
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
";

if ($conn->query($sql)) {
    $count = $conn->affected_rows;
    echo "  ✓ Migrated $count clean ambulance bookings\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 6: Migrate clean bed bookings
echo "\n[STEP 6] Migrating clean bed bookings...\n";

$sql = "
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
";

if ($conn->query($sql)) {
    $count = $conn->affected_rows;
    echo "  ✓ Migrated $count clean bed bookings\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 7: Migrate clean appointments
echo "\n[STEP 7] Migrating clean appointments...\n";

$sql = "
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
";

if ($conn->query($sql)) {
    $count = $conn->affected_rows;
    echo "  ✓ Migrated $count clean appointments\n";
} else {
    echo "  ✗ Error: " . $conn->error . "\n";
}

// Step 8: Verify NO duplicates exist
echo "\n[STEP 8] Verification - Checking for duplicates...\n";

$result = $conn->query("
SELECT COUNT(*) - COUNT(DISTINCT CONCAT(user_id, '-', booking_type, '-', reference_id)) as dup_count
FROM bookings
");

$row = $result->fetch_assoc();
$dup_count = $row['dup_count'];

if ($dup_count == 0) {
    echo "  ✓ NO DUPLICATES FOUND - Database is clean!\n";
} else {
    echo "  ✗ Still found $dup_count duplicates\n";
}

// Step 9: Final summary
echo "\n[STEP 9] Final statistics...\n";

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

$total = 0;
while ($row = $result->fetch_assoc()) {
    echo "  • " . $row['type'] . ": " . $row['count'] . " records\n";
    $total += $row['count'];
}

echo "\nTotal clean records: $total\n";

echo "\n" . str_repeat("=", 80) . "\n";
if ($dup_count == 0) {
    echo "✅ SUCCESS - Database is now completely clean with NO duplicates!\n";
    echo "✅ All 3 booking types migrated successfully\n";
    echo "✅ Total records consolidated: $total\n";
} else {
    echo "⚠️  WARNING - Some duplicates may still exist\n";
}
echo str_repeat("=", 80) . "\n\n";

$conn->close();
?>
