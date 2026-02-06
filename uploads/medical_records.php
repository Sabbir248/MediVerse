<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// Secure this page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$upload_dir = 'uploads/'; // The folder where files will be stored

$error_msg = '';
$success_msg = '';

// --- Handle File Upload ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['record_file'])) {
    $record_type = $_POST['record_type'];
    $record_date = $_POST['record_date'];
    $file = $_FILES['record_file'];

    // --- File Validation ---
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    if (!in_array($file['type'], $allowed_types)) {
        $error_msg = 'ভুল ফাইল টাইপ। শুধুমাত্র PDF, JPG, বা PNG ফাইল আপলোড করা যাবে।';
    } elseif ($file['size'] > 5 * 1024 * 1024) { // Max 5MB
        $error_msg = 'ফাইলের আকার 5MB এর বেশি হতে পারবে না।';
    } else {
        // --- Create a unique filename ---
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $unique_filename = "user_{$user_id}_" . uniqid() . "." . $file_extension;
        $file_path = $upload_dir . $unique_filename;

        // Move the file and insert into DB
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, record_type, file_path, record_date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user_id, $record_type, $file_path, $record_date);
            if ($stmt->execute()) {
                $success_msg = 'আপনার রেকর্ড সফলভাবে আপলোড হয়েছে।';
            } else {
                $error_msg = 'ডেটাবেসে তথ্য সংরক্ষণে সমস্যা হয়েছে।';
            }
        } else {
            $error_msg = 'ফাইল আপলোড করতে সমস্যা হয়েছে।';
        }
    }
}

// --- Fetch existing medical records ---
$records_stmt = $conn->prepare("SELECT id, record_type, file_path, record_date, uploaded_at FROM vw_active_medical_records WHERE patient_id = ? ORDER BY record_date DESC");
$records_stmt->bind_param("i", $user_id);
$records_stmt->execute();
$records = $records_stmt->get_result();
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1>আমার ড্যাশবোর্ড</h1>
        </div>
    </section>
    <div class="dashboard-container">
        <?php include_once('includes/dashboard_sidebar.php'); ?>
        
        <section class="dashboard-content">
            <h2>আমার মেডিকেল রেকর্ডস</h2>
            
            <!-- Upload Form -->
            <div class="upload-form-container">
                <h3>নতুন রেকর্ড আপলোড করুন</h3>
                <?php if($error_msg): ?><p class="error-msg"><?= $error_msg ?></p><?php endif; ?>
                <?php if($success_msg): ?><p class="success-msg"><?= $success_msg ?></p><?php endif; ?>
                <form action="medical_records.php" method="POST" enctype="multipart/form-data" class="upload-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="record_type">রেকর্ডের ধরন (যেমন: প্রেসক্রিপশন, ব্লাড টেস্ট)</label>
                            <input type="text" name="record_type" required>
                        </div>
                        <div class="form-group">
                            <label for="record_date">রেকর্ডের তারিখ</label>
                            <input type="date" name="record_date" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="record_file">ফাইল (PDF, JPG, PNG - সর্বোচ্চ 5MB)</label>
                        <input type="file" name="record_file" required>
                    </div>
                    <button type="submit" class="btn">আপলোড করুন</button>
                </form>
            </div>

            <!-- Records Table -->
            <div class="records-table-container">
                <h3>আমার সকল রেকর্ডস</h3>
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>রেকর্ডের ধরন</th>
                            <th>তারিখ</th>
                            <th>আপলোডের সময়</th>
                            <th>অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($records && $records->num_rows > 0): ?>
                            <?php while($rec = $records->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="রেকর্ডের ধরন"><?= htmlspecialchars($rec['record_type']) ?></td>
                                    <td data-label="তারিখ"><?= date("d M, Y", strtotime($rec['record_date'])) ?></td>
                                    <td data-label="আপলোডের সময়"><?= date("d M, Y", strtotime($rec['uploaded_at'])) ?></td>
                                    <td data-label="অ্যাকশন">
                                        <a href="<?= htmlspecialchars($rec['file_path']) ?>" class="btn-view" target="_blank">দেখুন</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">আপনার কোনো মেডিকেল রেকর্ড পাওয়া যায়নি।</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>

<?php
$conn->close();
include_once('includes/footer.php');
?>
