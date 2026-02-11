<?php
include_once('../includes/db_config.php');
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['doctor_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['patient_id']) || !isset($_GET['appointment_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit();
}

$doctor_id = $_SESSION['doctor_id'];
$patient_id = (int)$_GET['patient_id'];
$appointment_id = (int)$_GET['appointment_id'];

// --- SECURITY CHECK ---
// Validate that this doctor has an active (InProgress) or recently completed appointment with this patient
// We allow 'Completed' status so doctors can still view records while writiuing prescription even if they clicked 'Complete' (though in our flow 'Complete' redirects away, but good for safety)
// Crucially, we check if the appointment belongs to this doctor.
$check_stmt = $conn->prepare("
    SELECT a.id 
    FROM bookings a 
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id 
    WHERE a.id = ? AND a.user_id = ? AND ds.doctor_id = ? AND a.status IN ('InProgress', 'Completed')
");
$check_stmt->bind_param("iii", $appointment_id, $patient_id, $doctor_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: No active appointment found.']);
    exit();
}

// --- FETCH RECORDS ---
// We fetch records uploaded by the patient or other doctors
$sql = "SELECT title, record_type, file_path, record_date FROM medical_records WHERE user_id = ? AND deleted_at IS NULL ORDER BY record_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

$records = [];
while ($row = $result->fetch_assoc()) {
    $row['date_formatted'] = date('d M, Y', strtotime($row['record_date']));
    $records[] = $row;
}

echo json_encode(['success' => true, 'records' => $records]);
?>
