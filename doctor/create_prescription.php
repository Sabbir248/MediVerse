<?php
include_once('../includes/db_config.php');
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


$check_stmt = $conn->prepare("SELECT a.id FROM appointments a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE a.id = ? AND ds.doctor_id = ? AND a.status = 'Completed'");
$check_stmt->bind_param("ii", $appointment_id, $doctor_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows === 0) {
    echo "<p class='admin-content'>You do not have permission to create a prescription for this appointment, or it is not marked as completed.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}
$check_stmt->close();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_prescription'])) {
    $diagnosis = $_POST['diagnosis'];
    $advice = $_POST['advice'];
    $medicines = $_POST['medicines'] ?? [];

   
    if (empty($diagnosis) || empty($medicines) || empty($medicines[0]['name'])) {
        $error = "অনুগ্রহ করে রোগ নির্ণয় এবং কমপক্ষে একটি ঔষধ যোগ করুন।";
    } else {
        $conn->begin_transaction();
        try {
           
            $stmt_presc = $conn->prepare("INSERT INTO prescriptions (appointment_id, diagnosis, advice) VALUES (?, ?, ?)");
            $stmt_presc->bind_param("iss", $appointment_id, $diagnosis, $advice);
            $stmt_presc->execute();
            $prescription_id = $stmt_presc->insert_id;

            
            $stmt_med = $conn->prepare("INSERT INTO prescription_medicines (prescription_id, medicine_name, dosage, duration) VALUES (?, ?, ?, ?)");
            foreach ($medicines as $med) {
                if (!empty($med['name'])) {
                    $stmt_med->bind_param("isss", $prescription_id, $med['name'], $med['dosage'], $med['duration']);
                    $stmt_med->execute();
                }
            }

            $conn->commit();
            header("Location: dashboard.php?success=1");
            exit();

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) { 
                $error = "এই অ্যাপয়েন্টমেন্টের জন্য ইতিমধ্যে একটি প্রেসক্রিপশন তৈরি করা আছে।";
            } else {
                $error = "একটি ডেটাবেস ত্রুটি ঘটেছে: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>নতুন প্রেসক্রিপশন তৈরি করুন</h1>
        
        <div class="form-container">
            <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
            <form action="create_prescription.php?appointment_id=<?= $appointment_id ?>" method="POST" class="data-form">
                <div class="form-group">
                    <label>রোগ নির্ণয় (Diagnosis)</label>
                    <textarea name="diagnosis" rows="3" required></textarea>
                </div>
                
                <hr style="margin: 20px 0;">
                
                <h3>ঔষধের তালিকা (Rx)</h3>
                <div id="medicines-container">
                    
                </div>
                <button type="button" id="add-medicine-btn" class="btn btn-secondary">ঔষধ যোগ করুন +</button>
                
                <hr style="margin: 20px 0;">

                <div class="form-group">
                    <label>সাধারণ পরামর্শ (Advice)</label>
                    <textarea name="advice" rows="4"></textarea>
                </div>

                <div class="button-container">
                    <button type="submit" name="create_prescription" class="btn btn-primary-action">প্রেসক্রিপশন তৈরি করুন</button>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('medicines-container');
    const addBtn = document.getElementById('add-medicine-btn');
    let medicineIndex = 0;

    function addMedicineRow() {
        const row = document.createElement('div');
        row.classList.add('form-row', 'medicine-row');
        row.innerHTML = `
            <div class="form-group"><input type="text" name="medicines[${medicineIndex}][name]" placeholder="ঔষধের নাম" required></div>
            <div class="form-group"><input type="text" name="medicines[${medicineIndex}][dosage]" placeholder="মাত্রা (e.g., 1+0+1)"></div>
            <div class="form-group"><input type="text" name="medicines[${medicineIndex}][duration]" placeholder="সময়কাল (e.g., 7 days)"></div>
            <button type="button" class="btn-delete-row">✕</button>
        `;
        container.appendChild(row);
        
        row.querySelector('.btn-delete-row').addEventListener('click', function() { row.remove(); });
        
        medicineIndex++;
    }

    addBtn.addEventListener('click', addMedicineRow);
    addMedicineRow(); // Add the first row initially
});
</script>

<?php include_once('includes/footer.php'); ?>
