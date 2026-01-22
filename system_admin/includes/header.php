<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check: Ensure a SystemAdmin is logged in.
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'SystemAdmin') {
    header("Location: ../admin/index.php?error=auth"); 
    exit();
}
include_once('../includes/db_config.php');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>সিস্টেম অ্যাডমিন ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="../admin/admin_style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header" style="background-color: #c0392b;">
        <div class="admin-header-container">
            <div class="logo">MediVerse <span>System Admin</span></div>
            <div class="header-actions admin-actions">
                <!-- Profile Dropdown for System Admin -->
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: #c0392b;">
                         <?php if (!empty($_SESSION['admin_user_profile_image']) && file_exists('../' . $_SESSION['admin_user_profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($_SESSION['admin_user_profile_image']) ?>" alt="Profile">
                        <?php else: ?>
                            <span class="profile-icon-initial"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'S', 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content">
                         <span><?= htmlspecialchars($_SESSION['admin_user_full_name']) ?></span>
                        <hr>
                        <a href="dashboard.php">ড্যাশবোর্ড</a>
                        <!-- Corrected path to the central admin profile page -->
                        <a href="../admin/profile.php">সেটিংস</a>
                        <a href="users.php">ব্যবহারকারী ম্যানেজমেন্ট</a>
                        <hr>
                        <a href="logout.php">লগ-আউট</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="admin-body-container">
