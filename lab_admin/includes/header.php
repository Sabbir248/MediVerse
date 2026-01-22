<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check: Ensure a user with 'LabAdmin' role is logged in
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'LabAdmin') {
    header("Location: ../admin/index.php?error=auth"); 
    exit();
}

include_once('../includes/db_config.php');

// Fetch the branch ID for the logged-in Lab Admin
if (!isset($_SESSION['admin_branch_id'])) {
    $admin_id = $_SESSION['admin_user_id'];
    $branch_q = $conn->query("SELECT id FROM hospital_branches WHERE admin_id = $admin_id");
    if ($branch_q && $branch_q->num_rows > 0) {
        $_SESSION['admin_branch_id'] = $branch_q->fetch_assoc()['id'];
    } else {
        // If not assigned to any branch, log out
        session_unset(); session_destroy();
        header("Location: ../admin/index.php?error=auth");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ল্যাব অ্যাডমিন ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="../admin/admin_style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header" style="background-color: #16a085;">
        <div class="admin-header-container">
            <div class="logo">MediVerse <span>Lab Admin</span></div>
            <div class="header-actions admin-actions">
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: #16a085;">
                        <span class="profile-icon-initial"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'L', 0, 1) ?></span>
                    </div>
                    <div class="dropdown-content">
                        <span><?= htmlspecialchars($_SESSION['admin_user_full_name']) ?></span><hr>
                        <a href="dashboard.php">ড্যাশবোর্ড</a>
                        <a href="../admin/profile.php">সেটিংস</a><hr>
                        <a href="logout.php">লগ-আউট</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="admin-body-container">
