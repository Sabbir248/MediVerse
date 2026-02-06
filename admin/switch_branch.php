<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');

// Only SuperHospitalAdmin can switch branches
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    header("Location: index.php?error=auth");
    exit();
}

if (isset($_GET['branch_id']) && is_numeric($_GET['branch_id'])) {
    $branch_id = (int)$_GET['branch_id'];
    
    // Verify this branch belongs to the admin's hospital
    $admin_branch_id = $_SESSION['admin_branch_id'] ?? 0;
    $hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = " . $admin_branch_id);
    $hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'] ?? 0;
    
    $verify_q = $conn->query("SELECT id, branch_name FROM hospital_branches WHERE id = $branch_id AND hospital_id = $hospital_id");
    
    if ($verify_q && $verify_q->num_rows > 0) {
        $branch_info = $verify_q->fetch_assoc();
        $_SESSION['admin_current_branch_id'] = $branch_id;
        $_SESSION['admin_current_branch_name'] = $branch_info['branch_name'];
        
        // Redirect back to dashboard or previous page
        $redirect = $_GET['redirect'] ?? 'dashboard.php';
        header("Location: $redirect?branch_switched=1");
        exit();
    }
}

header("Location: dashboard.php?error=invalid_branch");
exit();
