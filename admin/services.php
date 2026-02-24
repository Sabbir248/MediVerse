<?php
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');
include_once('includes/header.php');

if (!isset($_SESSION['admin_user_id'])) {
    header("Location: index.php?error=auth");
    exit();
}

$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$admin_user_id = $_SESSION['admin_user_id'];


$error = '';
$success = '';

// Handle service toggle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['toggle_service'])) {
    $service_id = (int)$_POST['service_id'];
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $is_24x7 = isset($_POST['is_24x7']) ? 1 : 0;
        $notes = trim($_POST['notes'] ?? '');
        
        $stmt = $conn->prepare("INSERT INTO branch_services (branch_id, service_id, is_24x7, notes) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_24x7 = ?, notes = ?");
        $stmt->bind_param("iiisss", $branch_id, $service_id, $is_24x7, $notes, $is_24x7, $notes);
        if ($stmt->execute()) {
            $success = "সেবা সফলভাবে যোগ করা হয়েছে।";
        }
        $stmt->close();
    } else {
        $stmt = $conn->prepare("DELETE FROM branch_services WHERE branch_id = ? AND service_id = ?");
        $stmt->bind_param("ii", $branch_id, $service_id);
        if ($stmt->execute()) {
            $success = "সেবা সফলভাবে সরানো হয়েছে।";
        }
        $stmt->close();
    }
}

// Handle availability update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_availability'])) {
    $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    
    $conn->begin_transaction();
    try {
        // Delete existing availability
        $del_stmt = $conn->prepare("DELETE FROM branch_availability WHERE branch_id = ?");
        $del_stmt->bind_param("i", $branch_id);
        $del_stmt->execute();
        $del_stmt->close();
        
        // Insert new availability
        $ins_stmt = $conn->prepare("INSERT INTO branch_availability (branch_id, day_of_week, is_open, opening_time, closing_time, is_24_hours) VALUES (?, ?, ?, ?, ?, ?)");
        
        foreach ($days as $day) {
            $is_open = isset($_POST['is_open'][$day]) ? 1 : 0;
            $is_24_hours = isset($_POST['is_24_hours'][$day]) ? 1 : 0;
            $opening_time = $_POST['opening_time'][$day] ?? null;
            $closing_time = $_POST['closing_time'][$day] ?? null;
            
            if ($is_24_hours) {
                $opening_time = null;
                $closing_time = null;
            }
            
            $ins_stmt->bind_param("isissi", $branch_id, $day, $is_open, $opening_time, $closing_time, $is_24_hours);
            $ins_stmt->execute();
        }
        $ins_stmt->close();
        
        $conn->commit();
        $success = "সাপ্তাহিক সময়সূচী সফলভাবে আপডেট করা হয়েছে।";
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "আপডেট ব্যর্থ: " . $e->getMessage();
    }
}

// Fetch all services
$all_services = $conn->query("SELECT id, service_name, service_name_bn, icon FROM hospital_services ORDER BY service_name")->fetch_all(MYSQLI_ASSOC);

// Fetch branch services
$branch_services = [];
$bs_stmt = $conn->prepare("SELECT bs.*, hs.service_name, hs.service_name_bn, hs.icon FROM branch_services bs JOIN hospital_services hs ON bs.service_id = hs.id WHERE bs.branch_id = ?");
$bs_stmt->bind_param("i", $branch_id);
$bs_stmt->execute();
$result = $bs_stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $branch_services[$row['service_id']] = $row;
}
$bs_stmt->close();

// Fetch availability
$availability = [];
$av_stmt = $conn->prepare("SELECT day_of_week, is_open, opening_time, closing_time, is_24_hours FROM branch_availability WHERE branch_id = ?");
$av_stmt->bind_param("i", $branch_id);
$av_stmt->execute();
$result = $av_stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $availability[$row['day_of_week']] = $row;
}
$av_stmt->close();

// Fetch branch info
$branch_stmt = $conn->prepare("SELECT hb.branch_name, h.name as hospital_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.id = ?");
$branch_stmt->bind_param("i", $branch_id);
$branch_stmt->execute();
$branch_info = $branch_stmt->get_result()->fetch_assoc();
$branch_stmt->close();

$days_bn = [
    'Saturday' => 'শনিবার',
    'Sunday' => 'রবিবার',
    'Monday' => 'সোমবার',
    'Tuesday' => 'মঙ্গলবার',
    'Wednesday' => 'বুধবার',
    'Thursday' => 'বৃহস্পতিবার',
    'Friday' => 'শুক্রবার'
];
?>

