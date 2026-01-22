<?php
include_once('../includes/db_config.php');
include_once('includes/header.php');

// UPDATED Security Check
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_SESSION['admin_branch_id'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_staff'])) {
    $full_name = $_POST['full_name']; $email = $_POST['email']; $phone = $_POST['phone'];
    $password = $_POST['password']; $designation = $_POST['designation']; $department = $_POST['department'];
    $joining_date = $_POST['joining_date']; $salary = $_POST['salary'];
    if (strlen($password) < 6) { $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'; } 
    else {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $conn->begin_transaction();
        try {
            $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'Staff')");
            $stmt_user->bind_param("ssss", $full_name, $email, $phone, $password_hash);
            $stmt_user->execute();
            $new_user_id = $stmt_user->insert_id;
            $stmt_staff = $conn->prepare("INSERT INTO staff_details (user_id, branch_id, designation, department, joining_date, salary) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_staff->bind_param("iisssd", $new_user_id, $branch_id, $designation, $department, $joining_date, $salary);
            $stmt_staff->execute();
            $conn->commit();
            $success = "নতুন স্টাফ সফলভাবে যোগ করা হয়েছে।";
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) { $error = 'এই ইমেইল অথবা ফোন নম্বরটি ইতিমধ্যে ব্যবহৃত হয়েছে।'; } 
            else { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
        }
    }
}

$sql_staff = "SELECT u.full_name, u.email, u.phone, sd.designation, sd.department, sd.joining_date FROM staff_details sd JOIN users u ON sd.user_id = u.id WHERE sd.branch_id = ? ORDER BY u.full_name ASC";
$stmt_staff_list = $conn->prepare($sql_staff);
$stmt_staff_list->bind_param("i", $branch_id);
$stmt_staff_list->execute();
$staff_list = $stmt_staff_list->get_result();
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>স্টাফ ম্যানেজমেন্ট (HR)</h1>
        <p>আপনার শাখার সকল স্টাফদের তথ্য এখানে যোগ করুন এবং পরিচালনা করুন।</p>
        <div class="form-container">
            <h3>নতুন স্টাফ যোগ করুন</h3>
            <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
            <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
            <form action="staff.php" method="POST" class="data-form">
                <h4>ব্যক্তিগত তথ্য</h4>
                <div class="form-row"><div class="form-group"><label>পুরো নাম</label><input type="text" name="full_name" required></div><div class="form-group"><label>ইমেইল</label><input type="email" name="email" required></div><div class="form-group"><label>ফোন</label><input type="text" name="phone" required></div></div>
                <div class="form-row"><div class="form-group"><label>প্রাথমিক পাসওয়ার্ড</label><input type="password" name="password" required></div></div>
                <hr style="margin: 20px 0;"><h4>প্রাতিষ্ঠানিক তথ্য</h4>
                <div class="form-row"><div class="form-group"><label>পদবি</label><input type="text" name="designation" required></div><div class="form-group"><label>বিভাগ</label><input type="text" name="department" required></div></div>
                <div class="form-row"><div class="form-group"><label>যোগদানের তারিখ</label><input type="date" name="joining_date" required></div><div class="form-group"><label>বেতন (৳)</label><input type="number" name="salary" min="0" required></div></div>
                <button type="submit" name="add_staff" class="btn">স্টাফ যোগ করুন</button>
            </form>
        </div>
        <div class="table-container">
             <h3>আপনার শাখার সকল স্টাফ</h3>
             <table class="data-table">
                <thead><tr><th>নাম</th><th>পদবি</th><th>বিভাগ</th><th>যোগাযোগ</th><th>যোগদানের তারিখ</th></tr></thead>
                <tbody>
                    <?php if($staff_list && $staff_list->num_rows > 0): ?>
                        <?php while($staff = $staff_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><?= htmlspecialchars($staff['full_name']) ?></td><td data-label="পদবি"><?= htmlspecialchars($staff['designation']) ?></td><td data-label="বিভাগ"><?= htmlspecialchars($staff['department']) ?></td><td data-label="যোগাযোগ"><?= htmlspecialchars($staff['email']) ?><br><?= htmlspecialchars($staff['phone']) ?></td><td data-label="যোগদান"><?= date("d M, Y", strtotime($staff['joining_date'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">এই শাখার জন্য কোনো স্টাফের তথ্য যোগ করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
