<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables.
$_SESSION = array();

// Destroy the session.
session_destroy();

// Redirect to the main login page.
header("Location: ../admin/index.php");
exit();
?>
