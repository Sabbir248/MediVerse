<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check: Ensure a user with 'LabAdmin' role is logged in
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'LabAdmin') {
    header("Location: ../admin/index.php?error=auth"); 
    exit();
}

include_once('../includes/db_config.php');

// Fetch the branch ID and hospital name for the logged-in Lab Admin
if (!isset($_SESSION['admin_branch_id'])) {
    $admin_id = $_SESSION['admin_user_id'];
    $branch_stmt = $conn->prepare("
        SELECT hb.id, h.name as hospital_name 
        FROM hospital_branches hb 
        INNER JOIN hospitals h ON hb.hospital_id = h.id 
        WHERE hb.admin_id = ?
    ");
    $branch_stmt->bind_param("i", $admin_id);
    $branch_stmt->execute();
    $branch_result = $branch_stmt->get_result();
    if ($branch_result && $branch_result->num_rows > 0) {
        $branch_data = $branch_result->fetch_assoc();
        $_SESSION['admin_branch_id'] = $branch_data['id'];
        $_SESSION['admin_hospital_name'] = $branch_data['hospital_name'];
    } else {
        // If not assigned to any branch, log out
        session_unset(); session_destroy();
        header("Location: ../admin/index.php?error=auth");
        exit();
    }
    $branch_stmt->close();
}

$hospital_name = $_SESSION['admin_hospital_name'] ?? 'হাসপাতাল';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ল্যাব অ্যাডমিন ড্যাশবোর্ড</title>
    <link rel="stylesheet" href="../admin/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../js/admin.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Mobile Sidebar & Header Styles */
        :root {
            --sidebar-width: 250px;
            --header-height: 70px;
            --primary-gradient: linear-gradient(135deg, #3a7bd5 0%, #3a6073 100%);
        }

        /* Base Admin Layout Fixes */
        .admin-body-container {
            display: flex;
            min-height: calc(100vh - var(--header-height));
            position: relative;
        }

        .admin-sidebar {
            width: var(--sidebar-width);
            color: white;
            flex-shrink: 0;
            transition: transform 0.3s ease;
            z-index: 1000;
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
                display: flex !important; /* Force show on mobile */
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

         /* Standard desktop style restore */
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

    <header class="admin-header" style="background: linear-gradient(135deg, #000428 0%, #004e92 100%); padding: 0 20px; height: 70px; display: flex; align-items: center; position: sticky; top: 0; z-index: 1001; box-shadow: 0 4px 20px rgba(0,0,0,0.3); border-bottom: 2px solid rgba(255, 255, 255, 0.1); color: white;">
        <div class="admin-header-container" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            
            <div style="display: flex; align-items: center;">
                <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                
                <a href="index.php" class="logo">
                    <img src="../logo.svg" alt="MediVerse Logo">
                </a>
                <span class="d-none d-sm-inline" style="color: white; font-weight: bold; margin-left: 10px; font-size: 14px; opacity: 0.8;"><?= htmlspecialchars($hospital_name) ?> - ল্যাব অ্যাডমিন</span>
            </div>

            <div class="header-actions admin-actions" style="color: white;">
                <div class="profile-dropdown" style="position: relative;">
                    <div class="profile-icon" style="background-color: rgba(255,255,255,0.2); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="toggleProfileDropdown(this)">
                        <span class="profile-icon-initial" style="font-weight: bold;"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'L', 0, 1) ?></span>
                    </div>
                    <div class="dropdown-content" id="profileDropdownContent" style="display: none; position: absolute; right: 0; top: 50px; background: white; color: #333; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px; min-width: 200px; padding: 10px; z-index: 1005;">
                        <div style="padding: 10px; border-bottom: 1px solid #eee; margin-bottom: 5px;">
                            <strong><?= htmlspecialchars($_SESSION['admin_user_full_name'] ?? 'Admin') ?></strong>
                        </div>
                        <a href="index.php" style="display: block; padding: 8px 10px; text-decoration: none; color: #333; border-radius: 4px;">ড্যাশবোর্ড</a>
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
            const dropdown = document.getElementById('profileDropdownContent');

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
