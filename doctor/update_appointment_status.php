<?php
include_once('../includes/db_config.php');
session_start();

// Security Checks
if (!isset($_SESSION['doctor_id']) || !isset($_GET['id']) || !isset($_GET['status'])) {
    header("Location: dashboard.php");
    exit();
}

$appointment_id = (int)$_GET['id'];
$new_status = $_GET['status'];
$doctor_id = $_SESSION['doctor_id'];

// Allowed statuses
if (!in_array($new_status, ['Completed', 'Cancelled'])) {
    header("Location: dashboard.php");
    exit();
}

// Prepare statement to update status, ensuring the appointment belongs to this doctor
$stmt = $conn->prepare(
    "UPDATE appointments a 
     JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id
     SET a.status = ? 
     WHERE a.id = ? AND ds.doctor_id = ?"
);
$stmt->bind_param("sii", $new_status, $appointment_id, $doctor_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    // Successfully updated
    header("Location: dashboard.php?update=success");
} else {
    // Failed to update or no permission
    header("Location: dashboard.php?update=failed");
}

$stmt->close();
$conn->close();
exit();
?>
