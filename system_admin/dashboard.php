<?php 
include_once('includes/header.php'); // Security check is here

// --- Fetch Platform-Wide Statistics ---
$total_patients = $conn->query("SELECT COUNT(id) AS count FROM users WHERE role = 'Patient'")->fetch_assoc()['count'];
$total_doctors = $conn->query("SELECT COUNT(id) AS count FROM users WHERE role = 'Doctor'")->fetch_assoc()['count'];
$total_hospitals = $conn->query("SELECT COUNT(id) AS count FROM hospitals")->fetch_assoc()['count'];
$total_appointments = $conn->query("SELECT COUNT(id) AS count FROM appointments")->fetch_assoc()['count'];

?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>সিস্টেম ওভারভিউ</h1>
        <p>সম্পূর্ণ MediVerse প্ল্যাটফর্মের রিয়েল-টাইম পরিসংখ্যান।</p>
        
        <!-- Platform Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h4>মোট নিবন্ধিত রোগী</h4>
                <p><?= $total_patients ?></p>
            </div>
            <div class="stat-card">
                <h4>মোট নিবন্ধিত ডাক্তার</h4>
                <p><?= $total_doctors ?></p>
            </div>
            <div class="stat-card">
                <h4>মোট হাসপাতাল</h4>
                <p><?= $total_hospitals ?></p>
            </div>
             <div class="stat-card">
                <h4>মোট অ্যাপয়েন্টমেন্ট</h4>
                <p><?= $total_appointments ?></p>
            </div>
        </div>

        <div class="table-container">
            <h3>সাম্প্রতিক কার্যক্রম (Future Implementation)</h3>
            <p>এখানে সাম্প্রতিক রেজিস্ট্রেশন, নতুন অ্যাপয়েন্টমেন্ট ইত্যাদির লগ দেখানো যেতে পারে।</p>
        </div>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