<style>
.services-container { max-width: 1200px; margin: 0 auto; }
.section-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}
.section-card h3 {
    margin-top: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 10px;
}
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 15px;
}
.service-card {
    border: 2px solid #eee;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s;
    cursor: pointer;
}
.service-card:hover {
    border-color: #3498db;
    transform: translateY(-3px);
}
.service-card.active {
    border-color: #27ae60;
    background: #f0fff4;
}
.service-card i {
    font-size: 36px;
    color: #3498db;
    margin-bottom: 10px;
}
.service-card.active i {
    color: #27ae60;
}
.service-card h4 {
    margin: 0 0 5px 0;
    color: #2c3e50;
    font-size: 14px;
}
.service-card p {
    margin: 0;
    font-size: 12px;
    color: #666;
}
.service-card .badge-24x7 {
    background: #e74c3c;
    color: white;
    font-size: 10px;
    padding: 3px 8px;
    border-radius: 10px;
    margin-top: 8px;
    display: inline-block;
}
.availability-table {
    width: 100%;
    border-collapse: collapse;
}
.availability-table th, .availability-table td {
    padding: 15px;
    text-align: center;
    border-bottom: 1px solid #eee;
}
.availability-table th {
    background: #f8f9fa;
    font-weight: 600;
}
.availability-table td:first-child {
    text-align: left;
    font-weight: 600;
}
.toggle-switch {
    position: relative;
    width: 50px;
    height: 26px;
    display: inline-block;
}
.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 26px;
}
.toggle-slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}
input:checked + .toggle-slider {
    background-color: #27ae60;
}
input:checked + .toggle-slider:before {
    transform: translateX(24px);
}
.time-input {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    width: 100px;
}
.time-input:disabled {
    background: #f8f9fa;
    color: #999;
}
.btn-save {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}
.btn-save:hover {
    background: linear-gradient(135deg, #219a52, #27ae60);
}
.branch-header {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
}
.branch-header h2 {
    margin: 0;
}
.branch-header p {
    margin: 5px 0 0 0;
    opacity: 0.9;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
}
.modal.active {
    display: flex;
    align-items: center;
    justify-content: center;
}
.modal-content {
    background: white;
    border-radius: 12px;
    padding: 30px;
    max-width: 400px;
    width: 90%;
}
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.modal-header h3 {
    margin: 0;
}
.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #999;
}

