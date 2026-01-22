<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }


if (!isset($_SESSION['admin_user_id']) || !in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    header("Location: index.php?error=auth"); 
    exit();
}

include_once('../includes/db_config.php');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>হাসপাতাল অ্যাডমিন ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="admin_style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header">
        <div class="admin-header-container">
           
            <div class="logo">
                <?= htmlspecialchars($_SESSION['admin_hospital_name'] ?? 'Admin Panel') ?>
                <span>Admin</span>
            </div>
            <div class="header-actions admin-actions">
                
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: #2980b9;">
                        <?php if (!empty($_SESSION['admin_user_profile_image']) && file_exists('../' . $_SESSION['admin_user_profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($_SESSION['admin_user_profile_image']) ?>" alt="Profile">
                        <?php else: ?>
                            <span class="profile-icon-initial"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'A', 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content">
                        <span><?= htmlspecialchars($_SESSION['admin_user_full_name']) ?></span>
                        <small style="padding: 0 20px 10px; display: block; color: #7f8c8d;"><?= htmlspecialchars($_SESSION['admin_user_role']) ?></small>
                        <hr>
                        <a href="dashboard.php">ড্যাশবোর্ড</a>
                        <a href="profile.php">সেটিংস</a>
                        <hr>
                        <a href="logout.php">লগ-আউট</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="admin-body-container">
