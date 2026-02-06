<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');

$user_id = $_SESSION['admin_user_id'] ?? null;

// Log logout before destroying session
if ($user_id) {
    $activityLog = new ActivityLog($conn, $user_id);
    $activityLog->logout();
}

// Redirect to the System Admin login page.
header("Location: ../admin/index.php"); // Redirects to the main admin login page
exit();
?>
