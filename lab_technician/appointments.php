<?php 
include_once('includes/header.php');

// Security check to ensure the user is a verified technician
if ($_SESSION['technician_status'] !== 'Verified') {
    echo "<div class='admin-main-content'><section class='admin-content'><div class='notice-box'><h3>আপনার প্রোফাইল ভেরিফাই করা হয়নি।</h3><p>সিস্টেম অ্যাডমিনের অ্যাপ্রুভালের জন্য অপেক্ষা করুন।</p></div></section></div>";
    include_once('includes/footer.php'); 
    exit();
}

// --- Get filter values from user ---
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : '';
$filter_date = isset($_GET['appointment_date']) ? $_GET['appointment_date'] : '';

// --- Build SQL Query to fetch Confirmed lab appointments ---
$sql = "
    SELECT 
        la.id, la.appointment_date, la.serial_number, la.status,
        u.full_name as patient_name,
        lt.test_name,
        h.name as hospital_name
    FROM lab_appointments la
    JOIN users u ON la.patient_id = u.id
    JOIN lab_tests lt ON la.test_id = lt.id
    JOIN lab_schedules ls ON la.schedule_id = ls.id
    JOIN hospital_branches hb ON ls.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE la.status IN ('Confirmed', 'Report_Ready')
";

// Add filters to the query
if ($filter_hospital_id) { $sql .= " AND h.id = $filter_hospital_id"; }
if ($filter_date) { $sql .= " AND la.appointment_date = '$filter_date'"; }
if ($search_query) { $sql .= " AND la.serial_number = '$search_query'"; }

$sql .= " ORDER BY la.appointment_date, la.serial_number ASC";
$appointments = $conn->query($sql);

// Fetch hospitals for the filter dropdown
$hospitals = $conn->query("SELECT id, name FROM hospitals WHERE status='Active' ORDER BY name ASC");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব অ্যাপয়েন্টমেন্ট তালিকা</h1>
        <p>কনফার্ম হওয়া অ্যাপয়েন্টমেন্ট খুঁজুন এবং রিপোর্ট আপলোড করুন।</p>
        
        <!-- Filter Bar -->
        <div class="filter-container">
            <form action="appointments.php" method="GET" class="filter-form">
                <div class="filter-item"><input type="number" name="search" placeholder="সিরিয়াল নম্বর..." value="<?= htmlspecialchars($search_query) ?>"></div>
                <div class="filter-item">
                    <select name="hospital_id">
                        <option value="">সকল হাসপাতাল</option>
                        <?php if($hospitals) { while($h = $hospitals->fetch_assoc()): ?>
                            <option value="<?= $h['id'] ?>" <?= ($filter_hospital_id == $h['id']) ? 'selected' : '' ?>><?= htmlspecialchars($h['name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <div class="filter-item"><input type="date" name="appointment_date" value="<?= htmlspecialchars($filter_date) ?>"></div>
                <div class="filter-item"><button type="submit" class="btn btn-filter">🔍 খুঁজুন</button></div>
            </form>
        </div>

        <!-- Appointments Table -->
        <div class="table-container">
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>হাসপাতাল</th><th>টেস্ট</th><th>তারিখ ও সিরিয়াল</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($appointments && $appointments->num_rows > 0): ?>
                        <?php while($app = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগী"><?= htmlspecialchars($app['patient_name']) ?></td>
                            <td data-label="হাসপাতাল"><?= htmlspecialchars($app['hospital_name']) ?></td>
                            <td data-label="টেস্ট"><?= htmlspecialchars($app['test_name']) ?></td>
                            <td data-label="তারিখ ও সিরিয়াল"><?= date("d M, Y", strtotime($app['appointment_date'])) ?> (S: <?= $app['serial_number'] ?>)</td>
                            <td data-label="স্ট্যাটাস">
                                <span class="status-badge status-<?= strtolower($app['status']) ?>"><?= $app['status'] ?></span>
                            </td>
                            <td data-label="অ্যাকশন">
                                <?php if ($app['status'] === 'Confirmed'): ?>
                                    <a href="upload_report.php?appointment_id=<?= $app['id'] ?>" class="btn-action btn-complete">রিপোর্ট আপলোড</a>
                                <?php else: // Report_Ready ?>
                                    <a href="../<?= $conn->query("SELECT report_file_path FROM lab_appointments WHERE id=".$app['id'])->fetch_assoc()['report_file_path'] ?>" target="_blank" class="btn-action btn-view">রিপোর্ট দেখুন</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">আপনার ফিল্টার অনুযায়ী কোনো কনফার্মড অ্যাপয়েন্টমেন্ট নেই।</td></tr>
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
