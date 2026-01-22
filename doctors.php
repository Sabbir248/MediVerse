<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$hospitals = $conn->query("SELECT DISTINCT h.id, h.name FROM hospitals h JOIN hospital_branches hb ON h.id = hb.hospital_id WHERE hb.status = 'Active' AND h.status = 'Active' ORDER BY h.name ASC");
$specializations = $conn->query("SELECT id, name_en, name_bn FROM specializations ORDER BY name_en");

// --- FINAL SQL: Joins only with schedules in 'Active' branches of 'Active' hospitals ---
$sql = "
    SELECT 
        d.id AS doctor_id, u.full_name, s.name_bn AS specialization_bn,
        (SELECT h.name FROM hospitals h JOIN hospital_branches hb ON h.id=hb.hospital_id JOIN doctor_schedules ds ON hb.id=ds.branch_id WHERE ds.doctor_id = d.id AND hb.status = 'Active' AND h.status = 'Active' LIMIT 1) as hospital_name,
        AVG(r.rating) AS avg_rating, COUNT(DISTINCT r.id) AS total_reviews,
        GROUP_CONCAT(DISTINCT ds.day_of_week) AS schedule_days
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id
    LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
";

// Base conditions: Doctor must be verified AND have a schedule in an Active branch of an Active hospital.
$where_clauses = [
    "d.is_verified = 'Verified'",
    "d.id IN (
        SELECT ds.doctor_id FROM doctor_schedules ds 
        JOIN hospital_branches hb ON ds.branch_id = hb.id 
        JOIN hospitals h ON hb.hospital_id = h.id 
        WHERE hb.status = 'Active' AND h.status = 'Active'
    )"
];
if (!empty($_GET['hospital_id'])) {
    $hospital_id = (int)$_GET['hospital_id'];
    $where_clauses[] = "d.id IN (SELECT ds.doctor_id FROM doctor_schedules ds JOIN hospital_branches hb ON ds.branch_id = hb.id WHERE hb.hospital_id = $hospital_id AND hb.status = 'Active')";
}
if (!empty($_GET['spec_id'])) { /* ... */ }
if (!empty($_GET['search'])) { /* ... */ }

$sql .= " WHERE " . implode(' AND ', $where_clauses);
$sql .= " GROUP BY d.id ORDER BY avg_rating DESC, u.full_name ASC";
$doctors_result = $conn->query($sql);
?>

<head>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style> .select2-container{width:100%!important;} .select2-container--default .select2-selection--single{height:45px!important;border:1px solid #dcdfe6!important;border-radius:8px!important;padding:8px 12px;} .select2-container--default .select2-selection--single .select2-selection__arrow{height:43px!important;} </style>
</head>
<main>
    <section class="page-header"><div class="container"><h1>সেরা ডাক্তারদের খুঁজুন</h1><p>আপনার প্রয়োজন অনুযায়ী বিশেষজ্ঞ এবং ভেরিফাইড ডাক্তারদের সাথে পরামর্শ করুন।</p></div></section>
    <section class="filter-section">
        <div class="container">
            <form action="doctors.php" method="GET" class="filter-form">
                <div class="filter-item"><input type="text" name="search" placeholder="ডাক্তারের নাম" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"></div>
                <div class="filter-item">
                    <select name="hospital_id" id="hospital_select" style="width: 100%;"><option value=""></option><?php if($hospitals) { $hospitals->data_seek(0); while($h = $hospitals->fetch_assoc()): ?><option value="<?= $h['id'] ?>" <?= (($_GET['hospital_id'] ?? '') == $h['id']) ? 'selected' : '' ?>><?= htmlspecialchars($h['name']) ?></option><?php endwhile; } ?></select>
                </div>
                <div class="filter-item">
                    <select name="spec_id" id="specialization_select" style="width: 100%;"><option value=""></option><?php if($specializations) { $specializations->data_seek(0); while($spec = $specializations->fetch_assoc()): ?><option value="<?= $spec['id'] ?>" <?= (($_GET['spec_id'] ?? '') == $spec['id']) ? 'selected' : '' ?>><?= htmlspecialchars($spec['name_bn']) ?> (<?= htmlspecialchars($spec['name_en']) ?>)</option><?php endwhile; } ?></select>
                </div>
                <div class="filter-item"><button type="submit" class="btn">ডাক্তার খুঁজুন</button></div>
            </form>
        </div>
    </section>
    <section class="doctors-list-section">
        <div class="container">
            <div class="doctor-grid">
                <?php if ($doctors_result && $doctors_result->num_rows > 0): ?>
                    <?php while ($doctor = $doctors_result->fetch_assoc()): ?>
                        <div class="doctor-card">
                            <div class="doctor-photo"><img src="https://i.ibb.co/L1b1sDS/default-doctor-avatar.png" alt="<?= htmlspecialchars($doctor['full_name']) ?>"></div>
                            <div class="doctor-info">
                                <div class="doctor-rating">⭐ <?= $doctor['avg_rating'] ? number_format($doctor['avg_rating'], 1) : 'N/A' ?><span>(<?= $doctor['total_reviews'] ?>)</span></div>
                                <h3 class="doctor-name"><?= htmlspecialchars($doctor['full_name']) ?></h3>
                                <p class="doctor-spec"><?= htmlspecialchars($doctor['specialization_bn']) ?></p>
                                <p class="doctor-hospital">🏥 <?= htmlspecialchars($doctor['hospital_name'] ?? 'Chamber / Online') ?></p>
                                <?php if (!empty($doctor['schedule_days'])): ?>
                                    <div class="doctor-schedule-summary">
                                        <?php $days = explode(',', $doctor['schedule_days']); foreach($days as $day): ?><span class="day-badge"><?= substr($day, 0, 3) ?></span><?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="doctor-card-footer"><a href="doctor_profile.php?id=<?= $doctor['doctor_id'] ?>" class="btn-profile">প্রোফাইল দেখুন</a></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-results"><p>আপনার ফিল্টার অনুযায়ী কোনো ভেরিফাইড ডাক্তার খুঁজে পাওয়া যায়নি।</p></div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>$(document).ready(function(){ $('#hospital_select').select2({placeholder:"হাসপাতাল খুঁজুন",allowClear:true}); $('#specialization_select').select2({placeholder:"বিশেষত্ব খুঁজুন",allowClear:true}); });</script>
<?php $conn->close(); include_once('includes/footer.php'); ?>
