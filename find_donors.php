<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$districts = $conn->query("SELECT * FROM districts ORDER BY name ASC");
$donors = null;
if (isset($_GET['find'])) {
    $blood_group = $conn->real_escape_string($_GET['blood_group']);
    $district_id = (int)$_GET['district_id'];

    // Query to find available donors
    $sql = "SELECT u.full_name, u.phone, u.blood_group, d.name as district_name 
            FROM users u
            JOIN upazilas up ON 1=1 -- This needs a proper location table for users
            JOIN districts d ON up.district_id = d.id
            WHERE u.is_donor = 1 
              AND u.donor_availability = 'Available' 
              AND u.blood_group = ? 
              AND d.id = ?
              AND (u.last_donation_date IS NULL OR u.last_donation_date <= CURDATE() - INTERVAL 3 MONTH)
            GROUP BY u.id
            LIMIT 20";
    // This query is simplified. A real system would need users to set their upazila.
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $blood_group, $district_id);
    $stmt->execute();
    $donors = $stmt->get_result();
}
?>
<main>
    <section class="page-header"><div class="container"><h1>রক্তদাতা খুঁজুন</h1><p>জরুরি প্রয়োজনে রক্তের গ্রুপ এবং এলাকা অনুযায়ী রক্তদাতা খুঁজুন।</p></div></section>
    <section class="filter-section">
        <div class="container">
            <form method="GET" action="find_donors.php" class="filter-form">
                <div class="filter-item"><select name="blood_group" required><option value="">-- রক্তের গ্রুপ --</option><?php $blood_groups = ['A+','A-','B+','B-','AB+','AB-','O+','O-']; foreach($blood_groups as $bg){ echo "<option value='$bg'>$bg</option>"; } ?></select></div>
                <div class="filter-item"><select name="district_id" required><option value="">-- জেলা --</option><?php while($dist = $districts->fetch_assoc()): ?><option value="<?= $dist['id'] ?>"><?= $dist['name'] ?></option><?php endwhile; ?></select></div>
                <div class="filter-item"><button type="submit" name="find" class="btn btn-filter">🔍 খুঁজুন</button></div>
            </form>
        </div>
    </section>
    <?php if ($donors): ?>
    <div class="table-container" style="max-width: 800px; margin: 40px auto;">
        <h3>উপলব্ধ রক্তদাতাদের তালিকা</h3>
        <table class="data-table">
            <thead><tr><th>নাম</th><th>রক্তের গ্রুপ</th><th>যোগাযোগ (ফোন)</th></tr></thead>
            <tbody>
                <?php if($donors->num_rows > 0): while($donor = $donors->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($donor['full_name']) ?></td>
                    <td><?= htmlspecialchars($donor['blood_group']) ?></td>
                    <td><a href="tel:<?= htmlspecialchars($donor['phone']) ?>"><?= htmlspecialchars($donor['phone']) ?></a></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="3">আপনার অনুসন্ধানে কোনো উপলব্ধ রক্তদাতা পাওয়া যায়নি।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>
<?php include_once('includes/footer.php'); ?>
