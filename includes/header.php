<?php
// Safe session start: Checks if a session is already active.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include the database configuration file.
include_once('db_config.php'); 

// Initialize variables
$unread_notifications = 0;

// Fetch user-specific data ONLY if a user is logged in.
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Fetch name and profile image in one query to optimize and keep session updated.
    $user_q = $conn->query("SELECT full_name, profile_image FROM users WHERE id = $user_id");
    if ($user_q && $user_q->num_rows > 0) {
        $user_data = $user_q->fetch_assoc();
        $_SESSION['user_full_name'] = $user_data['full_name'];
        $_SESSION['user_profile_image'] = $user_data['profile_image'];
    }
    
    // Fetch unread notification count.
    $notif_q = $conn->query("SELECT COUNT(id) AS count FROM notifications WHERE user_id = $user_id AND is_read = 0");
    if($notif_q) {
        $unread_notifications = $notif_q->fetch_assoc()['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logo.svg" type="image/svg+xml">
    <title>MediVerse - National Hospital Intelligence Hub</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    .logo{
        text-decoration: none;
        font-size: 30px;
        font-weight: 900;

        color: #27ae60;
    }
  </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">MediVerse</a>
                <ul class="nav-menu">
                    <!-- <li><a href="index.php">হোম</a></li> -->
                    <li><a href="hospitals.php">হাসপাতালসমূহ</a></li>
                    <li><a href="doctors.php">ডাক্তারগণ</a></li>
                    <li><a href="bed_status.php">লাইভ বেড স্ট্যাটাস</a></li>
                    <li><a href="lab_tests.php">ল্যাব টেস্ট</a></li>
                    <li><a href="ambulances.php">অ্যাম্বুলেন্স</a></li>
                    <li><a href="find_donors.php">ব্লাড ব্যাংক</a></li>
                </ul>

                <div class="global-search-container">
                    <form action="search.php" method="GET" class="global-search-form">
                        <input type="text" name="query" placeholder="ডাক্তার বা হাসপাতাল খুঁজুন..." required>
                        <button type="submit">🔍</button>
                    </form>
                </div>

                <!-- UPDATED: Auth Buttons & Profile Dropdown with the new design -->
                <div class="header-actions">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="notifications.php" class="notification-bell">
                            🔔
                            <?php if ($unread_notifications > 0): ?>
                                <span class="notification-count"><?= $unread_notifications ?></span>
                            <?php endif; ?>
                        </a>
                        <!-- Profile Dropdown -->
                        <div class="profile-dropdown">
                            <div class="profile-icon">
                                <?php if (!empty($_SESSION['user_profile_image']) && file_exists($_SESSION['user_profile_image'])): ?>
                                    <img src="<?= htmlspecialchars($_SESSION['user_profile_image']) ?>" alt="Profile">
                                <?php else: ?>
                                    <span class="profile-icon-initial"><?= mb_substr($_SESSION['user_full_name'] ?? 'U', 0, 1) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="dropdown-content">
                                <a href="profile.php">My Profile</a>
                                <a href="profile.php">Settings</a>
                                <hr>
                                <a href="logout.php">Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="login.php" class="btn btn-login">লগ-ইন</a>
                            <a href="register.php" class="btn btn-signup">সাইন-আপ</a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="mobile-menu-icon"><span></span><span></span><span></span></div>
            </nav>
        </div>
    </header>
