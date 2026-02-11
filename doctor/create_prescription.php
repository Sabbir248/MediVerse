<?php
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');
include_once('includes/header.php');

if (!isset($_SESSION['doctor_id'])) {
    header("Location: ../admin/index.php?error=auth");
    exit();
}
$doctor_id = $_SESSION['doctor_id'];

if (!isset($_GET['appointment_id'])) {
    echo "<p class='admin-content'>Invalid Appointment ID.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}
$appointment_id = (int)$_GET['appointment_id'];

// Check if appointment exists and belongs to doctor
// Allow 'Completed' for viewing/editing existing, 'InProgress' for creating new
$check_stmt = $conn->prepare("SELECT a.id, a.user_id, a.status, u.full_name as patient_name FROM bookings a 
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id 
    JOIN users u ON a.user_id = u.id
    WHERE a.id = ? AND ds.doctor_id = ? AND a.status IN ('InProgress', 'Completed')");
$check_stmt->bind_param("ii", $appointment_id, $doctor_id);
$check_stmt->execute();
$booking_result = $check_stmt->get_result();
if ($booking_result->num_rows === 0) {
    echo "<p class='admin-content'>You do not have permission to access this prescription, or the appointment is not in progress.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}
$booking_data = $booking_result->fetch_assoc();
$check_stmt->close();

// Fetch available lab tests
$lab_tests = [];
$lab_stmt = $conn->query("SELECT id, test_name, test_code, price FROM lab_tests WHERE deleted_at IS NULL ORDER BY test_name");
if ($lab_stmt) {
    while ($row = $lab_stmt->fetch_assoc()) {
        $lab_tests[] = $row;
    }
}

// Fetch doctor's signature
$signature = null;
$sig_stmt = $conn->prepare("SELECT id, signature_type, signature_text, signature_image FROM doctor_signatures WHERE doctor_id = ? AND is_default = 1 LIMIT 1");
if ($sig_stmt) {
    $sig_stmt->bind_param("i", $doctor_id);
    $sig_stmt->execute();
    $signature = $sig_stmt->get_result()->fetch_assoc();
    $sig_stmt->close();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_prescription'])) {
    $diagnosis = trim($_POST['diagnosis']);
    $advice = trim($_POST['advice']);
    $medicines = $_POST['medicines'] ?? [];
    $lab_test_recommendations = $_POST['lab_tests'] ?? [];
    $admission_recommendation = $_POST['admission'] ?? null;
    $include_signature = isset($_POST['include_signature']) ? 1 : 0;

    if (empty($diagnosis) || empty($medicines) || empty($medicines[0]['name'])) {
        $error = "অনুগ্রহ করে রোগ নির্ণয় এবং কমপক্ষে একটি ঔষধ যোগ করুন।";
    } else {
        $conn->begin_transaction();
        try {
            // Get signature ID if including signature
            $signature_id = null;
            $signed_at = null;
            if ($include_signature && $signature) {
                $signature_id = $signature['id'];
                $signed_at = date('Y-m-d H:i:s');
            }
            
            $stmt_presc = $conn->prepare("INSERT INTO prescriptions (booking_id, diagnosis, advice, doctor_signature_id, signed_at) VALUES (?, ?, ?, ?, ?)");
            $stmt_presc->bind_param("issss", $appointment_id, $diagnosis, $advice, $signature_id, $signed_at);
            $stmt_presc->execute();
            $prescription_id = $stmt_presc->insert_id;
            $stmt_presc->close();

            // Insert medicines
            $stmt_med = $conn->prepare("INSERT INTO prescription_medicines (prescription_id, medicine_name, dosage, duration) VALUES (?, ?, ?, ?)");
            foreach ($medicines as $med) {
                if (!empty($med['name'])) {
                    $med_name = trim($med['name']);
                    $med_dosage = trim($med['dosage'] ?? '');
                    $med_duration = trim($med['duration'] ?? '');
                    $stmt_med->bind_param("isss", $prescription_id, $med_name, $med_dosage, $med_duration);
                    $stmt_med->execute();
                }
            }
            $stmt_med->close();
            
            // Insert lab test recommendations
            if (!empty($lab_test_recommendations)) {
                $stmt_lab = $conn->prepare("INSERT INTO prescription_lab_tests (prescription_id, lab_test_id, custom_test_name, priority, notes) VALUES (?, ?, ?, ?, ?)");
                foreach ($lab_test_recommendations as $lab) {
                    if (!empty($lab['test_id']) || !empty($lab['custom_name'])) {
                        $test_id = !empty($lab['test_id']) ? (int)$lab['test_id'] : null;
                        $custom_name = !empty($lab['custom_name']) ? trim($lab['custom_name']) : null;
                        $priority = $lab['priority'] ?? 'Normal';
                        $notes = !empty($lab['notes']) ? trim($lab['notes']) : null;
                        $stmt_lab->bind_param("iisss", $prescription_id, $test_id, $custom_name, $priority, $notes);
                        $stmt_lab->execute();
                    }
                }
                $stmt_lab->close();
            }
            
            // Insert admission recommendation if provided
            if (!empty($admission_recommendation) && !empty($admission_recommendation['type'])) {
                $stmt_adm = $conn->prepare("INSERT INTO prescription_admission_recommendations (prescription_id, admission_type, recommended_days, reason, priority) VALUES (?, ?, ?, ?, ?)");
                $adm_type = $admission_recommendation['type'];
                $adm_days = !empty($admission_recommendation['days']) ? (int)$admission_recommendation['days'] : null;
                $adm_reason = !empty($admission_recommendation['reason']) ? trim($admission_recommendation['reason']) : null;
                $adm_priority = $admission_recommendation['priority'] ?? 'Normal';
                $stmt_adm->bind_param("isiss", $prescription_id, $adm_type, $adm_days, $adm_reason, $adm_priority);
                $stmt_adm->execute();
                $stmt_adm->close();
            }
            
            // Log prescription creation
            if (isset($_SESSION['admin_user_id'])) {
                $activityLog = new ActivityLog($conn, $_SESSION['admin_user_id']);
                $activityLog->prescriptionCreated($prescription_id, $booking_data['user_id'], $doctor_id, [
                    'appointment_id' => $appointment_id,
                    'diagnosis' => $diagnosis,
                    'has_lab_tests' => !empty($lab_test_recommendations),
                    'has_admission' => !empty($admission_recommendation['type']),
                    'is_signed' => $include_signature
                ]);
            }
            
            // Automatically add prescription to medical records
            $record_title = "Prescription - " . date('d M Y');
            $record_desc = "Diagnosis: " . substr($diagnosis, 0, 100);
            $prescription_url = "view_prescription.php?id=" . $prescription_id;
            $record_date = date('Y-m-d');
            
            $med_rec_stmt = $conn->prepare("
                INSERT INTO medical_records 
                (user_id, record_type, title, description, file_path, file_type, record_date) 
                VALUES (?, 'Prescription', ?, ?, ?, 'prescription', ?)
            ");
            $med_rec_stmt->bind_param("issss", $booking_data['user_id'], $record_title, $record_desc, $prescription_url, $record_date);
            $med_rec_stmt->execute();
            $med_rec_stmt->close();

            $stmt_trans = $conn->prepare("UPDATE bookings SET status = 'Completed' WHERE id = ?");
            $stmt_trans->bind_param("i", $appointment_id);
            $stmt_trans->execute();
            $stmt_trans->close();

            $conn->commit();
            header("Location: dashboard.php?success=prescription_created");
            exit();

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            
            if (isset($_SESSION['admin_user_id'])) {
                $activityLog = new ActivityLog($conn, $_SESSION['admin_user_id']);
                $activityLog->log(ActivityLog::CATEGORY_PRESCRIPTION, 'PRESCRIPTION_CREATED', "Failed to create prescription for appointment $appointment_id", 'prescription', null, ActivityLog::STATUS_FAILED, ['error' => $e->getMessage()]);
            }
            
            if ($e->getCode() == 1062) { 
                $error = "এই অ্যাপয়েন্টমেন্টের জন্য ইতিমধ্যে একটি প্রেসক্রিপশন তৈরি করা আছে।";
            } else {
                $error = "একটি ডেটাবেস ত্রুটি ঘটেছে: " . $e->getMessage();
            }
        }
    }
}
?>

<style>
.prescription-form {
    max-width: 900px;
    margin: 0 auto;
}
.form-section {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.form-section h3 {
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 2px solid #3498db;
    color: #2c3e50;
}
.form-section h3 i {
    margin-right: 8px;
    color: #3498db;
}
.form-row {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}
.form-row .form-group {
    flex: 1;
    min-width: 150px;
}
.dynamic-row {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    margin-bottom: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
}
.dynamic-row .form-group {
    flex: 1;
    min-width: 120px;
    margin: 0;
}
.dynamic-row input, .dynamic-row select {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}
.btn-delete-row {
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 4px;
    padding: 8px 12px;
    cursor: pointer;
    flex-shrink: 0;
}
.btn-delete-row:hover {
    background: #c0392b;
}
.btn-add {
    background: #27ae60;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
}
.btn-add:hover {
    background: #219a52;
}
.priority-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 12px;
}
.priority-Normal { background: #3498db; color: white; }
.priority-Urgent { background: #f39c12; color: white; }
.priority-Emergency { background: #e74c3c; color: white; }
.signature-preview {
    padding: 15px;
    border: 1px dashed #ccc;
    border-radius: 4px;
    text-align: center;
    background: #fafafa;
}
.signature-preview img {
    max-height: 60px;
}
.admission-box {
    background: #fff3cd;
    border: 1px solid #ffc107;
    border-radius: 6px;
    padding: 15px;
}
.patient-info-bar {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.patient-info-bar h4 {
    margin: 0;
}
@media (max-width: 768px) {
    .patient-info-bar {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    .form-row {
        flex-direction: column;
    }
    .dynamic-row {
        flex-direction: column;
        gap: 15px;
    }
    .dynamic-row .form-group {
        width: 100%;
    }
    .btn-delete-row {
        width: 100%;
        margin-top: 5px;
    }
}
</style>

    <section class="create-prescription-page">
        <h1><i class="fas fa-prescription"></i> নতুন প্রেসক্রিপশন তৈরি করুন</h1>
        
        <div class="prescription-form">
            <div class="patient-info-bar">
                <h4><i class="fas fa-user"></i> রোগী: <?= htmlspecialchars($booking_data['patient_name']) ?></h4>
                <span>Appointment #<?= $appointment_id ?></span>
                <button type="button" class="btn-view-records" onclick="openRecordsModal(<?= $booking_data['user_id'] ?>, <?= $appointment_id ?>)">
                    <i class="fas fa-file-medical"></i> মেডিকেল রেকর্ডস দেখুন
                </button>
            </div>
            
            <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
            
            <form action="create_prescription.php?appointment_id=<?= $appointment_id ?>" method="POST" class="data-form">
                <input type="hidden" name="complete_appointment" value="1">
                
                <!-- Section 1: Diagnosis -->
                <div class="form-section">
                    <h3><i class="fas fa-stethoscope"></i> রোগ নির্ণয় (Diagnosis)</h3>
                    <div class="form-group">
                        <textarea name="diagnosis" rows="3" required placeholder="রোগ নির্ণয় লিখুন..."><?= htmlspecialchars($_POST['diagnosis'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <!-- Section 2: Medicines -->
                <div class="form-section">
                    <h3><i class="fas fa-pills"></i> ঔষধের তালিকা (Rx)</h3>
                    <div id="medicines-container"></div>
                    <button type="button" id="add-medicine-btn" class="btn-add"><i class="fas fa-plus"></i> ঔষধ যোগ করুন</button>
                </div>
                
                <!-- Section 3: Lab Test Recommendations (NEW) -->
                <div class="form-section">
                    <h3><i class="fas fa-flask"></i> ল্যাব টেস্ট রেকমেন্ডেশন (Lab Tests)</h3>
                    <p style="color: #666; font-size: 14px;">প্রয়োজনীয় টেস্ট সিলেক্ট করুন অথবা কাস্টম টেস্ট নাম লিখুন</p>
                    <div id="lab-tests-container"></div>
                    <button type="button" id="add-lab-test-btn" class="btn-add"><i class="fas fa-plus"></i> ল্যাব টেস্ট যোগ করুন</button>
                </div>
                
                <!-- Section 4: Admission Recommendation (NEW) -->
                <div class="form-section">
                    <h3><i class="fas fa-hospital"></i> হাসপাতালে ভর্তি রেকমেন্ডেশন (Admission)</h3>
                    <div class="admission-box">
                        <div class="form-row">
                            <div class="form-group">
                                <label>ভর্তির ধরন</label>
                                <select name="admission[type]" id="admission-type">
                                    <option value="">-- ভর্তি প্রয়োজন নেই --</option>
                                    <option value="Ward">Ward (ওয়ার্ড)</option>
                                    <option value="Cabin">Cabin (কেবিন)</option>
                                    <option value="ICU">ICU (আইসিইউ)</option>
                                    <option value="CCU">CCU (সিসিইউ)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>সম্ভাব্য দিন সংখ্যা</label>
                                <input type="number" name="admission[days]" min="1" max="365" placeholder="দিন">
                            </div>
                            <div class="form-group">
                                <label>প্রায়োরিটি</label>
                                <select name="admission[priority]">
                                    <option value="Normal">Normal</option>
                                    <option value="Urgent">Urgent</option>
                                    <option value="Emergency">Emergency</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>ভর্তির কারণ</label>
                            <textarea name="admission[reason]" rows="2" placeholder="ভর্তির প্রয়োজনীয়তার বিস্তারিত..."></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Section 5: Advice -->
                <div class="form-section">
                    <h3><i class="fas fa-comment-medical"></i> সাধারণ পরামর্শ (Advice)</h3>
                    <div class="form-group">
                        <textarea name="advice" rows="4" placeholder="রোগীকে দেওয়া পরামর্শ..."><?= htmlspecialchars($_POST['advice'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <!-- Section 6: Doctor Signature (NEW) -->
                <div class="form-section">
                    <h3><i class="fas fa-signature"></i> ডাক্তারের স্বাক্ষর (Signature)</h3>
                    <?php if ($signature): ?>
                        <div class="signature-preview">
                            <?php if ($signature['signature_type'] === 'Image' && $signature['signature_image']): ?>
                                <img src="../uploads/signatures/<?= htmlspecialchars($signature['signature_image']) ?>" alt="Doctor Signature">
                            <?php else: ?>
                                <p style="font-family: 'Brush Script MT', cursive; font-size: 28px; margin: 0;">
                                    <?= htmlspecialchars($signature['signature_text'] ?? 'Dr. Signature') ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="form-group" style="margin-top: 15px;">
                            <label>
                                <input type="checkbox" name="include_signature" value="1" checked>
                                প্রেসক্রিপশনে স্বাক্ষর অন্তর্ভুক্ত করুন
                            </label>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            কোন স্বাক্ষর সেট করা নেই। <a href="manage_signature.php">স্বাক্ষর ম্যানেজমেন্ট থেকে যোগ করুন</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="button-container" style="text-align: center; padding: 20px 0;">
                    <button type="submit" name="create_prescription" class="btn btn-primary-action" style="padding: 15px 40px; font-size: 16px;">
                        <i class="fas fa-check-circle"></i> প্রেসক্রিপশন তৈরি করুন
                    </button>
                </div>
            </form>
        </div>
    </section>

<!-- Patient Records Modal -->
<div id="recordsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-file-medical"></i> মেডিকেল রেকর্ডস</h2>
            <span class="close" onclick="document.getElementById('recordsModal').style.display='none'">&times;</span>
        </div>
        <div class="modal-body" id="records-container">
            <div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> লোড হচ্ছে...</div>
        </div>
    </div>
</div>

<style>
/* Modal Styles */
.modal {
    display: none; 
    position: fixed; 
    z-index: 1000; 
    left: 0;
    top: 0;
    width: 100%; 
    height: 100%; 
    overflow: auto; 
    background-color: rgba(0,0,0,0.5); 
}
.modal-content {
    background-color: #fefefe;
    margin: 5% auto; 
    padding: 0;
    border: 1px solid #888;
    width: 80%; 
    max-width: 800px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    animation: slideIn 0.3s;
}
@keyframes slideIn {
    from {transform: translateY(-50px); opacity: 0;}
    to {transform: translateY(0); opacity: 1;}
}
.modal-header {
    padding: 15px 20px;
    background: #667eea;
    color: white;
    border-radius: 12px 12px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.modal-header h2 { margin: 0; font-size: 20px; }
.close { color: white; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
.close:hover { color: #ddd; }
.modal-body { padding: 20px; max-height: 70vh; overflow-y: auto; }

.record-item {
    display: flex;
    align-items: center;
    padding: 15px;
    border-bottom: 1px solid #eee;
    gap: 15px;
}
.record-item:last-child { border-bottom: none; }
.record-icon {
    font-size: 24px;
    color: #3498db;
    background: #e3f2fd;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.record-info { flex: 1; }
.record-info h4 { margin: 0 0 5px 0; color: #333; }
.record-info p { margin: 0; font-size: 13px; color: #777; }
.btn-view-record {
    padding: 8px 15px;
    background: #667eea;
    color: white;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
}
.loading-spinner { text-align: center; padding: 20px; color: #667eea; font-size: 18px; }
.btn-view-records {
    background: #fff;
    color: #667eea;
    border: none;
    padding: 8px 15px;
    border-radius: 20px;
    font-weight: 600;
    cursor: pointer;
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s;
}
.btn-view-records:hover { background: #f0f0f0; transform: translateY(-2px); }
</style>

<script>
function openRecordsModal(patientId, appointmentId) {
    const modal = document.getElementById('recordsModal');
    const container = document.getElementById('records-container');
    modal.style.display = 'block';
    container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> রেকর্ড অনুসন্ধান করা হচ্ছে...</div>';
    
    // Fetch records via AJAX
    fetch(`fetch_patient_records.php?patient_id=${patientId}&appointment_id=${appointmentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.records.length === 0) {
                    container.innerHTML = '<div style="text-align:center; padding:20px; color:#777;"><i class="fas fa-folder-open" style="font-size:30px; margin-bottom:10px;"></i><p>কোনো রেকর্ড পাওয়া যায়নি।</p></div>';
                } else {
                    let html = '';
                    data.records.forEach(record => {
                        html += `
                            <div class="record-item">
                                <div class="record-icon"><i class="fas fa-file-medical"></i></div>
                                <div class="record-info">
                                    <h4>${record.title}</h4>
                                    <p>${record.record_type} &bull; ${record.date_formatted}</p>
                                </div>
                                <a href="../${record.file_path}" target="_blank" class="btn-view-record"><i class="fas fa-eye"></i> দেখুন</a>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                }
            } else {
                container.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="alert alert-danger">রেকর্ড লোড করতে সমস্যা হয়েছে।</div>';
        });
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('recordsModal');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Medicine rows
    const medContainer = document.getElementById('medicines-container');
    const addMedBtn = document.getElementById('add-medicine-btn');
    let medIndex = 0;

    function addMedicineRow() {
        const row = document.createElement('div');
        row.classList.add('dynamic-row');
        row.innerHTML = `
            <div class="form-group" style="flex: 2;"><input type="text" name="medicines[${medIndex}][name]" placeholder="ঔষধের নাম" required></div>
            <div class="form-group"><input type="text" name="medicines[${medIndex}][dosage]" placeholder="মাত্রা (e.g., 1+0+1)"></div>
            <div class="form-group"><input type="text" name="medicines[${medIndex}][duration]" placeholder="সময়কাল (e.g., 7 দিন)"></div>
            <button type="button" class="btn-delete-row"><i class="fas fa-times"></i></button>
        `;
        medContainer.appendChild(row);
        row.querySelector('.btn-delete-row').addEventListener('click', function() { 
            if (medContainer.children.length > 1) row.remove(); 
        });
        medIndex++;
    }

    addMedBtn.addEventListener('click', addMedicineRow);
    addMedicineRow();

    // Lab test rows
    const labContainer = document.getElementById('lab-tests-container');
    const addLabBtn = document.getElementById('add-lab-test-btn');
    let labIndex = 0;

    const labTestsData = <?= json_encode($lab_tests) ?>;
    
    function createLabTestOptions() {
        let options = '<option value="">-- টেস্ট সিলেক্ট করুন --</option>';
        labTestsData.forEach(test => {
            options += `<option value="${test.id}">${test.test_name} (৳${test.price})</option>`;
        });
        return options;
    }

    function addLabTestRow() {
        const row = document.createElement('div');
        row.classList.add('dynamic-row');
        row.innerHTML = `
            <div class="form-group" style="flex: 2;">
                <select name="lab_tests[${labIndex}][test_id]" class="lab-test-select">
                    ${createLabTestOptions()}
                </select>
            </div>
            <div class="form-group">
                <input type="text" name="lab_tests[${labIndex}][custom_name]" placeholder="অথবা কাস্টম টেস্ট নাম">
            </div>
            <div class="form-group">
                <select name="lab_tests[${labIndex}][priority]">
                    <option value="Normal">Normal</option>
                    <option value="Urgent">Urgent</option>
                    <option value="Emergency">Emergency</option>
                </select>
            </div>
            <div class="form-group">
                <input type="text" name="lab_tests[${labIndex}][notes]" placeholder="নোট">
            </div>
            <button type="button" class="btn-delete-row"><i class="fas fa-times"></i></button>
        `;
        labContainer.appendChild(row);
        row.querySelector('.btn-delete-row').addEventListener('click', function() { row.remove(); });
        labIndex++;
    }

    addLabBtn.addEventListener('click', addLabTestRow);
});
</script>

<?php include_once('includes/footer.php'); ?>
