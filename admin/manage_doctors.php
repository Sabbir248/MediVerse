<?php
include_once('includes/header.php');

// Security check
if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$branch_id_for_hospital = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$hospital_id_stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$hospital_id_stmt->bind_param("i", $branch_id_for_hospital);
$hospital_id_stmt->execute();
$hospital_id = $hospital_id_stmt->get_result()->fetch_assoc()['hospital_id'];
$hospital_id_stmt->close();

$error = '';
$success = '';

// --- Handle Add Doctor to Branch ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_doctor'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $branch_id = (int)$_POST['branch_id'];
    
    try {
        $table_check = $conn->query("SHOW TABLES LIKE 'branch_doctor_assoc'");
        if ($table_check->num_rows === 0) {
            $conn->query("CREATE TABLE IF NOT EXISTS branch_doctor_assoc (
                id INT AUTO_INCREMENT PRIMARY KEY,
                doctor_id INT NOT NULL,
                branch_id INT NOT NULL,
                joining_date DATE,
                leaving_date DATE,
                status ENUM('Active', 'Inactive') DEFAULT 'Active',
                INDEX idx_doctor (doctor_id),
                INDEX idx_branch (branch_id)
            )");
        }
        
        $check_stmt = $conn->prepare("SELECT id FROM branch_doctor_assoc WHERE doctor_id = ? AND branch_id = ? AND status = 'Active'");
        $check_stmt->bind_param("ii", $doctor_id, $branch_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            throw new Exception("এই ডাক্তার ইতিমধ্যে এই শাখায় যোগ করা হয়েছে।");
        }
        
        $stmt = $conn->prepare("INSERT INTO branch_doctor_assoc (doctor_id, branch_id, joining_date, status) VALUES (?, ?, NOW(), 'Active')");
        $stmt->bind_param("ii", $doctor_id, $branch_id);
        if ($stmt->execute()) {
            $success = "ডাক্তার সফলভাবে শাখায় যোগ করা হয়েছে!";
        }
    } catch (Exception $e) { $error = $e->getMessage(); }
}
// --- Handle Revoke Invitation ---
elseif (isset($_GET['action']) && $_GET['action'] === 'revoke' && isset($_GET['invite_id'])) {
    $invite_id = (int)$_GET['invite_id'];
    $stmt = $conn->prepare("DELETE FROM doctor_invitations WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $invite_id, $hospital_id);
    $stmt->execute();
    header("Location: manage_doctors.php?success=" . urlencode("আমন্ত্রণ বাতিল করা হয়েছে।"));
    exit();
}
// --- Handle Remove Doctor ---
elseif (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['doc_assoc_id'])) {
    $table_check = $conn->query("SHOW TABLES LIKE 'branch_doctor_assoc'");
    if ($table_check->num_rows > 0) {
        $doc_assoc_id = (int)$_GET['doc_assoc_id'];
        $stmt = $conn->prepare("UPDATE branch_doctor_assoc SET status = 'Inactive', leaving_date = NOW() WHERE id = ? AND branch_id IN (SELECT id FROM hospital_branches WHERE hospital_id = ?)");
        $stmt->bind_param("ii", $doc_assoc_id, $hospital_id);
        $stmt->execute();
    }
    header("Location: manage_doctors.php?success=" . urlencode("ডাক্তারকে শাখা থেকে সরানো হয়েছে।"));
    exit();
}

// --- Fetch Data ---
$branches_stmt = $conn->prepare("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = ? AND status = 'Active'");
$branches_stmt->bind_param("i", $hospital_id);
$branches_stmt->execute();
$branches = $branches_stmt->get_result();

