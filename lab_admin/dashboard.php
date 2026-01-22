<?php 
include_once('includes/header.php');

// Security check and get branch_id from session
if (!isset($_SESSION['admin_branch_id']) || empty($_SESSION['admin_branch_id'])) {
    echo "<div class='admin-main-content'><p class='admin-content error-msg'>You are not assigned to any branch. Please contact the System Admin.</p></div>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_branch_id'];

// --- FINAL & CORRECTED QUERIES ---

// 1. Total Pending Appointments for this branch
$pending_q = $conn->query(
    "SELECT COUNT(la.id) AS count 
     FROM lab_appointments la
     JOIN lab_schedules ls ON la.schedule_id = ls.id
     WHERE ls.branch_id = $branch_id AND la.status = 'Pending'"
);
$total_pending = $pending_q->fetch_assoc()['count'];

// 2. Total Confirmed Appointments for today in this branch
$confirmed_q = $conn->query(
    "SELECT COUNT(la.id) AS count 
     FROM lab_appointments la
     JOIN lab_schedules ls ON la.schedule_id = ls.id
     WHERE ls.branch_id = $branch_id AND la.status = 'Confirmed' AND la.appointment_date = CURDATE()"
);
$total_confirmed_today = $confirmed_q->fetch_assoc()['count'];

// 3. Total Completed Reports for today in this branch
$completed_q = $conn->query(
    "SELECT COUNT(la.id) AS count 
     FROM lab_appointments la
     JOIN lab_schedules ls ON la.schedule_id = ls.id
     WHERE ls.branch_id = $branch_id AND la.status = 'Report_Ready' AND DATE(la.updated_at) = CURDATE()"
);
$total_completed_today = $completed_q->fetch_assoc()['count'];
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব ড্যাশবোর্ড</h1>
        <p>আপনার ল্যাবের অ্যাপয়েন্টমেন্ট এবং কার্যক্রমের একটি সংক্ষিপ্ত বিবরণ।</p>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h4 style="color:#f39c12;">পেন্ডিং আবেদন</h4>
                <p><?= $total_pending ?></p>
            </div>
            <div class="stat-card">
                <h4 style="color:#2980b9;">আজকের কনফার্মড</h4>
                <p><?= $total_confirmed_today ?></p>
            </div>
            <div class="stat-card">
                <h4 style="color:#27ae60;">আজ রিপোর্ট তৈরি</h4>
                <p><?= $total_completed_today ?></p>
            </div>
        </div>

        <div class="table-container">
            <h3>সাম্প্রতিক কার্যক্রম</h3>
            <p>ভবিষ্যতে এখানে নতুন আবেদন, রিপোর্ট আপলোড ইত্যাদির একটি লাইভ ফিড দেখানো যেতে পারে।</p>
        </div>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
