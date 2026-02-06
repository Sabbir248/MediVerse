<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');

$user_id = $_SESSION['admin_user_id'] ?? null;

// Log logout before destroying session
if ($user_id) {
    $activityLog = new ActivityLog($conn, $user_id);
    $activityLog->logout();
}

header("Location: ../lab_technician/login.php"); // Redirect to the central login page
exit();
?>
