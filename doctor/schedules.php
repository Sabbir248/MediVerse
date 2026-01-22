<?php 
include_once('includes/header.php'); // Includes db_config and security checks
$doctor_id = $_SESSION['doctor_id'];

// --- Fetch ALL schedules for THIS specific doctor ---
$sql_schedules = "
    SELECT 
        ds.day_of_week,
        TIME_FORMAT(ds.start_time, '%h:%i %p') AS start_time,
        TIME_FORMAT(ds.end_time, '%h:%i %p') AS end_time,
        ds.consultation_fee,
        h.name as hospital_name,
        hb.branch_name
    FROM doctor_schedules ds
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE ds.doctor_id = ?
    ORDER BY FIELD(ds.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), ds.start_time
";
$stmt = $conn->prepare($sql_schedules);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$schedules = $stmt->get_result();
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>আমার শিডিউল</h1>
        <p>এখানে বিভিন্ন হাসপাতালে আপনার সকল চেম্বারের সময়সূচী দেখানো হচ্ছে।</p>
        
        <div class="table-container">
             <table class="data-table">
                <thead>
                    <tr>
                        <th>হাসপাতাল (শাখা)</th>
                        <th>বার</th>
                        <th>সময়</th>
                        <th>ফি (৳)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($schedules && $schedules->num_rows > 0): ?>
                        <?php while($sch = $schedules->fetch_assoc()): ?>
                        <tr>
                            <td data-label="হাসপাতাল"><?= htmlspecialchars($sch['hospital_name'] . ' (' . $sch['branch_name'] . ')') ?></td>
                            <td data-label="বার"><?= htmlspecialchars($sch['day_of_week']) ?></td>
                            <td data-label="সময়"><?= htmlspecialchars($sch['start_time']) ?> - <?= htmlspecialchars($sch['end_time']) ?></td>
                            <td data-label="ফি"><?= htmlspecialchars($sch['consultation_fee']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">আপনার কোনো শিডিউল এখনো যোগ করা হয়নি। অনুগ্রহ করে আপনার হাসপাতাল অ্যাডমিনের সাথে যোগাযোগ করুন।</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>

<?php 
$stmt->close();
$conn->close();
include_once('includes/footer.php'); 
?>
