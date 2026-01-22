<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');

$error = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'no_profile') { $error = 'আপনার ডাক্তার/টেকনিশিয়ান প্রোফাইলটি এখনও সম্পূর্ণরূপে সেটআপ করা হয়নি।'; } 
    elseif ($_GET['error'] === 'auth') { $error = 'এই পেজটি অ্যাক্সেস করার জন্য আপনাকে লগ-ইন করতে হবে।'; }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // --- FINAL & CORRECTED QUERY for LOGIN ---
    // This query now ONLY joins with the `branch_admins` table to find the branch ID.
    $stmt = $conn->prepare("
        SELECT 
            u.id, u.full_name, u.password_hash, u.role, u.profile_image, u.is_active,
            ba.branch_id,
            h.name AS hospital_name 
        FROM users u 
        LEFT JOIN branch_admins ba ON u.id = ba.user_id
        LEFT JOIN hospital_branches hb ON ba.branch_id = hb.id
        LEFT JOIN hospitals h ON hb.hospital_id = h.id
        WHERE u.email = ? AND u.role IN ('SuperHospitalAdmin', 'SubHospitalAdmin', 'LabAdmin', 'SystemAdmin', 'Doctor', 'Technician')
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if ($user['is_active'] == 0) {
            $error = 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে।';
        } elseif (password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            
            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_user_full_name'] = $user['full_name'];
            $_SESSION['admin_user_role'] = $user['role'];
            $_SESSION['admin_user_profile_image'] = $user['profile_image'];

            // Redirect based on role
            if (in_array($user['role'], ['Doctor', 'Technician'])) {
                $redirect_page = ($user['role'] === 'Doctor') ? '../doctor/dashboard.php' : '../lab_technician/dashboard.php';
                header("Location: $redirect_page");
                exit();
            } elseif ($user['role'] === 'SystemAdmin') {
                header("Location: ../system_admin/dashboard.php");
                exit();
            } else { // For SuperHospitalAdmin, SubHospitalAdmin, LabAdmin
                if (empty($user['branch_id'])) {
                    $error = "আপনাকে এখনও কোনো শাখার দায়িত্বে নিয়োগ দেওয়া হয়নি।";
                } else {
                    $_SESSION['admin_branch_id'] = $user['branch_id'];
                    $_SESSION['admin_hospital_name'] = $user['hospital_name']; 
                    $redirect_page = ($user['role'] === 'LabAdmin') ? '../lab_admin/dashboard.php' : 'dashboard.php';
                    header("Location: $redirect_page");
                    exit();
                }
            }
        } else { $error = 'ভুল ইমেইল অথবা পাসওয়ার্ড।'; }
    } else { $error = 'ভুল ইমেইল, পাসওয়ার্ড, অথবা আপনার অ্যাডমিন/প্রফেশনাল অ্যাক্সেস নেই।'; }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>MediVerse - প্রফেশনাল লগইন</title>
    <link rel="stylesheet" href="admin_style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="login-container">
        <form action="index.php" method="POST" class="login-form">
            <h2>MediVerse প্রফেশনাল প্যানেল</h2>
            <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <div class="form-group"><label>ইমেইল</label><input type="email" name="email" required></div>
            <div class="form-group"><label>পাসওয়ার্ড</label><input type="password" name="password" required></div>
            <button type="submit" class="btn auth-btn">লগ-ইন করুন</button>
            <p class="auth-switch">
                <a href="../doctor/register.php">ডাক্তার রেজিস্ট্রেশন</a> |
                <a href="../lab_technician/register.php">টেকনিশিয়ান রেজিস্ট্রেশন</a>
            </p>
        </form>
    </div>
</body>
</html>
