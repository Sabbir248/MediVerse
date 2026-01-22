<?php
include_once('includes/header.php'); // Includes db_config and security checks

// Validate Patient ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='admin-content'>Invalid Patient ID.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}
$patient_id = (int)$_GET['id'];

// --- Fetch Patient's Name ---
$patient_name_stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
$patient_name_stmt->bind_param("i", $patient_id);
$patient_name_stmt->execute();
$patient_name_result = $patient_name_stmt->get_result();
if ($patient_name_result->num_rows === 0) {
    echo "<p class='admin-content'>Patient not found.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}
$patient_name = $patient_name_result->fetch_assoc()['full_name'];
$patient_name_stmt->close();


// --- Query 1: Fetch ALL Appointments and check for associated Prescriptions ---
$sql_appointments = "
    SELECT
        a.appointment_date,
        p.id AS prescription_id,
        COALESCE(u.full_name, 'Unknown Doctor') AS doctor_name,
        COALESCE(s.name_bn, 'N/A') AS specialization
    FROM
        appointments a
    LEFT JOIN
        prescriptions p ON a.id = p.appointment_id
    LEFT JOIN
        doctor_schedules ds ON a.doctor_schedule_id = ds.id
    LEFT JOIN
        doctors d ON ds.doctor_id = d.id
    LEFT JOIN
        users u ON d.user_id = u.id
    LEFT JOIN
        specializations s ON d.specialization_id = s.id
    WHERE
        a.patient_id = ?
    ORDER BY
        a.appointment_date DESC
";
$stmt_app = $conn->prepare($sql_appointments);
$stmt_app->bind_param("i", $patient_id);
$stmt_app->execute();
$appointments_with_prescriptions = $stmt_app->get_result();


// --- Query 2: Fetch ALL Uploaded Medical Records for this patient ---
$sql_records = "SELECT record_type, file_path, record_date FROM medical_records WHERE patient_id = ? ORDER BY record_date DESC";
$records_stmt = $conn->prepare($sql_records);
$records_stmt->bind_param("i", $patient_id);
$records_stmt->execute();
$records = $records_stmt->get_result();
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>মেডিকেল হিস্ট্রি: <?= htmlspecialchars($patient_name) ?></h1>
        
        <!-- Section for Digital Prescriptions -->
        <div class="table-container">
            <h3>অ্যাপয়েন্টমেন্টের ইতিহাস এবং প্রেসক্রিপশন</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>তারিখ</th>
                        <th>ডাক্তারের নাম (বিশেষত্ব)</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($appointments_with_prescriptions && $appointments_with_prescriptions->num_rows > 0): ?>
                        <?php while($item = $appointments_with_prescriptions->fetch_assoc()): ?>
                            <tr>
                                <td data-label="তারিখ"><?= date("d M, Y", strtotime($item['appointment_date'])) ?></td>
                                <td data-label="ডাক্তার">
                                    <strong><?= htmlspecialchars($item['doctor_name']) ?></strong>
                                    <small><?= htmlspecialchars($item['specialization']) ?></small>
                                </td>
                                <td data-label="অ্যাকশন">
                                    <?php if (!empty($item['prescription_id'])): ?>
                                        <a href="../view_prescription.php?id=<?= $item['prescription_id'] ?>" target="_blank" class="btn-action btn-view">দেখুন</a>
                                    <?php else: ?>
                                        <span class="status-text">প্রেসক্রিপশন নেই</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3">এই রোগীর কোনো অ্যাপয়েন্টমেন্টের ইতিহাস পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Section for Uploaded Records -->
        <div class="table-container" style="margin-top: 40px;">
            <h3>রোগীর আপলোডকৃত রেকর্ডস</h3>
             <table class="data-table">
                <thead>
                    <tr><th>রেকর্ডের ধরন</th><th>তারিখ</th><th>অ্যাকশন</th></tr>
                </thead>
                <tbody>
                    <?php if($records && $records->num_rows > 0): ?>
                        <?php while($rec = $records->fetch_assoc()): ?>
                            <tr>
                                <td data-label="রেকর্ডের ধরন"><?= htmlspecialchars($rec['record_type']) ?></td>
                                <td data-label="তারিখ"><?= date("d M, Y", strtotime($rec['record_date'])) ?></td>
                                               <td data-label="অ্যাকশন">
                    <!-- এই লাইনে 'btn-download' ক্লাসটি যোগ করা হয়েছে -->
                    <a href="../<?= htmlspecialchars($rec['file_path']) ?>" target="_blank" class="btn-action btn-download">ডাউনলোড/দেখুন</a>
                </td>

                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3">রোগী কোনো রেকর্ড আপলোড করেননি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>

<?php 
if($stmt_app) $stmt_app->close();
if($records_stmt) $records_stmt->close();
$conn->close(); 
include_once('includes/footer.php'); 
?>
