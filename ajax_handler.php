<?php
include_once('includes/db_config.php');
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    // --- THIS IS THE KEY CHANGE ---
    case 'find_branches_for_test':
        $test_id = (int)($_GET['test_id'] ?? 0);
        $branches = [];
        if ($test_id > 0) {
            // Find branches where the selected test is available and active
            $sql = "
                SELECT 
                    hb.id, 
                    CONCAT(h.name, ' - ', hb.branch_name) as name 
                FROM branch_lab_tests blt
                JOIN hospital_branches hb ON blt.branch_id = hb.id
                JOIN hospitals h ON hb.hospital_id = h.id
                WHERE 
                    blt.test_id = ? 
                    AND blt.is_available = 1 
                    AND hb.status = 'Active' 
                    AND h.status = 'Active'
                ORDER BY h.name, hb.branch_name
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $test_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $branches = $result->fetch_all(MYSQLI_ASSOC);
        }
        echo json_encode($branches);
        break;

    // --- This part remains the same ---
    case 'find_dates_for_lab':
        $branch_id = (int)($_GET['branch_id'] ?? 0);
        $dates = [];
        if ($branch_id > 0) {
            $sql = "SELECT DISTINCT day_of_week FROM lab_schedules WHERE branch_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $branch_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $scheduled_days = [];
            while ($row = $result->fetch_assoc()) { $scheduled_days[] = $row['day_of_week']; }
            
            if (!empty($scheduled_days)) {
                for ($i = 0; $i < 14; $i++) {
                    $date = new DateTime();
                    $date->modify("+$i day");
                    $day_name = $date->format('l');
                    if (in_array($day_name, $scheduled_days)) {
                        $dates[] = ['value' => $date->format('Y-m-d'), 'name' => $date->format('d F, Y (l)')];
                    }
                    if(count($dates) >= 7) break;
                }
            }
        }
        echo json_encode($dates);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}

$conn->close();
?>
