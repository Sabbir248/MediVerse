
 <?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// Fetch districts for the filter dropdown
$districts = $conn->query("SELECT * FROM districts ORDER BY name");
$filter_district_id = $_GET['district_id'] ?? '';

// --- FINAL & CORRECTED QUERY ---
// This query correctly fetches branches that have available ambulances and allows filtering by district.
$sql = "
    SELECT DISTINCT 
        hb.id, 
        h.name as hospital_name, 
        hb.branch_name, 
        hb.address,
        -- Subquery to count available ambulances for this specific branch
        (SELECT COUNT(*) FROM ambulances WHERE branch_id = hb.id AND status = 'Available') as available_ambulances
    FROM hospital_branches hb
    JOIN hospitals h ON hb.hospital_id = h.id
    -- We join with upazilas and districts to get the location info for filtering
    JOIN upazilas u ON hb.upazila_id = u.id
    JOIN districts d ON u.district_id = d.id
    -- This EXISTS clause is more efficient. It checks if at least one ambulance is available for the branch.
    WHERE 
        h.status = 'Active' 
        AND hb.status = 'Active' 
        AND EXISTS (SELECT 1 FROM ambulances WHERE branch_id = hb.id AND status = 'Available')
";

// Add district filter if selected by the user
if (!empty($filter_district_id)) {
    $sql .= " AND d.id = " . (int)$filter_district_id;
}

$sql .= " ORDER BY h.name, hb.branch_name";
$branches_with_ambulances = $conn->query($sql);

if (!$branches_with_ambulances) {
    die("SQL Error: " . $conn->error);
}
?>

<head>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style> /* ... Your Select2 Styles ... */ 
        /* Your Select2 styles here */
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single { height: 45px !important; border: 1px solid #dcdfe6 !important; border-radius: 8px !important; padding: 8px 12px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 43px !important; }
    </style>
</head>
<main>
    <section class="page-header"><div class="container"><h1>অ্যাম্বুলেন্স বুকিং</h1><p>আপনার নিকটস্থ হাসপাতাল থেকে জরুরি অ্যাম্বুলেন্স সেবা বুক করুন।</p></div></section>
    
    <section class="filter-section">
        <div class="container">
            <form action="ambulances.php" method="GET" class="filter-form" style="max-width: 600px; margin: auto; grid-template-columns: 2fr 1fr;">
                <div class="filter-item">
                    <select name="district_id" id="district_select">
                        <option value="">-- সকল জেলা --</option>
                        <?php if($districts) { while($dist = $districts->fetch_assoc()): ?>
                        <option value="<?= $dist['id'] ?>" <?= $filter_district_id == $dist['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dist['name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <div class="filter-item"><button type="submit" class="btn btn-filter">🔍 খুঁজুন</button></div>
            </form>
        </div>
    </section>

    <div class="table-container" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
        <table class="data-table">
            <thead><tr><th>হাসপাতাল</th><th>শাখা (ঠিকানা)</th><th>উপলব্ধ অ্যাম্বুলেন্স</th><th>অ্যাকশন</th></tr></thead>
            <tbody>
                <?php if($branches_with_ambulances && $branches_with_ambulances->num_rows > 0): ?>
                    <?php while($br = $branches_with_ambulances->fetch_assoc()): ?>
                    <tr>
                        <td data-label="হাসপাতাল"><?= htmlspecialchars($br['hospital_name']) ?></td>
                        <td data-label="শাখা"><strong><?= htmlspecialchars($br['branch_name']) ?></strong><small><?= htmlspecialchars($br['address']) ?></small></td>
                        <td data-label="উপলব্ধ" class="available-count"><?= htmlspecialchars($br['available_ambulances']) ?></td>
                        <td data-label="অ্যাকশন"><a style="text-decoration: none;" href="book_ambulance.php?branch_id=<?= $br['id'] ?>" class="btn-action btn-apply">বুক করুন</a></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center; padding: 40px;">আপনার নির্বাচিত এলাকায় এই মুহূর্তে কোনো অ্যাম্বুলেন্স উপলব্ধ নেই।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script> $(document).ready(function() { $('#district_select').select2({ placeholder: "জেলা নির্বাচন করুন" }); }); </script>
<?php include_once('includes/footer.php'); ?>
