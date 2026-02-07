<?php
// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check: Ensure a SystemAdmin is logged in.
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'SystemAdmin') {
    header("Location: ../admin/index.php?error=auth"); 
    exit();
}
include_once(dirname(dirname(__DIR__)) . '/includes/db_config.php');
include_once(dirname(dirname(__DIR__)) . '/includes/helpers.php');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>সিস্টেম অ্যাডমিন ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/admin_style.css">
    <link rel="stylesheet" href="pharmacy_style.css">
    <script src="../js/admin.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <div class="admin-header-container">
            
            <button class="mobile-menu-toggle" aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <a href="dashboard.php" class="logo">
                <img src="../logo.svg" alt="MediVerse Logo">
            </a>
            <div class="header-actions admin-actions" style="color: white;">
                <!-- Profile Dropdown for System Admin -->
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: #c0392b;" onclick="toggleProfileDropdown(this)">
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
