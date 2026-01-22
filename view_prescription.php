<?php
// Define base path for reliable includes
define('BASE_PATH', __DIR__ . '/');

include_once(BASE_PATH . 'includes/db_config.php');
include_once(BASE_PATH . 'includes/header.php');

// Security Check: Ensure user is logged in and an ID is provided
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$prescription_id = (int)$_GET['id'];

// --- Fetch Prescription Details, ensuring it belongs to the logged-in user ---
$sql_presc = "
    SELECT p.*, a.appointment_date, u_doc.full_name AS doctor_name, s.name_bn AS specialization,
           u_pat.full_name AS patient_name, u_pat.date_of_birth
    FROM prescriptions p
    JOIN appointments a ON p.appointment_id = a.id
    JOIN users u_pat ON a.patient_id = u_pat.id
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id
    JOIN doctors d ON ds.doctor_id = d.id
    JOIN users u_doc ON d.user_id = u_doc.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE p.id = ? AND a.patient_id = ?
";
$stmt = $conn->prepare($sql_presc);
$stmt->bind_param("ii", $prescription_id, $user_id);
$stmt->execute();
$prescription = $stmt->get_result()->fetch_assoc();

if (!$prescription) {
    echo "<p class='container'>প্রেসক্রিপশন খুঁজে পাওয়া যায়নি অথবা এটি দেখার অনুমতি আপনার নেই।</p>";
    include_once(BASE_PATH . 'includes/footer.php');
    exit();
}

// --- Fetch Medicines for this prescription ---
$sql_meds = "SELECT * FROM prescription_medicines WHERE prescription_id = ?";
$stmt_meds = $conn->prepare($sql_meds);
$stmt_meds->bind_param("i", $prescription_id);
$stmt_meds->execute();
$medicines = $stmt_meds->get_result();

// Calculate patient's age
$age = 'N/A';
if ($prescription['date_of_birth']) {
    $dob = new DateTime($prescription['date_of_birth']);
    $today = new DateTime('today');
    $age = $dob->diff($today)->y . ' বছর';
}
?>

<main>
    <div class="prescription-container">
        <div class="prescription-header">
            <div>
                <h2><?= htmlspecialchars($prescription['doctor_name']) ?></h2>
                <p><?= htmlspecialchars($prescription['specialization']) ?></p>
            </div>
           
            <div class="prescription-actions">
                <button onclick="window.print()" class="btn btn-print">🖨️ প্রিন্ট করুন</button>
            </div>
        </div>
        
        <div class="patient-info-bar">
            <span><strong>রোগী:</strong> <?= htmlspecialchars($prescription['patient_name']) ?></span>
            <span><strong>বয়স:</strong> <?= $age ?></span>
            <span><strong>তারিখ:</strong> <?= date("d M, Y", strtotime($prescription['appointment_date'])) ?></span>
        </div>

        <div class="prescription-body">
            <div class="section diagnosis-section">
                <h3>রোগ নির্ণয় (Diagnosis)</h3>
                <p><?= nl2br(htmlspecialchars($prescription['diagnosis'])) ?></p>
            </div>
            <div class="section medicine-section">
                <h3>ঔষধের তালিকা (Rx)</h3>
                <table class="medicines-table">
                    <?php while($med = $medicines->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($med['medicine_name']) ?></strong></td>
                        <td><?= htmlspecialchars($med['dosage']) ?></td>
                        <td><?= htmlspecialchars($med['duration']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
            <div class="section advice-section">
                <h3>পরামর্শ (Advice)</h3>
                <p><?= nl2br(htmlspecialchars($prescription['advice'])) ?></p>
            </div>
        </div>
    </div>
</main>

<?php
$conn->close();

echo '<div class="hide-in-print">';
include_once(BASE_PATH . 'includes/footer.php');
echo '</div>';
?>
