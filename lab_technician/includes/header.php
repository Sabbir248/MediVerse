<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check: Ensure a user with 'Technician' role is logged in
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'Technician') {
    header("Location: ../admin/index.php?error=auth"); 
    exit();
}

include_once('../includes/db_config.php');

// --- THIS IS THE KEY FIX ---
// The query now selects the correct column name 'status' instead of 'is_verified'
$stmt = $conn->prepare("SELECT id, status FROM lab_technicians WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['admin_user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($tech_profile = $result->fetch_assoc()) {
    $_SESSION['technician_id'] = $tech_profile['id'];
    // The session variable name is kept consistent for clarity
    $_SESSION['technician_status'] = $tech_profile['status'];
} else {
    // If no technician profile exists for this user, it's an invalid state.
    session_unset(); session_destroy();
    header("Location: ../admin/index.php?error=no_profile");
    exit();
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ল্যাব টেকনিশিয়ান ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="../admin/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../js/admin.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Mobile Sidebar & Header Styles */
        :root {
            --sidebar-width: 250px;
            --header-height: 70px;
        }

        /* Base Admin Layout Fixes */
        .admin-body-container {
            display: flex;
            min-height: calc(100vh - var(--header-height));
            position: relative;
        }

        .admin-sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            flex-shrink: 0;
            transition: transform 0.3s ease;
            z-index: 1000;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
        }

        .admin-sidebar .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            background: rgba(0, 0, 0, 0.1);
        }

        .admin-sidebar .sidebar-header h3 {
            color: #fff;
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }

        .admin-sidebar .sidebar-header p {
            color: rgba(255, 255, 255, 0.6);
            margin: 5px 0 0 0;
            font-size: 12px;
        }

        .admin-sidebar nav ul {
            list-style: none;
            padding: 15px 0;
            margin: 0;
        }

        .admin-sidebar nav a {
            display: flex;
            align-items: center;
            padding: 14px 25px;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            gap: 12px;
            font-size: 15px;
            border-left: 3px solid transparent;
        }

        .admin-sidebar nav a:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            border-left-color: #11998e;
        }

        .admin-sidebar nav li.active a {
            background: linear-gradient(90deg, rgba(17, 153, 142, 0.2) 0%, transparent 100%);
            color: #11998e;
            border-left-color: #11998e;
        }

        .admin-sidebar .nav-icon {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .admin-main-content {
            flex-grow: 1;
            padding: 0;
            overflow-x: hidden;
            width: 100%;
        }

        .admin-content {
            padding: 30px;
            max-width: 100%;
        }

        /* Mobile specific styles */
        @media (max-width: 992px) {
            .admin-sidebar {
                position: fixed;
                top: var(--header-height);
                left: 0;
                height: calc(100vh - var(--header-height));
                transform: translateX(-100%);
                width: var(--sidebar-width);
                overflow-y: auto;
            }

            .admin-sidebar.active {
                transform: translateX(0);
            }

            .admin-content {
                padding: 15px;
            }
            
            .mobile-menu-toggle {
                display: flex !important;
                flex-direction: column;
                justify-content: space-around;
                width: 30px;
                height: 25px;
                background: transparent;
                border: none;
                cursor: pointer;
                z-index: 1002;
                margin-right: 15px;
            }

            .mobile-menu-toggle span {
                width: 30px;
                height: 3px;
                background: white;
                border-radius: 10px;
                transition: all 0.3s linear;
            }
            
            /* Overlay */
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 999;
                opacity: 0;
                transition: opacity 0.3s ease;
            }

            .sidebar-overlay.active {
                display: block;
                opacity: 1;
            }
        }

        @media (min-width: 993px) {
            .mobile-menu-toggle {
                display: none;
            }
            .sidebar-overlay {
                display: none !important;
            }
            .admin-sidebar {
                transform: translateX(0) !important;
                position: relative !important;
                top: 0 !important;
                height: auto !important;
            }
        }
    </style>
</head>
<body>
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <header class="admin-header" style="height: 70px; padding: 0 20px; display: flex; align-items: center; position: sticky; top: 0; z-index: 1001; box-shadow: 0 4px 20px rgba(0,0,0,0.3); background: linear-gradient(135deg, #004d40 0%, #00796b 100%); border-bottom: 2px solid rgba(255, 255, 255, 0.1); color: white;">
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
                <span style="font-size: 14px; opacity: 0.8; margin-left: 10px; font-weight: bold;" class="d-none d-sm-inline">Technician Panel</span>
            </div>
            <div class="header-actions admin-actions" style="color: white;">
                <div class="profile-dropdown" style="position: relative;">
                    <div class="profile-icon" style="background-color: rgba(255,255,255,0.2); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="toggleProfileDropdown(this)">
                        <?php if (!empty($_SESSION['admin_user_profile_image']) && file_exists('../' . $_SESSION['admin_user_profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($_SESSION['admin_user_profile_image']) ?>" alt="Profile" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <span class="profile-icon-initial" style="font-weight: bold;"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'T', 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content" style="display: none; position: absolute; right: 0; top: 50px; background: white; color: #333; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px; min-width: 200px; padding: 10px; z-index: 1005;">
                        <div style="padding: 10px; border-bottom: 1px solid #eee; margin-bottom: 5px;">
                            <strong><?= htmlspecialchars($_SESSION['admin_user_full_name'] ?? 'Technician') ?></strong>
                        </div>
                        <a href="dashboard.php" style="display: block; padding: 8px 10px; text-decoration: none; color: #333; border-radius: 4px;">ড্যাশবোর্ড</a>
                        <a href="../admin/profile.php" style="display: block; padding: 8px 10px; text-decoration: none; color: #333; border-radius: 4px;">সেটিংস</a>
                        <div style="border-top: 1px solid #eee; margin: 5px 0;"></div>
                        <a href="logout.php" style="display: block; padding: 8px 10px; text-decoration: none; color: #d9534f; border-radius: 4px;">লগ-আউট</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="admin-body-container">
        <?php include_once('includes/sidebar.php'); ?>
        <main class="admin-main-content">
            <div class="admin-content">

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('mobileMenuToggle');
            const sidebar = document.querySelector('.admin-sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const profileIcon = document.querySelector('.profile-icon');
            const dropdown = document.querySelector('.dropdown-content');

            if (toggleBtn && sidebar && overlay) {
                function toggleSidebar() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                }

                toggleBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    toggleSidebar();
                });

                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }

            // Profile Dropdown Toggle
            if(profileIcon && dropdown) {
                profileIcon.addEventListener('click', function(e) {
                    e.stopPropagation();
                    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
                });

                document.addEventListener('click', function(e) {
                    if (!profileIcon.contains(e.target) && !dropdown.contains(e.target)) {
                        dropdown.style.display = 'none';
                    }
                });
            }
        });
    </script>
