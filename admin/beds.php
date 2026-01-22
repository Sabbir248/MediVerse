<?php 
include_once('../includes/db_config.php');
include_once('includes/header.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_SESSION['admin_branch_id'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; 
$success = '';

// --- Handle ADD NEW BED Form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_bed'])) {
    $bed_number = $_POST['bed_number'];
    $bed_type = $_POST['bed_type'];
    $cost_per_day = $_POST['cost_per_day'];

    try {
        $stmt = $conn->prepare("INSERT INTO beds (branch_id, bed_number, bed_type, cost_per_day) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $branch_id, $bed_number, $bed_type, $cost_per_day);
        if ($stmt->execute()) {
            $success = "নতুন বেড ({$bed_number}) সফলভাবে যোগ করা হয়েছে।";
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) { // Duplicate entry
            $error = "এই বেড নম্বরটি ({$bed_number}) ইতিমধ্যে এই শাখায় বিদ্যমান।";
        } else {
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    }
}

// --- Handle UPDATE BED Form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_bed'])) {
    $bed_id_to_update = (int)$_POST['bed_id'];
    $new_cost = $_POST['cost_per_day'];
    $new_status = $_POST['status'];

    // --- THIS IS THE KEY LOGIC FOR RELEASE DATE ---
    // First, get the current status of the bed before updating
    $current_bed_status_q = $conn->query("SELECT status FROM beds WHERE id = $bed_id_to_update AND branch_id = $branch_id");
    if ($current_bed_status_q && $current_bed_status_q->num_rows > 0) {
        $current_bed_status = $current_bed_status_q->fetch_assoc()['status'];

        // If a bed's status is changed from 'Occupied' to 'Available'
        if ($current_bed_status === 'Occupied' && $new_status === 'Available') {
            // Find the latest 'Confirmed' booking for this specific bed and update its release date to now
            $conn->query("UPDATE bed_bookings SET release_date = NOW() WHERE bed_id = $bed_id_to_update AND status = 'Confirmed' ORDER BY created_at DESC LIMIT 1");
        }
    }

    // Now, update the bed's information
    $stmt = $conn->prepare("UPDATE beds SET cost_per_day = ?, status = ? WHERE id = ? AND branch_id = ?");
    $stmt->bind_param("dsii", $new_cost, $new_status, $bed_id_to_update, $branch_id);
    if($stmt->execute()){
        $success = 'বেডের তথ্য সফলভাবে আপডেট হয়েছে!';
    } else {
        $error = 'আপডেট করা যায়নি।';
    }
}

// --- Fetch all beds for the admin's branch ---
$beds_result = $conn->query("SELECT * FROM beds WHERE branch_id = $branch_id ORDER BY bed_type, bed_number ASC");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>বেড ম্যানেজমেন্ট</h1>
        <p>আপনার শাখার নতুন বেড যোগ করুন এবং বিদ্যমান বেডের তথ্য (ভাড়া, স্ট্যাটাস) আপডেট করুন।</p>
        
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

        <!-- Add New Bed Form -->
        <div class="form-container">
            <h3>নতুন বেড যোগ করুন</h3>
            <form action="beds.php" method="POST" class="data-form">
                <div class="form-row">
                    <div class="form-group"><label>বেড নম্বর</label><input type="text" name="bed_number" placeholder="e.g., ICU-105, C-301" required></div>
                    <div class="form-group"><label>বেডের ধরন</label><select name="bed_type" required><option value="ICU">ICU</option><option value="CCU">CCU</option><option value="Cabin">Cabin</option><option value="Ward">Ward</option></select></div>
                    <div class="form-group"><label>দৈনিক ভাড়া (৳)</label><input type="number" name="cost_per_day" min="0" step="100" required></div>
                </div>
                <div class="button-container" style="margin-top: 0;">
                    <button type="submit" name="add_bed" class="btn btn-primary-action">নতুন বেড যোগ করুন</button>
                </div>
            </form>
        </div>

        <!-- Existing Beds Table -->
        <div class="table-container">
             <h3>আপনার শাখার সকল বেড</h3>
             <table class="data-table">
                <thead><tr><th>বেড নম্বর</th><th>বেডের ধরন</th><th>দৈনিক ভাড়া (৳)</th><th>বর্তমান স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($beds_result && $beds_result->num_rows > 0): ?>
                        <?php while($bed = $beds_result->fetch_assoc()): ?>
                        <tr>
                            <form action="beds.php" method="POST">
                                <input type="hidden" name="bed_id" value="<?= $bed['id'] ?>">
                                <td data-label="বেড নম্বর"><strong><?= htmlspecialchars($bed['bed_number']) ?></strong></td>
                                <td data-label="বেডের ধরন"><?= htmlspecialchars($bed['bed_type']) ?></td>
                                <td data-label="ভাড়া"><input type="number" name="cost_per_day" value="<?= htmlspecialchars($bed['cost_per_day']) ?>" min="0"></td>
                                <td data-label="স্ট্যাটাস">
                                    <select name="status">
                                        <option value="Available" <?= $bed['status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                                        <option value="Occupied" <?= $bed['status'] === 'Occupied' ? 'selected' : '' ?>>Occupied</option>
                                    </select>
                                </td>
                                <td data-label="অ্যাকশন">
                                    <button type="submit" name="update_bed" class="btn-action btn-update">Update</button>
                                </td>
                            </form>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">এই শাখার জন্য কোনো বেডের তথ্য যোগ করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
