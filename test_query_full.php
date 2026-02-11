<?php
include_once('includes/db_config.php');
$doc_name_query = 'Badrul Alam';
$search_param = "%$doc_name_query%";
$stmt = $conn->prepare("
    SELECT u.full_name, s.name_bn as specialization_bn, s.name_en as specialization_en, 
           h.name as hospital_name, hb.branch_name, AVG(r.rating) as avg_rating
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    LEFT JOIN specializations s ON d.specialization_id = s.id 
    LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id 
    LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id 
    LEFT JOIN hospitals h ON hb.hospital_id = h.id 
    LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor' 
    WHERE u.full_name LIKE ? AND d.is_verified = 1
    GROUP BY d.id
    ORDER BY u.full_name
");
$stmt->bind_param("s", $search_param);
$stmt->execute();
$res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo "FULL_QUERY_TEST_RESULT\n";
echo "<pre>";
print_r($res);
echo "</pre>";
?>
