<?php
include_once('includes/header.php');
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) { /* ... */ }
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = '';

// Handle Add/Update Ambulance
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_ambulance'])) {
        $v_num = $_POST['vehicle_number'];
        $d_phone = $_POST['driver_phone'];
        $stmt = $conn->prepare("INSERT INTO ambulances (branch_id, vehicle_number, driver_phone, status) VALUES (?, ?, ?, 'Available')");
        $stmt->bind_param("iss", $branch_id, $v_num, $d_phone);
        if($stmt->execute()) { $success = "নতুন অ্যাম্বুলেন্স যোগ করা হয়েছে।"; }
        else { $error = "এই গাড়ির নম্বরটি ইতিমধ্যে বিদ্যমান।"; }
    }
}
// Handle Status Toggle
if (isset($_GET['id']) && isset($_GET['status'])) {
    $amb_id = (int)$_GET['id'];
    $status = $_GET['status'] === 'Available' ? 'Available' : 'On-Duty';
    $conn->query("UPDATE ambulances SET status = '$status' WHERE id = $amb_id AND branch_id = $branch_id");
    header("Location: ambulances.php"); exit();
}

// Fetch ambulances for this branch
$ambulances = $conn->query("SELECT * FROM ambulances WHERE branch_id = $branch_id");
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>অ্যাম্বুলেন্স ম্যানেজমেন্ট</h1>
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
        <div class="form-container">
            <h3>নতুন অ্যাম্বুলেন্স যোগ করুন</h3>
            <form action="ambulances.php" method="POST" class="data-form">
                <div class="form-row">
                    <div class="form-group"><label>গাড়ির নম্বর</label><input type="text" name="vehicle_number" required></div>
                    <div class="form-group"><label>ড্রাইভারের ফোন</label><input type="text" name="driver_phone" required></div>
                </div>
                <button type="submit" name="add_ambulance" class="btn btn-primary-action">যোগ করুন</button>
            </form>
        </div>
        <div class="table-container">
            <h3>আপনার শাখার অ্যাম্বুলেন্স তালিকা</h3>
            <table class="data-table">
                <thead><tr><th>গাড়ির নম্বর</th><th>ড্রাইভারের ফোন</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($ambulances && $ambulances->num_rows > 0): while($amb = $ambulances->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($amb['vehicle_number']) ?></td>
                        <td><?= htmlspecialchars($amb['driver_phone']) ?></td>
                        <td><span class="status-badge status-<?= strtolower($amb['status']) ?>"><?= $amb['status'] ?></span></td>
                        <td>
                            <?php if ($amb['status'] === 'Available'): ?>
                                <a href="?id=<?= $amb['id'] ?>&status=On-Duty" class="btn-action btn-deactivate">Mark On-Duty</a>
                            <?php else: ?>
                                <a href="?id=<?= $amb['id'] ?>&status=Available" class="btn-action btn-activate">Mark Available</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="4">কোনো অ্যাম্বুলেন্স যোগ করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