@media (max-width: 768px) {
    .services-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .availability-table {
        font-size: 12px;
    }
    .time-input {
        width: 80px;
        font-size: 12px;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1><i class="fas fa-concierge-bell"></i> সেবা ও সময়সূচী</h1>
        
        <div class="services-container">
            <div class="branch-header">
                <h2><i class="fas fa-hospital"></i> <?= htmlspecialchars($branch_info['branch_name']) ?></h2>
                <p><?= htmlspecialchars($branch_info['hospital_name']) ?></p>
            </div>
            
            <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
            
            <!-- Services Section -->
            <div class="section-card">
                <h3><i class="fas fa-hand-holding-medical"></i> উপলব্ধ সেবাসমূহ</h3>
                <p style="color: #666; margin-bottom: 20px;">আপনার ব্রাঞ্চে যে সেবাগুলো উপলব্ধ সেগুলোতে ক্লিক করুন।</p>
                
                <div class="services-grid">
                    <?php foreach ($all_services as $service): 
                        $is_active = isset($branch_services[$service['id']]);
                        $service_data = $branch_services[$service['id']] ?? null;
                    ?>
                    <div class="service-card <?= $is_active ? 'active' : '' ?>" onclick="openServiceModal(<?= $service['id'] ?>, '<?= htmlspecialchars($service['service_name']) ?>', <?= $is_active ? 'true' : 'false' ?>, <?= $service_data ? ($service_data['is_24x7'] ? 'true' : 'false') : 'false' ?>)">
                        <i class="fas <?= $service['icon'] ?: 'fa-plus-circle' ?>"></i>
                        <h4><?= htmlspecialchars($service['service_name']) ?></h4>
                        <p><?= htmlspecialchars($service['service_name_bn'] ?? '') ?></p>
                        <?php if ($is_active && $service_data && $service_data['is_24x7']): ?>
                        <span class="badge-24x7">24/7</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Availability Section -->
            <div class="section-card">
                <h3><i class="fas fa-clock"></i> সাপ্তাহিক সময়সূচী</h3>
                <form method="POST">
                    <table class="availability-table">
                        <thead>
                            <tr>
                                <th>দিন</th>
                                <th>খোলা?</th>
                                <th>24 ঘণ্টা?</th>
                                <th>খোলার সময়</th>
                                <th>বন্ধের সময়</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                            foreach ($days as $day): 
                                $av = $availability[$day] ?? null;
                                $is_open = $av ? $av['is_open'] : 1;
                                $is_24 = $av ? $av['is_24_hours'] : 0;
                                $open_time = $av ? $av['opening_time'] : '09:00';
                                $close_time = $av ? $av['closing_time'] : '21:00';
                            ?>
                            <tr>
                                <td><?= $days_bn[$day] ?> <small style="color: #999;">(<?= $day ?>)</small></td>
                                <td>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="is_open[<?= $day ?>]" value="1" <?= $is_open ? 'checked' : '' ?> onchange="toggleDayRow(this, '<?= $day ?>')">
                                        <span class="toggle-slider"></span>
                                    </label>
                                </td>
                                <td>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="is_24_hours[<?= $day ?>]" value="1" <?= $is_24 ? 'checked' : '' ?> onchange="toggle24Hours(this, '<?= $day ?>')" <?= !$is_open ? 'disabled' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </td>
                                <td>
                                    <input type="time" name="opening_time[<?= $day ?>]" value="<?= $open_time ?>" class="time-input" <?= (!$is_open || $is_24) ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <input type="time" name="closing_time[<?= $day ?>]" value="<?= $close_time ?>" class="time-input" <?= (!$is_open || $is_24) ? 'disabled' : '' ?>>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="update_availability" class="btn-save">
                            <i class="fas fa-save"></i> সময়সূচী সংরক্ষণ করুন
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<!-- Service Modal -->
<div class="modal" id="serviceModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-cog"></i> <span id="modal-service-name"></span></h3>
            <button class="modal-close" onclick="closeServiceModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="service_id" id="modal-service-id">
            <input type="hidden" name="action" id="modal-action">
            
            <div id="add-service-fields">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_24x7" id="modal-is-24x7" value="1">
                        এই সেবা ২৪/৭ উপলব্ধ
                    </label>
                </div>
                <div class="form-group">
                    <label>নোট (ঐচ্ছিক)</label>
                    <input type="text" name="notes" placeholder="কোন বিশেষ তথ্য থাকলে...">
                </div>
            </div>
            
            <div id="modal-add-btn" style="margin-top: 20px;">
                <button type="submit" name="toggle_service" class="btn-save" style="width: 100%;">
                    <i class="fas fa-plus-circle"></i> সেবা যোগ করুন
                </button>
            </div>
            <div id="modal-remove-btn" style="margin-top: 20px; display: none;">
                <button type="submit" name="toggle_service" class="btn-save" style="width: 100%; background: linear-gradient(135deg, #e74c3c, #c0392b);">
                    <i class="fas fa-minus-circle"></i> সেবা সরান
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openServiceModal(serviceId, serviceName, isActive, is24x7) {
    document.getElementById('modal-service-id').value = serviceId;
    document.getElementById('modal-service-name').textContent = serviceName;
    document.getElementById('modal-is-24x7').checked = is24x7;
    
    if (isActive) {
        document.getElementById('modal-action').value = 'remove';
        document.getElementById('add-service-fields').style.display = 'none';
        document.getElementById('modal-add-btn').style.display = 'none';
        document.getElementById('modal-remove-btn').style.display = 'block';
    } else {
        document.getElementById('modal-action').value = 'add';
        document.getElementById('add-service-fields').style.display = 'block';
        document.getElementById('modal-add-btn').style.display = 'block';
        document.getElementById('modal-remove-btn').style.display = 'none';
    }
    
    document.getElementById('serviceModal').classList.add('active');
}

function closeServiceModal() {
    document.getElementById('serviceModal').classList.remove('active');
}

function toggleDayRow(checkbox, day) {
    const row = checkbox.closest('tr');
    const inputs = row.querySelectorAll('input[type="time"], input[type="checkbox"]:not([name^="is_open"])');
    inputs.forEach(input => {
        input.disabled = !checkbox.checked;
    });
}

function toggle24Hours(checkbox, day) {
    const row = checkbox.closest('tr');
    const timeInputs = row.querySelectorAll('input[type="time"]');
    timeInputs.forEach(input => {
        input.disabled = checkbox.checked;
    });
}

// Close modal on outside click
document.getElementById('serviceModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeServiceModal();
    }
});
</script>

<?php include_once('includes/footer.php'); ?>
