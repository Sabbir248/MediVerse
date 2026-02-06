<?php
include_once('../includes/db_config.php');

$messages = [];

echo "<h1>Database Migration for Branch Feature</h1>";

// Add branch_id column to hospital_doctor_assoc table
$sql1 = "ALTER TABLE hospital_doctor_assoc ADD COLUMN branch_id INT UNSIGNED DEFAULT NULL AFTER hospital_id";
$result1 = $conn->query($sql1);
if ($result1) {
    $messages[] = "✅ Added branch_id column to hospital_doctor_assoc";
} else {
    $messages[] = "❌ Error adding branch_id: " . $conn->error;
}

// Add foreign key constraint
$sql2 = "ALTER TABLE hospital_doctor_assoc ADD CONSTRAINT fk_hda_branch_id FOREIGN KEY (branch_id) REFERENCES hospital_branches(id) ON DELETE SET NULL";
$result2 = $conn->query($sql2);
if ($result2) {
    $messages[] = "✅ Added foreign key constraint for branch_id";
} else {
    $messages[] = "⚠️ Foreign key constraint (may already exist): " . $conn->error;
}

echo "<ul>";
foreach ($messages as $msg) {
    echo "<li>$msg</li>";
}
echo "</ul>";

echo "<p><a href='manage_doctors.php'>Go to Doctor Management</a></p>";
