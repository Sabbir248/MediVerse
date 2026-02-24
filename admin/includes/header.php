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
    <link rel="stylesheet" href="../admin/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../js/admin.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header class="admin-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="admin-header-container">
            
            <button class="mobile-menu-toggle" aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <a href="dashboard.php" class="logo">
                <img src="../logo.svg" alt="MediVerse Logo">
            </a>
            
            <?php if ($_SESSION['admin_user_role'] === 'SuperHospitalAdmin'): ?>
            <?php
            // Get all branches of this hospital
            $admin_branch_id = $_SESSION['admin_branch_id'] ?? 0;
            $hdr_stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
            $hdr_stmt->bind_param("i", $admin_branch_id);
            $hdr_stmt->execute();
            $hospital_id = $hdr_stmt->get_result()->fetch_assoc()['hospital_id'] ?? 0;
            $hdr_stmt->close();
            $br_stmt = $conn->prepare("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = ? AND status = 'Active' ORDER BY branch_name");
            $br_stmt->bind_param("i", $hospital_id);
            $br_stmt->execute();
            $all_branches = $br_stmt->get_result();
            $current_branch_id = $_SESSION['admin_current_branch_id'] ?? $admin_branch_id;
            ?>
            <div class="branch-switcher" style="margin-left: 20px;">
                <select id="branchSelector" onchange="switchBranch(this.value)" style="padding: 8px 12px; border-radius: 5px; border: 1px solid #fff; background: rgba(255,255,255,0.2); color: #fff; font-size: 14px;">
                    <?php if ($all_branches && $all_branches->num_rows > 0): ?>
                        <?php while($branch = $all_branches->fetch_assoc()): ?>
                            <option value="<?= $branch['id'] ?>" <?= ($current_branch_id == $branch['id']) ? 'selected' : '' ?> style="color: #333;">
                                <?= htmlspecialchars($branch['branch_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>
            <script>
            function switchBranch(branchId) {
                if (branchId) {
                    window.location.href = 'switch_branch.php?branch_id=' + branchId + '&redirect=' + encodeURIComponent(window.location.pathname.split('/').pop());
                }
            }
            </script>
            <?php endif; ?>
            
            <div class="header-actions admin-actions">
                
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: #2980b9;" onclick="toggleProfileDropdown(this)">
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
<?php
// --- LICENSE EXPIRY WARNING BANNER ---
$license_warning_days = null;
$license_expiry_display = null;
if (in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    $admin_branch_id_for_license = $_SESSION['admin_branch_id'] ?? 0;
    if ($admin_branch_id_for_license) {
        $lic_stmt = $conn->prepare("
            SELECT h.license_expiry_date, DATEDIFF(h.license_expiry_date, CURDATE()) AS days_remaining
            FROM hospital_branches hb
            JOIN hospitals h ON hb.hospital_id = h.id
            WHERE hb.id = ?
            LIMIT 1
        ");
        $lic_stmt->bind_param("i", $admin_branch_id_for_license);
        $lic_stmt->execute();
        $lic_result = $lic_stmt->get_result()->fetch_assoc();
        if ($lic_result && $lic_result['license_expiry_date']) {
            $license_warning_days = (int)$lic_result['days_remaining'];
            $license_expiry_display = date("d M, Y", strtotime($lic_result['license_expiry_date']));
        }
    }
}
if ($license_warning_days !== null && $license_warning_days <= 30):
    $banner_color = $license_warning_days <= 5 ? '#e74c3c' : ($license_warning_days <= 15 ? '#e67e22' : '#f39c12');
?>
<div style="background: <?= $banner_color ?>; color: white; padding: 12px 20px; text-align: center; font-weight: 600; font-size: 14px; position: relative; z-index: 999;">
    <i class="fas fa-exclamation-triangle"></i>
    ⚠️ আপনার হাসপাতালের লাইসেন্স <?= $license_warning_days > 0 ? $license_warning_days . ' দিনের মধ্যে' : 'আজই' ?> মেয়াদ উত্তীর্ণ হবে (<?= $license_expiry_display ?>)। 
    লাইসেন্স নবায়নের জন্য সিস্টেম অ্যাডমিনের সাথে যোগাযোগ করুন।
</div>
<?php endif; ?>
    <div class="admin-body-container">