// Get verified doctors not in this hospital
$available_doctors = [];
$table_check = $conn->query("SHOW TABLES LIKE 'branch_doctor_assoc'");
if ($table_check->num_rows > 0) {
    $verified_doctors_stmt = $conn->prepare("
        SELECT d.id, u.full_name, u.email 
        FROM doctors d 
        JOIN users u ON d.user_id = u.id 
        WHERE d.id NOT IN (
            SELECT bda.doctor_id FROM branch_doctor_assoc bda 
            JOIN hospital_branches hb ON bda.branch_id = hb.id 
            WHERE hb.hospital_id = ? AND bda.status = 'Active'
        )
        ORDER BY u.full_name
    ");
    if ($verified_doctors_stmt) {
        $verified_doctors_stmt->bind_param("i", $hospital_id);
        $verified_doctors_stmt->execute();
        $available_doctors = $verified_doctors_stmt->get_result();
    }
} else {
    $verified_doctors_stmt = $conn->prepare("SELECT d.id, u.full_name, u.email FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
    if ($verified_doctors_stmt) {
        $verified_doctors_stmt->execute();
        $available_doctors = $verified_doctors_stmt->get_result();
    }
}

// Get invited doctors
$invited_doctors = [];
$table_check = $conn->query("SHOW TABLES LIKE 'doctor_invitations'");
if ($table_check->num_rows > 0) {
    $invited_doctors_stmt = $conn->prepare("SELECT di.id, di.email, di.invited_at, hb.branch_name FROM doctor_invitations di JOIN hospital_branches hb ON di.branch_id = hb.id WHERE di.hospital_id = ? AND di.status = 'Pending' ORDER BY di.invited_at DESC");
    $invited_doctors_stmt->bind_param("i", $hospital_id);
    $invited_doctors_stmt->execute();
    $invited_doctors = $invited_doctors_stmt->get_result();
}

// Get active doctors
$active_doctors = [];
$table_check = $conn->query("SHOW TABLES LIKE 'branch_doctor_assoc'");
if ($table_check->num_rows > 0) {
    $active_doctors_stmt = $conn->prepare("SELECT bda.id, u.full_name, bda.joining_date, hb.branch_name, d.id as doctor_id FROM branch_doctor_assoc bda JOIN doctors d ON bda.doctor_id = d.id JOIN users u ON d.user_id = u.id JOIN hospital_branches hb ON bda.branch_id = hb.id WHERE hb.hospital_id = ? AND bda.status = 'Active' ORDER BY u.full_name");
    $active_doctors_stmt->bind_param("i", $hospital_id);
    $active_doctors_stmt->execute();
    $active_doctors = $active_doctors_stmt->get_result();
}

// Get inactive doctors
$inactive_doctors = [];
$table_check = $conn->query("SHOW TABLES LIKE 'branch_doctor_assoc'");
if ($table_check->num_rows > 0) {
    $inactive_doctors_stmt = $conn->prepare("SELECT bda.id, u.full_name, bda.joining_date, bda.leaving_date, bda.status, hb.branch_name FROM branch_doctor_assoc bda JOIN doctors d ON bda.doctor_id = d.id JOIN users u ON d.user_id = u.id JOIN hospital_branches hb ON bda.branch_id = hb.id WHERE hb.hospital_id = ? AND bda.status = 'Inactive' ORDER BY bda.leaving_date DESC");
    $inactive_doctors_stmt->bind_param("i", $hospital_id);
    $inactive_doctors_stmt->execute();
    $inactive_doctors = $inactive_doctors_stmt->get_result();
}

// Statistics
$total_invited = !empty($invited_doctors) && $invited_doctors instanceof mysqli_result ? $invited_doctors->num_rows : 0;
if (!empty($invited_doctors) && $invited_doctors instanceof mysqli_result) $invited_doctors->data_seek(0);
$total_active = !empty($active_doctors) && $active_doctors instanceof mysqli_result ? $active_doctors->num_rows : 0;
$total_inactive = !empty($inactive_doctors) && $inactive_doctors instanceof mysqli_result ? $inactive_doctors->num_rows : 0;
$total_available = !empty($available_doctors) && $available_doctors instanceof mysqli_result ? $available_doctors->num_rows : 0;
if (!empty($available_doctors) && $available_doctors instanceof mysqli_result) $available_doctors->data_seek(0);
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1><span>👨‍⚕️</span>ডাক্তার ম্যানেজমেন্ট</h1>
            <p>ডাক্তারদের যোগ করুন এবং হাসপাতালের স্টাফ পরিচালনা করুন</p>
        </div>

        <!-- Alerts -->
        <?php if($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>
        <?php if($success || !empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars($success ?: urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="bed-stats-grid">
            <div class="bed-stat-card">
                <div class="bed-stat-icon available">✓</div>
                <div class="bed-stat-info">
                    <h3><?= $total_active ?></h3>
                    <p>সক্রিয় ডাক্তার</p>
                </div>
            </div>
            <div class="bed-stat-card">
                <div class="bed-stat-icon total">👨‍⚕️</div>
                <div class="bed-stat-info">
                    <h3><?= $total_available ?></h3>
                    <p>যোগযোগ্য ডাক্তার</p>
                </div>
            </div>
            <div class="bed-stat-card">
                <div class="bed-stat-icon occupied">📧</div>
                <div class="bed-stat-info">
                    <h3><?= $total_invited ?></h3>
                    <p>মুলতুবি আমন্ত্রণ</p>
                </div>
            </div>
        </div>

        <!-- Add Doctor Form -->
        <div class="bed-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>ডাক্তার যোগ করুন</h3>
                    <span>নতুন ডাক্তারকে হাসপাতালে যোগ করুন</span>
                </div>
            </div>
            <form method="POST" class="form-grid">
                <div class="bed-form-group">
                    <label>শাখা নির্বাচন করুন</label>
                    <select name="branch_id" required>
                        <option value="">-- শাখা --</option>
                        <?php if($branches) { $branches->data_seek(0); while($br = $branches->fetch_assoc()): ?>
                            <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['branch_name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <div class="bed-form-group">
                    <label>ডাক্তার খুঁজুন ও নির্বাচন করুন</label>
                    <input type="text" id="doctor_search" placeholder="ডাক্তারের নাম লিখুন..." autocomplete="off">
                    <input type="hidden" name="doctor_id" id="selected_doctor_id" required>
                    <div id="search_results" class="search-results"></div>
                </div>
                <div class="bed-form-group" style="justify-content: flex-end;">
                    <button type="submit" name="add_doctor" class="update-btn">
                        <span>➕</span> ডাক্তার যোগ করুন
                    </button>
                </div>
            </form>
        </div>

        <!-- Pending Invitations -->
        <?php if(!empty($invited_doctors) && $invited_doctors instanceof mysqli_result && $invited_doctors->num_rows > 0): ?>
        <div class="bed-table-card">
            <div class="bed-table-header">
                <h3>📧 মুলতুবি আমন্ত্রণ</h3>
                <span class="bed-count"><?= $total_invited ?> জন</span>
            </div>
            <div class="bed-table-wrapper">
                <table class="bed-data-table">
                    <thead>
                        <tr>
                            <th>ইমেইল</th>
                            <th>শাখা</th>
                            <th>আমন্ত্রণ তারিখ</th>
                            <th>অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $invited_doctors->data_seek(0); while($inv = $invited_doctors->fetch_assoc()): ?>
                            <tr>
                                <td><span class="bed-number-badge">📧 <?= htmlspecialchars($inv['email']) ?></span></td>
                                <td><span class="branch-badge"><?= htmlspecialchars($inv['branch_name']) ?></span></td>
                                <td><?= date("d M, Y", strtotime($inv['invited_at'])) ?></td>
                                <td>
                                    <a href="manage_doctors.php?invite_id=<?= $inv['id'] ?>&action=revoke" class="action-btn revoke" onclick="return confirm('আপনি কি নিশ্চিত যে এই আমন্ত্রণ বাতিল করতে চান?')">
                                        বাতিল
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Active Doctors -->
        <div class="bed-table-card">
            <div class="bed-table-header">
                <h3>✓ সক্রিয় ডাক্তার</h3>
                <span class="bed-count"><?= $total_active ?> জন</span>
            </div>
            <div class="bed-table-wrapper">
                <?php if(!empty($active_doctors) && $active_doctors instanceof mysqli_result && $active_doctors->num_rows > 0): ?>
                    <table class="bed-data-table">
                        <thead>
                            <tr>
                                <th>ডাক্তার</th>
                                <th>শাখা</th>
                                <th>যোগদান</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($doc = $active_doctors->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="bed-number-badge">👨‍⚕️ <?= htmlspecialchars($doc['full_name']) ?></span></td>
                                    <td><span class="branch-badge"><?= htmlspecialchars($doc['branch_name']) ?></span></td>
                                    <td><?= date("d M, Y", strtotime($doc['joining_date'])) ?></td>
                                    <td>
                                        <a href="manage_doctors.php?doc_assoc_id=<?= $doc['id'] ?>&action=remove" class="action-btn revoke" onclick="return confirm('আপনি কি নিশ্চিত যে এই ডাক্তারকে শাখা থেকে সরাতে চান?')">
                                            সরান
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">👨‍⚕️</div>
                        <p>এই শাখায় কোনো সক্রিয় ডাক্তার নেই</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Inactive Doctors -->
        <?php if(!empty($inactive_doctors) && $inactive_doctors instanceof mysqli_result && $inactive_doctors->num_rows > 0): ?>
        <div class="bed-table-card">
            <div class="bed-table-header">
                <h3>❌ নিষ্ক্রিয় ডাক্তার</h3>
                <span class="bed-count"><?= $total_inactive ?> জন</span>
            </div>
            <div class="bed-table-wrapper">
                <table class="bed-data-table">
                    <thead>
                        <tr>
                            <th>ডাক্তার</th>
                            <th>শাখা</th>
                            <th>যোগদান</th>
                            <th>চলে গেছেন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($inactive = $inactive_doctors->fetch_assoc()): ?>
                            <tr>
                                <td><span class="bed-number-badge inactive">👨‍⚕️ <?= htmlspecialchars($inactive['full_name']) ?></span></td>
                                <td><span class="branch-badge"><?= htmlspecialchars($inactive['branch_name']) ?></span></td>
                                <td><?= date("d M, Y", strtotime($inactive['joining_date'])) ?></td>
                                <td><?= $inactive['leaving_date'] ? date("d M, Y", strtotime($inactive['leaving_date'])) : '-' ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </section>
</div>

<!-- Search JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('doctor_search');
    const resultsContainer = document.getElementById('search_results');
    const selectedDoctorId = document.getElementById('selected_doctor_id');
    
    let doctors = [];
    <?php 
    // Convert available doctors to JavaScript array
    if (!empty($available_doctors) && $available_doctors instanceof mysqli_result) {
        $available_doctors->data_seek(0);
        echo "doctors = [";
        $first = true;
        while($doc = $available_doctors->fetch_assoc()) {
            if (!$first) echo ",";
            echo "{id: " . $doc['id'] . ", name: '" . addslashes($doc['full_name']) . "', email: '" . addslashes($doc['email']) . "'}";
            $first = false;
        }
        echo "];";
    } else {
        echo "doctors = [];";
    }
    ?>
    
    searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        resultsContainer.innerHTML = '';
        
        if (query.length < 1) {
            resultsContainer.style.display = 'none';
            return;
        }
        
        const filtered = doctors.filter(doc => 
            doc.name.toLowerCase().includes(query) || 
            doc.email.toLowerCase().includes(query)
        );
        
        if (filtered.length > 0) {
            resultsContainer.style.display = 'block';
            filtered.forEach(doc => {
                const div = document.createElement('div');
                div.className = 'search-result-item';
                div.innerHTML = `<strong>${doc.name}</strong> <small>(${doc.email})</small>`;
                div.addEventListener('click', function() {
                    searchInput.value = doc.name;
                    selectedDoctorId.value = doc.id;
                    resultsContainer.style.display = 'none';
                    searchInput.setAttribute('data-selected-name', doc.name);
                });
                resultsContainer.appendChild(div);
            });
        } else {
            resultsContainer.style.display = 'block';
            resultsContainer.innerHTML = '<div class="search-result-item no-results">কোনো ডাক্তার পাওয়া যায়নি</div>';
        }
    });
    
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
            resultsContainer.style.display = 'none';
        }
    });
});
</script>

<!-- Additional Styles for Search and Doctor Management -->
<style>
/* Statistics Cards */
.bed-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.bed-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
    transition: transform 0.2s, box-shadow 0.2s;
}

