<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once('../includes/db_config.php');

$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT ps.*, p.* FROM pharmacy_staff ps JOIN pharmacies p ON ps.pharmacy_id = p.id WHERE ps.user_id = ? AND ps.status = 'Active'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff_data = $stmt->get_result()->fetch_assoc();

if (!$staff_data) {
    die("Access Denied");
}

$pharmacy_name = $staff_data['name'];

// Get pharmacy staff user details to display profile image
$stmt = $conn->prepare("SELECT u.full_name, u.profile_image FROM users u WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$profile_image = $user_data['profile_image'];
$user_full_name = $user_data['full_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pharmacy_name) ?> - Staff Panel</title>
    <link rel="stylesheet" href="../admin/admin_style.css">
    <link rel="stylesheet" href="../pharmacy_admin/pharmacy_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="pharmacy-header">
        <div class="header-container">
            <div class="logo">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <a href="dashboard.php" style="display: flex; align-items: center;">
                        <img src="../logo.svg" alt="MediVerse Logo" style="height: 35px;">
                    </a>
                    <span style="font-size: 16px; font-weight: bold; color: var(--pharmacy-text);" class="d-none d-sm-inline"><?= htmlspecialchars($pharmacy_name) ?></span>
                </div>
            </div>
            <div class="header-actions">
                <div class="profile-dropdown">
                    <div class="profile-icon" onclick="toggleProfileDropdown(this)">
                        <?php if(!empty($profile_image)): ?>
                            <img src="../<?= htmlspecialchars($profile_image) ?>" alt="Profile" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <span class="profile-icon-initial"><?= mb_substr($user_full_name, 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content">
                        <span><?= htmlspecialchars($user_full_name) ?></span>
                        <small style="padding: 0 20px 10px; display: block; color: #7f8c8d;">Pharmacy Staff</small>
                        <hr>
                        <a href="dashboard.php">Dashboard</a>
                        <a href="profile.php">Profile</a>
                        <hr>
                        <a href="../pharmacy_admin/logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="pharmacy-body-container">
        <!-- Sidebar overlay for mobile -->
        <div class="sidebar-overlay" onclick="toggleSidebar()" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:998;"></div>
        
        <?php include_once('sidebar.php'); ?>
        
        <main class="pharmacy-content">

    <script>
    function toggleSidebar() {
        const sidebar = document.querySelector('.pharmacy-sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        sidebar.classList.toggle('active');
        
        if(sidebar.classList.contains('active')) {
            overlay.style.display = 'block';
        } else {
            overlay.style.display = 'none';
        }
    }

    function toggleProfileDropdown(element) {
        const content = element.nextElementSibling;
        content.classList.toggle('show');
        
        // Close when clicking outside
        document.addEventListener('click', function(e) {
            if (!element.contains(e.target) && !content.contains(e.target)) {
                content.classList.remove('show');
            }
        });
    }
    </script>
