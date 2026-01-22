<?php
include_once('includes/header.php');

// Security Check & Role-based Logic
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}

$role = $_SESSION['admin_user_role'];
$branch_id = $_SESSION['admin_branch_id'];

// Find the hospital ID for the logged-in admin
$hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = $branch_id");
$hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];

// --- Build SQL Query Dynamically ---
$sql = "
    SELECT ab.id, ab.patient_name, ab.status, ab.updated_at, hb.branch_name
    FROM ambulance_bookings ab
    JOIN hospital_branches hb ON ab.branch_id = hb.id
";

$where_clauses = ["ab.status IN ('Completed', 'Cancelled')"];

if ($role === 'SuperHospitalAdmin') {
    // Super Admin can see all branches of their hospital and can filter
    $where_clauses[] = "hb.hospital_id = $hospital_id";
    $filter_branch_id = $_GET['filter_branch_id'] ?? '';
    if (!empty($filter_branch_id)) {
        $where_clauses[] = "ab.branch_id = " . (int)$filter_branch_id;
    }
} else { // SubHospitalAdmin
    // Sub Admin is restricted to only their own branch
    $where_clauses[] = "ab.branch_id = $branch_id";
}

$sql .= " WHERE " . implode(' AND ', $where_clauses) . " ORDER BY ab.updated_at DESC";
$history = $conn->query($sql);

// Fetch branches of this hospital for the filter dropdown (only for SuperAdmin)
$branches_for_filter = null;
if ($role === 'SuperHospitalAdmin') {
    $branches_for_filter = $conn->query("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = $hospital_id AND status = 'Active'");
}
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>অ্যাম্বুলেন্স বুকিং ইতিহাস</h1>
        <p>আপনার হাসপাতালের সম্পন্ন হওয়া এবং বাতিল হওয়া অ্যাম্বুলেন্স রিকুয়েস্টের তালিকা।</p>
        
        <!-- Filter Section - ONLY for SuperHospitalAdmin -->
        <?php if ($role === 'SuperHospitalAdmin'): ?>
        <div class="filter-container">
            <form action="ambulance_history.php" method="GET" class="filter-form" style="grid-template-columns: 2fr 1fr;">
                <div class="filter-item">
                    <select name="filter_branch_id">
                        <option value="">সকল শাখা</option>
                        <?php if($branches_for_filter): while($br = $branches_for_filter->fetch_assoc()): ?>
                            <option value="<?= $br['id'] ?>" <?= ($filter_branch_id == $br['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($br['branch_name']) ?>
                            </option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="filter-item"><button type="submit" class="btn btn-filter">🔍 ফিল্টার</button></div>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>রোগীর নাম</th>
                        <!-- NEW Column for Branch Name -->
                        <?php if ($role === 'SuperHospitalAdmin'): ?><th>শাখা</th><?php endif; ?>
                        <th>চূড়ান্ত স্ট্যাটাস</th>
                        <th>শেষ আপডেটের তারিখ</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($history && $history->num_rows > 0): ?>
                        <?php while($item = $history->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগী"><?= htmlspecialchars($item['patient_name']) ?></td>
                            <?php if ($role === 'SuperHospitalAdmin'): ?><td data-label="শাখা"><?= htmlspecialchars($item['branch_name']) ?></td><?php endif; ?>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($item['status']) ?>"><?= $item['status'] ?></span></td>
                            <td data-label="তারিখ"><?= date("d M, Y, h:i A", strtotime($item['updated_at'])) ?></td>
                            <td data-label="অ্যাকশন"><a href="view_ambulance_booking.php?id=<?= $item['id'] ?>" class="btn-action btn-view">View Details</a></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="<?= ($role === 'SuperHospitalAdmin') ? '5' : '4' ?>">কোনো বুকিং-এর ইতিহাস পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
