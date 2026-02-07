<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check: Ensure a user with the 'Doctor' role is logged in.
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'Doctor') {
    header("Location: ../admin/index.php?error=auth"); 
    exit();
}

include_once('../includes/db_config.php');

// Fetch the specific doctor ID from the `doctors` table
$stmt = $conn->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['admin_user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($doctor_profile = $result->fetch_assoc()) {
    $_SESSION['doctor_id'] = $doctor_profile['id'];
} else {
    // If no doctor profile exists, log out and show error.
    session_unset(); session_destroy();
    header("Location: ../admin/index.php?error=no_profile");
    exit();
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8"><title>ডাক্তার ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/admin_style.css"> <!-- Reusing admin panel's CSS -->
    <script src="../js/admin.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header" style="height: 70px; padding: 0 20px; display: flex; align-items: center; position: sticky; top: 0; z-index: 1001; box-shadow: 0 4px 20px rgba(0,0,0,0.3); background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-bottom: 2px solid rgba(255, 255, 255, 0.1); color: white;">
        <div class="admin-header-container" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            
            <div style="display: flex; align-items: center;">
                <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                
                <a href="dashboard.php" class="logo">
                    <img src="../logo.svg" alt="MediVerse Logo">
                </a>
                <span style="font-size: 14px; opacity: 0.8; margin-left: 10px; font-weight: bold;" class="d-none d-sm-inline">Doctor Panel</span>
            </div>
            <div class="header-actions admin-actions">
                <!-- Profile Dropdown for Doctor -->
                <div class="profile-dropdown">
                    <div class="profile-icon" onclick="toggleProfileDropdown(this)">
                        <?php if (!empty($_SESSION['admin_user_profile_image']) && file_exists('../' . $_SESSION['admin_user_profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($_SESSION['admin_user_profile_image']) ?>" alt="Profile">
                        <?php else: ?>
                            <span class="profile-icon-initial"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'D', 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content">
                         <span><?= htmlspecialchars($_SESSION['admin_user_full_name']) ?></span>
                        <hr>
                        <a href="dashboard.php">ড্যাশবোর্ড</a>
                        <a href="schedules.php">আমার শিডিউল</a>
                        <!-- Corrected path to the central admin profile page -->
                        <a href="../admin/profile.php">সেটিংস</a> 
                        <hr>
                        <a href="logout.php">লগ-আউট</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="admin-body-container">
        <?php include_once('includes/sidebar.php'); ?>
        <div class="admin-main-content">
            <div class="admin-content">
