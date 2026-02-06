<?php
// Driver Header - Must be included after session_start() and $driver variable is set
if (!isset($driver)) {
    die("Header requires driver data");
}

// Get page title
$page_title = $page_title ?? 'MediVerse Driver';
$current_page = basename($_SERVER['PHP_SELF']);

// Get notifications for driver
$notifications_stmt = $conn->prepare("
    SELECT id, message, is_read, created_at 
    FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$notifications_stmt->bind_param("i", $user_id);
$notifications_stmt->execute();
$notifications = $notifications_stmt->get_result();

$unread_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$unread_count_stmt->bind_param("i", $user_id);
$unread_count_stmt->execute();
$unread_count = $unread_count_stmt->get_result()->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - MediVerse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Poppins', 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #d32f2f 0%, #b71c1c 50%, #880e0e 100%);
            color: white;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .header-top {
            background: rgba(0,0,0,0.1);
            padding: 8px 20px;
            font-size: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-top-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .header-top-left span {
            display: flex;
            align-items: center;
            gap: 6px;
            opacity: 0.9;
        }
        .header-top-right a {
            color: white;
            text-decoration: none;
            opacity: 0.9;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .header-top-right a:hover { opacity: 1; }
        
        .header-main {
            padding: 15px 20px;
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: white;
        }
        .logo-icon {
            width: 48px;
            height: 48px;
            background: white;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d32f2f;
            font-size: 22px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .logo-text {
            display: flex;
            flex-direction: column;
        }
        .logo-text .brand {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .logo-text .tagline {
            font-size: 11px;
            opacity: 0.8;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .page-title {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 20px;
            border-left: 2px solid rgba(255,255,255,0.3);
        }
        .page-title i { font-size: 16px; opacity: 0.8; }
        .page-title span { font-size: 15px; font-weight: 500; }
        
        .header-actions { display: flex; gap: 12px; align-items: center; }
        
        /* Notification Styles */
        .notification-dropdown { position: relative; }
        .notification-btn {
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.2);
            color: white;
            width: 46px;
            height: 46px;
            border-radius: 14px;
            cursor: pointer;
            position: relative;
            font-size: 18px;
            transition: all 0.3s ease;
        }
        .notification-btn:hover { 
            background: rgba(255,255,255,0.25);
            transform: translateY(-2px);
        }
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 2px 10px rgba(243, 156, 18, 0.5);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .notification-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 55px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.25);
            width: 360px;
            max-height: 480px;
            overflow: hidden;
            z-index: 1000;
        }
        .notification-menu.show { display: block; animation: slideDown 0.3s ease; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .notification-menu-header {
            padding: 18px 20px;
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
            color: white;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .notification-list { max-height: 380px; overflow-y: auto; }
        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s;
        }
        .notification-item:hover { background: #f8f9fa; }
        .notification-item.unread { 
            background: linear-gradient(135deg, #fff8e6, #fff3cd);
            border-left: 4px solid #f39c12;
        }
        .notification-item .message { 
            color: #333; 
            font-size: 13px; 
            line-height: 1.5;
            font-weight: 500;
        }
        .notification-item .time { 
            color: #999; 
            font-size: 11px; 
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .notification-empty { 
            padding: 50px; 
            text-align: center; 
            color: #999;
        }
        .notification-empty i { font-size: 45px; margin-bottom: 15px; opacity: 0.4; }
        
        /* Profile Dropdown */
        .profile-dropdown { position: relative; }
        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.2);
            padding: 8px 18px;
            border-radius: 30px;
            color: white;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .profile-btn:hover { 
            background: rgba(255,255,255,0.25);
            transform: translateY(-2px);
        }
        .profile-btn .avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #fff, #f5f5f5);
            color: #d32f2f;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.15);
            overflow: hidden;
        }
        .profile-btn .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-btn .name {
            font-weight: 500;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 12px;
            background: white;
            border-radius: 18px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.25);
            min-width: 280px;
            display: none;
            overflow: hidden;
            z-index: 1000;
        }
        .dropdown-menu.show { display: block; animation: slideDown 0.3s ease; }
        .dropdown-header {
            padding: 25px 20px;
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
            color: white;
            text-align: center;
        }
        .dropdown-header .avatar-large {
            width: 70px;
            height: 70px;
            background: white;
            color: #d32f2f;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            margin: 0 auto 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .dropdown-header .avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .dropdown-header .name { font-weight: 600; font-size: 17px; }
        .dropdown-header .email { font-size: 12px; opacity: 0.9; margin-top: 3px; }
        .dropdown-header .status {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 11px;
            margin-top: 10px;
            background: rgba(255,255,255,0.2);
        }
        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 15px 22px;
            color: #333;
            text-decoration: none;
            transition: all 0.2s;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }
        .dropdown-menu a:last-child { border-bottom: none; }
        .dropdown-menu a:hover { 
            background: linear-gradient(135deg, #fff5f5, #ffe8e8);
            color: #d32f2f; 
            padding-left: 28px;
        }
        .dropdown-menu a.active {
            background: linear-gradient(135deg, #fff5f5, #ffe8e8);
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }
        .dropdown-menu a i { width: 22px; text-align: center; color: #888; font-size: 16px; }
        .dropdown-menu a:hover i, .dropdown-menu a.active i { color: #d32f2f; }
        .dropdown-menu a.logout { color: #d32f2f; background: #fff5f5; }
        .dropdown-menu a.logout i { color: #d32f2f; }
        
        /* Navigation Bar */
        .nav-bar {
            background: rgba(0,0,0,0.15);
            padding: 0 20px;
        }
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            gap: 5px;
        }
        .nav-item {
            color: white;
            text-decoration: none;
            padding: 14px 20px;
            font-size: 13px;
            font-weight: 500;
            opacity: 0.85;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 3px solid transparent;
        }
        .nav-item:hover {
            opacity: 1;
            background: rgba(255,255,255,0.1);
        }
        .nav-item.active {
            opacity: 1;
            background: rgba(255,255,255,0.15);
            border-bottom-color: white;
        }
        
        /* Main Content */
        .main-content {
            max-width: 1000px;
            margin: 0 auto;
            padding: 25px 20px;
            flex: 1;
            width: 100%;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            font-size: 13px;
            color: #666;
            background: white;
            padding: 12px 18px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .breadcrumb a {
            color: #d32f2f;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb i.separator { font-size: 10px; color: #ccc; }
        
        /* Alerts */
        .alert {
            padding: 16px 20px;
            border-radius: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 14px;
            font-weight: 500;
        }
        .alert i { font-size: 20px; }
        .alert-success { 
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724; 
            border-left: 5px solid #28a745;
        }
        .alert-danger { 
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24; 
            border-left: 5px solid #dc3545;
        }
        .alert-warning { 
            background: linear-gradient(135deg, #fff3cd, #ffeeba);
            color: #856404; 
            border-left: 5px solid #ffc107;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-top { display: none; }
            .header-main { padding: 12px 15px; }
            .logo-icon { width: 42px; height: 42px; font-size: 18px; }
            .logo-text .brand { font-size: 18px; }
            .logo-text .tagline { display: none; }
            .page-title { display: none; }
            .profile-btn .name { display: none; }
            .notification-menu { width: 320px; right: -100px; }
            .nav-bar { overflow-x: auto; }
            .nav-content { width: max-content; }
            .nav-item { padding: 12px 14px; font-size: 12px; }
            .main-content { padding: 15px; }
            .breadcrumb { display: none; }
        }
    </style>
</head>
<body>
    <header class="header">
        <!-- Main Header -->
        <div class="header-main">
            <div class="header-content">
                <div class="header-left">
                    <a href="index.php" class="logo">
                        <div class="logo-icon">
                            <i class="fas fa-ambulance"></i>
                        </div>
                        <div class="logo-text">
                            <span class="brand">MediVerse</span>
                            <span class="tagline">Driver Panel</span>
                        </div>
                    </a>
                    
                    <?php if ($current_page !== 'index.php'): ?>
                    <div class="page-title">
                        <i class="fas fa-chevron-right"></i>
                        <span><?php echo $page_title; ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="header-actions">
                    <!-- Notification Dropdown -->
                    <div class="notification-dropdown">
                        <button type="button" class="notification-btn" onclick="toggleNotifications()">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="notification-menu" id="notificationMenu">
                            <div class="notification-menu-header">
                                <i class="fas fa-bell"></i> নোটিফিকেশন
                            </div>
                            <div class="notification-list">
                                <?php if ($notifications->num_rows > 0): ?>
                                    <?php while ($notif = $notifications->fetch_assoc()): ?>
                                    <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>" 
                                         onclick="markAsRead(<?php echo $notif['id']; ?>, this)">
                                        <div class="message"><?php echo htmlspecialchars($notif['message']); ?></div>
                                        <div class="time">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('d M, h:i A', strtotime($notif['created_at'])); ?>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="notification-empty">
                                        <i class="fas fa-bell-slash"></i>
                                        <p>কোনো নোটিফিকেশন নেই</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Profile Dropdown -->
                    <div class="profile-dropdown">
                        <button type="button" class="profile-btn" onclick="toggleDropdown()">
                            <div class="avatar">
                                <?php if ($driver['profile_image'] && file_exists('../' . $driver['profile_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($driver['profile_image']); ?>" alt="Profile">
                                <?php else: ?>
                                    <?php echo mb_substr($driver['full_name'], 0, 1); ?>
                                <?php endif; ?>
                            </div>
                            <span class="name"><?php echo htmlspecialchars($driver['full_name']); ?></span>
                            <i class="fas fa-chevron-down" style="font-size: 11px; opacity: 0.8;"></i>
                        </button>
                        <div class="dropdown-menu" id="profileDropdown">
                            <div class="dropdown-header">
                                <div class="avatar-large">
                                    <?php if ($driver['profile_image'] && file_exists('../' . $driver['profile_image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($driver['profile_image']); ?>" alt="Profile">
                                    <?php else: ?>
                                        <?php echo mb_substr($driver['full_name'], 0, 1); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="name"><?php echo htmlspecialchars($driver['full_name']); ?></div>
                                <div class="email"><?php echo htmlspecialchars($driver['email']); ?></div>
                                <span class="status">
                                    <?php 
                                    $status_labels = ['Pending' => '⏳ যাচাইয়ের অপেক্ষায়', 'Verified' => '✓ যাচাইকৃত', 'Rejected' => '✗ বাতিল'];
                                    echo $status_labels[$driver['status']] ?? $driver['status']; 
                                    ?>
                                </span>
                            </div>
                            <a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                                <i class="fas fa-tachometer-alt"></i> ড্যাশবোর্ড
                            </a>
                            <a href="profile.php" class="<?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                                <i class="fas fa-user-circle"></i> প্রোফাইল
                            </a>
                            <a href="earnings.php" class="<?php echo $current_page === 'earnings.php' ? 'active' : ''; ?>">
                                <i class="fas fa-wallet"></i> আর্নিংস
                            </a>
                            <a href="ride_history.php" class="<?php echo $current_page === 'ride_history.php' ? 'active' : ''; ?>">
                                <i class="fas fa-history"></i> রাইড হিস্ট্রি
                            </a>
                            <a href="settings.php" class="<?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                                <i class="fas fa-cog"></i> সেটিংস
                            </a>
                            <a href="logout.php" class="logout">
                                <i class="fas fa-sign-out-alt"></i> লগআউট
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Bar -->
        <nav class="nav-bar">
            <div class="nav-content">
                <a href="index.php" class="nav-item <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> ড্যাশবোর্ড
                </a>
                <a href="ride_history.php" class="nav-item <?php echo $current_page === 'ride_history.php' ? 'active' : ''; ?>">
                    <i class="fas fa-car"></i> রাইড হিস্ট্রি
                </a>
                <a href="earnings.php" class="nav-item <?php echo $current_page === 'earnings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-wallet"></i> আর্নিংস
                </a>
                <a href="profile.php" class="nav-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i> প্রোফাইল
                </a>
                <a href="settings.php" class="nav-item <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i> সেটিংস
                </a>
            </div>
        </nav>
    </header>
    
    <main class="main-content">
        <!-- Breadcrumb -->
        <?php if ($current_page !== 'index.php'): ?>
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> ড্যাশবোর্ড</a>
            <i class="fas fa-chevron-right separator"></i>
            <span><?php echo $page_title; ?></span>
        </div>
        <?php endif; ?>