.bed-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.bed-stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.bed-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.bed-stat-icon.available { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.bed-stat-icon.occupied { background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); }
.bed-stat-icon.maintenance { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }

.bed-stat-info h3 {
    font-size: 28px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    line-height: 1;
}

.bed-stat-info p {
    font-size: 13px;
    color: #666;
    margin: 4px 0 0 0;
}

/* Form Card */
.bed-form-card {
    background: #fff;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
}

.card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f0f0f0;
}

.card-header-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.card-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0;
}

.card-header span {
    font-size: 13px;
    color: #888;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    align-items: end;
}

.bed-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    position: relative;
}

.bed-form-group label {
    font-size: 13px;
    font-weight: 500;
    color: #444;
}

.bed-form-group input,
.bed-form-group select {
    padding: 12px 16px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.bed-form-group input:focus,
.bed-form-group select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.update-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: transform 0.2s, box-shadow 0.2s;
}

.update-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

/* Table Card */
.bed-table-card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
}

.bed-table-header {
    padding: 20px 24px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.bed-table-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.bed-count {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.bed-table-wrapper {
    overflow-x: auto;
}

.bed-data-table {
    width: 100%;
    border-collapse: collapse;
}

.bed-data-table th,
.bed-data-table td {
    padding: 16px 24px;
    text-align: left;
}

.bed-data-table th {
    background: #f8f9fa;
    font-size: 12px;
    font-weight: 600;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #e0e0e0;
}

.bed-data-table td {
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.bed-data-table tr:last-child td {
    border-bottom: none;
}

.bed-data-table tr:hover {
    background: #f8f9fa;
}

/* Badges */
.bed-number-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #1a1a2e;
}

.bed-number-badge.inactive {
    color: #999;
}

.branch-badge {
    display: inline-block;
    padding: 6px 12px;
    background: #e3f2fd;
    color: #1565c0;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

/* Action Buttons */
.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
}

.action-btn.revoke {
    background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
    color: #fff;
}

.action-btn.revoke:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(235, 51, 73, 0.4);
}

/* Empty State */
.empty-state {
    padding: 60px 20px;
    text-align: center;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 16px;
}

.empty-state p {
    font-size: 16px;
    color: #666;
    margin: 0 0 8px 0;
}

/* Alerts */
.alert {
    padding: 16px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
}

.alert-icon {
    font-size: 18px;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}

/* Search Results */
.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
}

.search-result-item {
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f0f0f0;
    transition: background 0.2s;
}

.search-result-item:hover {
    background: #f8f9fa;
}

.search-result-item:last-child {
    border-bottom: none;
}

.search-result-item strong {
    color: #333;
    font-size: 14px;
}

.search-result-item small {
    color: #888;
    font-size: 12px;
    margin-left: 8px;
}

.search-result-item.no-results {
    color: #999;
    font-size: 13px;
    cursor: default;
}

.search-result-item.no-results:hover {
    background: transparent;
}

/* Responsive */
@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .bed-data-table th,
    .bed-data-table td {
        padding: 12px 16px;
    }
    
    .bed-stat-card {
        padding: 16px;
    }
    
    .bed-stat-info h3 {
        font-size: 24px;
    }
}
</style>

