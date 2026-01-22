<?php 
include_once('includes/header.php');
$doctor_id = $_SESSION['doctor_id'];

// --- Fetch Hospitals where this doctor has a schedule ---
$hospitals_result = $conn->query(
    "SELECT DISTINCT h.id, h.name 
     FROM hospitals h
     JOIN hospital_branches hb ON h.id = hb.hospital_id
     JOIN doctor_schedules ds ON hb.id = ds.branch_id
     WHERE ds.doctor_id = $doctor_id AND hb.status = 'Active' AND h.status = 'Active'
     ORDER BY h.name"
);

// --- Get filter values from user ---
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : '';
$filter_date = isset($_GET['appointment_date']) ? $_GET['appointment_date'] : '';

// --- Build SQL Query based on filters ---
$sql_appointments = "
    SELECT 
        a.id AS appointment_id, a.appointment_date, a.serial_number, a.status,
        p.id AS patient_id, p.full_name AS patient_name, p.profile_image,
        hb.branch_name
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    WHERE ds.doctor_id = ?
";
$params = [$doctor_id];
$types = "i";

if (!empty($filter_hospital_id)) {
    $sql_appointments .= " AND hb.hospital_id = ?";
    $params[] = $filter_hospital_id;
    $types .= "i";
}
if (!empty($filter_date)) {
    $sql_appointments .= " AND a.appointment_date = ?";
    $params[] = $filter_date;
    $types .= "s";
}

$sql_appointments .= " ORDER BY a.appointment_date, a.serial_number ASC";

$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->bind_param($types, ...$params);
$stmt_appointments->execute();
$appointments_result = $stmt_appointments->get_result();

// Separate appointments into 'Scheduled' and 'Completed'
$scheduled_appointments = [];
$completed_appointments = [];
while ($app = $appointments_result->fetch_assoc()) {
    if ($app['status'] === 'Scheduled') {
        $scheduled_appointments[] = $app;
    } elseif ($app['status'] === 'Completed') {
        // For completed, also check if a prescription exists
        $app['has_prescription'] = $conn->query("SELECT id FROM prescriptions WHERE appointment_id = " . $app['appointment_id'])->num_rows > 0;
        $completed_appointments[] = $app;
    }
}
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>অ্যাপয়েন্টমেন্ট ম্যানেজমেন্ট</h1>
        <p>হাসপাতাল এবং তারিখ অনুযায়ী আপনার অ্যাপয়েন্টমেন্টের তালিকা দেখুন।</p>
        
        <!-- NEW: Advanced Filter Section -->
        <div class="filter-container">
            <form action="appointments.php" method="GET" class="filter-form">
                <div class="filter-item">
                    <label>হাসপাতাল</label>
                    <select name="hospital_id">
                        <option value="">সকল হাসপাতাল</option>
                        <?php if($hospitals_result) { while($h = $hospitals_result->fetch_assoc()): ?>
                            <option value="<?= $h['id'] ?>" <?= ($filter_hospital_id == $h['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($h['name']) ?>
                            </option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <div class="filter-item">
                    <label>তারিখ</label>
                    <input type="date" name="appointment_date" value="<?= htmlspecialchars($filter_date) ?>">
                </div>
                <div class="filter-item" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-filter">🔍 খুঁজুন</button>
                </div>
            </form>
        </div>

        <!-- Upcoming Appointments Table -->
        <div class="table-container">
            <h3>আসন্ন অ্যাপয়েন্টমেন্টসমূহ</h3>
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>শাখা</th><th>সিরিয়াল</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php if(!empty($scheduled_appointments)): ?>
                    <?php foreach($scheduled_appointments as $app): ?>
                    <tr>
                        <td data-label="রোগী"><a href="patient_history.php?id=<?= $app['patient_id'] ?>" class="patient-cell" target="_blank"><div class="patient-avatar"><?php if (!empty($app['profile_image']) && file_exists('../' . $app['profile_image'])): ?><img src="../<?= htmlspecialchars($app['profile_image']) ?>" alt="Photo"><?php else: ?><span class="initial"><?= mb_substr($app['patient_name'], 0, 1) ?></span><?php endif; ?></div><?= htmlspecialchars($app['patient_name']) ?></a></td>
                        <td data-label="শাখা"><?= htmlspecialchars($app['branch_name']) ?></td>
                        <td data-label="সিরিয়াল"><?= htmlspecialchars($app['serial_number']) ?></td>
                        <td data-label="অ্যাকশন"><a href="update_appointment_status.php?id=<?= $app['appointment_id'] ?>&status=Completed" class="btn-action btn-complete" onclick="return confirm('সম্পন্ন হিসেবে চিহ্নিত করতে চান?')">Mark Completed</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4">আপনার ফিল্টার অনুযায়ী কোনো আসন্ন অ্যাপয়েন্টমেন্ট নেই।</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Prescription Writing Table -->
        <div class="table-container" style="margin-top: 40px;">
            <h3>প্রেসক্রিপশন তৈরি করুন (সম্পন্ন হওয়া)</h3>
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>শাখা</th><th>প্রেসক্রিপশন</th></tr></thead>
                <tbody>
                <?php if(!empty($completed_appointments)): ?>
                    <?php foreach($completed_appointments as $app): ?>
                    <tr>
                        <td data-label="রোগী"><a href="patient_history.php?id=<?= $app['patient_id'] ?>" class="patient-cell" target="_blank"><div class="patient-avatar"><?php if (!empty($app['profile_image']) && file_exists('../' . $app['profile_image'])): ?><img src="../<?= htmlspecialchars($app['profile_image']) ?>" alt="Photo"><?php else: ?><span class="initial"><?= mb_substr($app['patient_name'], 0, 1) ?></span><?php endif; ?></div><?= htmlspecialchars($app['patient_name']) ?></a></td>
                        <td data-label="শাখা"><?= htmlspecialchars($app['branch_name']) ?></td>
                        <td data-label="প্রেসক্রিপশন">
                            <?php if ($app['has_prescription']): ?>
                                <a href="../view_prescription.php?id=<?php echo $conn->query('SELECT id FROM prescriptions WHERE appointment_id = '.$app['appointment_id'])->fetch_assoc()['id']; ?>" target="_blank" class="btn-action" style="background-color: #27ae60;">দেখুন</a>
                            <?php else: ?>
                                <a href="create_prescription.php?appointment_id=<?= $app['appointment_id'] ?>" class="btn-action" style="background-color: var(--admin-primary);">তৈরি করুন</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3">আপনার ফিল্টার অনুযায়ী কোনো সম্পন্ন হওয়া অ্যাপয়েন্টমেন্ট নেই।</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
