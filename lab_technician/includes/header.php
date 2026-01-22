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
    <link rel="stylesheet" href="../admin/admin_style.css"> <!-- Reusing admin panel's CSS -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header" style="background-color: #8e44ad;">
        <div class="admin-header-container">
            <div class="logo">MediVerse <span>Technician</span></div>
            <div class="header-actions admin-actions">
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: #8e44ad;">
                        <?php if (!empty($_SESSION['admin_user_profile_image']) && file_exists('../' . $_SESSION['admin_user_profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($_SESSION['admin_user_profile_image']) ?>" alt="Profile">
                        <?php else: ?>
                            <span class="profile-icon-initial"><?= mb_substr($_SESSION['admin_user_full_name'] ?? 'T', 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content">
                        <span><?= htmlspecialchars($_SESSION['admin_user_full_name']) ?></span>
                        <hr>
                        <a href="dashboard.php">ড্যাশবোর্ড</a>
                        <a href="../admin/profile.php">সেটিংস</a>
                        <hr>
                        <a href="logout.php">লগ-আউট</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="admin-body-container">
