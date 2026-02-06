<?php
include_once('../includes/db_config.php');

$errors = [];
$success = [];

// Add branch_id column to hospital_doctor_assoc table
$sql1 = "ALTER TABLE hospital_doctor_assoc ADD COLUMN branch_id INT UNSIGNED DEFAULT NULL AFTER hospital_id";
if ($conn->query($sql1)) {
    $success[] = "✅ Added branch_id to hospital_doctor_assoc";
} else {
    $errors[] = "❌ hospital_doctor_assoc: " . $conn->error;
}

// Add branch_id column to ambulance_rides table
$sql2 = "ALTER TABLE ambulance_rides ADD COLUMN branch_id INT UNSIGNED DEFAULT NULL AFTER destination_branch_id";
if ($conn->query($sql2)) {
    $success[] = "✅ Added branch_id to ambulance_rides";
} else {
    $errors[] = "❌ ambulance_rides: " . $conn->error;
}

echo json_encode(['success' => $success, 'errors' => $errors]);
