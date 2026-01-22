<?php 
include_once('includes/header.php');

$role = $_SESSION['admin_user_role'];
$branch_id = $_SESSION['admin_branch_id'] ?? null;
$user_id = $_SESSION['admin_user_id'];

// --- THIS IS THE KEY FIX: Different Queries for Different Roles ---

$total_beds = 0;
$total_doctors = 0;
$total_requests = 0;

if ($role === 'SuperHospitalAdmin' || $role === 'SubHospitalAdmin') {
    // These admins see stats for THEIR specific branch
    if ($branch_id) {
        // Find hospital_id for this branch
        $hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = $branch_id");
        $hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];

        // 1. Total beds in the admin's specific branch
        $total_beds_q = $conn->query("SELECT COUNT(id) AS count FROM beds WHERE branch_id = $branch_id");
        $total_beds = $total_beds_q->fetch_assoc()['count'];

        // 2. Total doctors active in the entire hospital
        $total_doctors_q = $conn->query("SELECT COUNT(DISTINCT doctor_id) AS count FROM hospital_doctor_assoc WHERE hospital_id = $hospital_id AND status = 'Active'");
        $total_doctors = $total_doctors_q->fetch_assoc()['count'];

        // 3. Total pending bed requests for this branch
        $total_requests_q = $conn->query("SELECT COUNT(id) AS count FROM bed_bookings WHERE branch_id = $branch_id AND status = 'Pending'");
        $total_requests = $total_requests_q->fetch_assoc()['count'];
    }
}
// You can add logic for other roles here if needed in the future

?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ড্যাশবোর্ড</h1>
        <p>আপনার শাখার গুরুত্বপূর্ণ তথ্যের ওভারভিউ।</p>
        
        <?php if (!$branch_id && in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])): ?>
            <div class="error-msg">
                আপনাকে এখনও কোনো শাখার দায়িত্বে নিয়োগ দেওয়া হয়নি। অনুগ্রহ করে সিস্টেম অ্যাডমিনের সাথে যোগাযোগ করুন।
            </div>
        <?php else: ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>মোট বেড (আপনার শাখায়)</h4>
                    <p><?= $total_beds ?></p>
                </div>
                <div class="stat-card">
                    <h4>মোট ডাক্তার (আপনার হাসপাতালে)</h4>
                    <p><?= $total_doctors ?></p>
                </div>
                <div class="stat-card">
                    <h4>পেন্ডিং বেড রিকুয়েস্ট</h4>
                    <p><?= $total_requests ?></p>
                </div>
            </div>

            <div class="table-container">
                <h3>সাম্প্রতিক কার্যক্রম</h3>
                <p>ভবিষ্যতে এখানে সাম্প্রতিক অ্যাপয়েন্টমেন্ট, নতুন স্টাফ বা অন্যান্য কার্যক্রমের একটি সংক্ষিপ্ত তালিকা দেখানো যেতে পারে।</p>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
