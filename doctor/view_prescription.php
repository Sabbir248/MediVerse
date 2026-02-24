<?php 
include_once('includes/header.php');

// Check if user is logged in (either doctor or patient)
if (!isset($_SESSION['doctor_id']) && !isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// Check if prescription ID is provided
if (!isset($_GET['id'])) {
    echo "<script>alert('কোনো প্রেসক্রিপশন নির্বাচন করা হয়নি।'); window.history.back();</script>";
    exit();
}

$prescription_id = (int)$_GET['id'];

// --- Fetch Prescription Details ---
$sql_presc = "
    SELECT p.*, a.appointment_date, a.serial_number, u_doc.full_name AS doctor_name, COALESCE(s.name_bn, 'General') AS specialization,
           u_pat.full_name AS patient_name, u_pat.id as patient_id, d.id as doctor_id, u_pat.date_of_birth, u_pat.phone as patient_phone, h.name as hospital_name,
           sig.signature_image, sig.signature_text, sig.signature_type
    FROM vw_active_prescriptions p
    JOIN vw_active_appointments a ON p.booking_id = a.id
    JOIN users u_pat ON a.user_id = u_pat.id
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id
    JOIN doctors d ON ds.doctor_id = d.id
    JOIN users u_doc ON d.user_id = u_doc.id
    LEFT JOIN specializations s ON d.specialization_id = s.id
    LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    LEFT JOIN doctor_signatures sig ON p.doctor_signature_id = sig.id
    WHERE p.id = ?
";
$stmt = $conn->prepare($sql_presc);
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$prescription = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Access Control: Ensure user has permission to view this prescription
if ($prescription) {
    // If logged in as patient (but not as a doctor), ensure it's their prescription
    if ($user_id && !$doctor_id && $prescription['patient_id'] != $user_id) {
        $prescription = null; // Access denied
    }
    // If logged in as doctor, ensure it's their prescription (or they treated the patient)
    // For now, we allow doctors to view any prescription if they have the link (or refine as needed)
    if ($prescription && $doctor_id && $prescription['doctor_id'] != $doctor_id) {
         // Optional: Check if doctor has relationship with patient. For now, strict check:
         // $prescription = null; 
    }
}

if (!$prescription) {
    echo "<script>alert('প্রেসক্রিপশন খুঁজে পাওয়া যায়নি অথবা আপনার এটি দেখার অনুমতি নেই।'); window.history.back();</script>";
    exit();
}

// --- Fetch Medicines for this prescription ---
$sql_meds = "SELECT medicine_name, dosage, duration FROM prescription_medicines WHERE prescription_id = ?";
$stmt_meds = $conn->prepare($sql_meds);
$stmt_meds->bind_param("i", $prescription_id);
$stmt_meds->execute();
$medicines = $stmt_meds->get_result();
$stmt_meds->close();

// Calculate patient's age
$age = 'N/A';
if ($prescription['date_of_birth']) {
    $dob = new DateTime($prescription['date_of_birth']);
    $today = new DateTime('today');
    $age = $dob->diff($today)->y . ' বছর';
}
?>

<style>
    .prescription-page {
        padding: 0;
    }
    
    .prescription-container {
        max-width: 800px;
        margin: 0 auto;
        background: white;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }
    
    .prescription-header {
        background: #f8f9fa;
        border-bottom: 2px solid #2c3e50;
        padding: 25px 30px;
    }
    
    .prescription-header h2 {
        margin: 0;
        font-size: 22px;
        color: #2c3e50;
    }
    
    .prescription-header .specialty {
        margin: 5px 0 0 0;
        color: #7f8c8d;
        font-size: 14px;
    }
    
    .prescription-header .hospital {
        margin: 5px 0 0 0;
        color: #7f8c8d;
        font-size: 14px;
    }
    
    .prescription-actions {
        margin-top: 15px;
    }
    
    .btn-print {
        padding: 8px 16px;
        background: #2c3e50;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 13px;
        transition: background 0.3s ease;
    }
    
    .btn-print:hover {
        background: #1a252f;
    }
    
    .patient-info-bar {
        padding: 15px 30px;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
        font-size: 14px;
        color: #2c3e50;
    }
    
    .patient-info-bar span {
        color: #2c3e50;
    }
    
    .prescription-body {
        padding: 25px 30px;
    }
    
    .section {
        margin-bottom: 25px;
    }
    
    .section:last-child {
        margin-bottom: 0;
    }
    
    .section h3 {
        color: #2c3e50;
        font-size: 16px;
        margin: 0 0 12px 0;
        padding-bottom: 8px;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .section p {
        color: #2c3e50;
        line-height: 1.7;
        margin: 0;
        font-size: 14px;
    }
    
    .medicines-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    
    .medicines-table th {
        background: #2c3e50;
        color: white;
        padding: 10px 12px;
        text-align: left;
        font-weight: 500;
        font-size: 13px;
    }
    
    .medicines-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #e0e0e0;
        color: #2c3e50;
        font-size: 14px;
    }
    
    .medicines-table tr:last-child td {
        border-bottom: none;
    }
    
    .no-medicines {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 5px;
        text-align: center;
        color: #7f8c8d;
        font-size: 14px;
    }
    
    .prescription-footer {
        padding: 20px 30px;
        border-top: 1px solid #e0e0e0;
        text-align: right;
    }
    
    .doctor-signature .name {
        font-size: 16px;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .doctor-signature .title {
        color: #7f8c8d;
        font-size: 13px;
    }
    
    @media print {
        .admin-sidebar, .admin-header, .prescription-actions, .prescription-footer {
            display: none !important;
        }
        
        .admin-main-content {
            margin: 0 !important;
            padding: 0 !important;
        }
        
        .prescription-container {
            box-shadow: none;
            margin: 0;
            border: none;
        }
    }
    
    @media (max-width: 768px) {
        .prescription-header {
            padding: 20px;
            text-align: center;
        }
        
        .patient-info-bar {
            flex-direction: column;
            gap: 10px;
            padding: 15px 20px;
        }
        
        .prescription-body {
            padding: 20px;
        }

        .medicines-table {
            display: block;
            overflow-x: auto;
        }
    }

    @media (max-width: 480px) {
        .prescription-header h2 {
            font-size: 18px;
        }
        
        .doctor-signature {
            text-align: center;
        }
    }
</style>

    <section class="prescription-page">
        
        <a href="patient_history.php?id=<?= $prescription['patient_id'] ?>" class="btn-back" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #f8f9fa; color: #2c3e50; text-decoration: none; border-radius: 5px; margin-bottom: 20px; border: 1px solid #e0e0e0;">
            <i class="fas fa-arrow-left"></i> ফিরে যান
        </a>
        
        <div class="prescription-container">
            <div class="prescription-header">
                <div>
                    <h2><?= htmlspecialchars($prescription['doctor_name']) ?></h2>
                    <p class="specialty"><?= htmlspecialchars($prescription['specialization']) ?></p>
                    <?php if($prescription['hospital_name']): ?>
                        <p class="hospital"><?= htmlspecialchars($prescription['hospital_name']) ?></p>
                    <?php endif; ?>
                </div>
               
                <div class="prescription-actions">
                    <button onclick="window.print()" class="btn-print">
                        <i class="fas fa-print"></i> প্রিন্ট করুন
                    </button>
                </div>
            </div>
            
            <div class="patient-info-bar">
                <span><strong>রোগী:</strong> <?= htmlspecialchars($prescription['patient_name']) ?></span>
                <span><strong>বয়স:</strong> <?= $age ?></span>
                <span><strong>তারিখ:</strong> <?= date("d M, Y", strtotime($prescription['appointment_date'])) ?></span>
                <span><strong>সিরিয়াল:</strong> #<?= $prescription['serial_number'] ?></span>
            </div>

            <div class="prescription-body">
                <div class="section diagnosis-section">
                    <h3>রোগ নির্ণয় (Diagnosis)</h3>
                    <p><?= nl2br(htmlspecialchars($prescription['diagnosis'] ?? 'নির্দেশিত নেই')) ?></p>
                </div>
                
                <div class="section medicine-section">
                    <h3>ঔষধের তালিকা (Rx)</h3>
                    <?php if($medicines && $medicines->num_rows > 0): ?>
                        <table class="medicines-table">
                            <thead>
                                <tr>
                                    <th>ঔষধের নাম</th>
                                    <th>ডোজ</th>
                                    <th>সময়কাল</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($med = $medicines->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($med['medicine_name']) ?></td>
                                    <td><?= htmlspecialchars($med['dosage']) ?></td>
                                    <td><?= htmlspecialchars($med['duration']) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-medicines">কোনো ঔষধ নির্দেশিত নেই</div>
                    <?php endif; ?>
                </div>
                
                <div class="section advice-section">
                    <h3>পরামর্শ (Advice)</h3>
                    <p><?= nl2br(htmlspecialchars($prescription['advice'] ?? 'কোনো পরামর্শ নেই')) ?></p>
                </div>
            </div>
            
            <div class="prescription-footer">
                <div class="doctor-signature">
                    <?php if(!empty($prescription['signature_image']) && $prescription['signature_type'] === 'Image'): ?>
                        <img src="../uploads/signatures/<?= htmlspecialchars($prescription['signature_image']) ?>" style="max-height: 60px; margin-bottom: 5px;" alt="Signature">
                    <?php elseif(!empty($prescription['signature_text'])): ?>
                        <div style="font-family: 'Brush Script MT', cursive; font-size: 24px; color: #2c3e50; margin-bottom: 5px;"><?= htmlspecialchars($prescription['signature_text']) ?></div>
                    <?php endif; ?>
                    
                    <div class="name"><?= htmlspecialchars($prescription['doctor_name']) ?></div>
                    <div class="title"><?= htmlspecialchars($prescription['specialization']) ?></div>
                </div>
            </div>
        </div>
    </section>

<?php
$conn->close();
include_once('includes/footer.php');
?>
