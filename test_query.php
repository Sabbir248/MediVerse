<?php
include_once('includes/db_config.php');
$doc_name_query = 'Badrul Alam';
$search_param = "%$doc_name_query%";
$stmt = $conn->prepare("
    SELECT u.full_name, d.is_verified
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    WHERE u.full_name LIKE ? AND d.is_verified = 1
");
$stmt->bind_param("s", $search_param);
$stmt->execute();
$res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo "TEST_RESULT_FOR_INDEX_1\n";
echo "<pre>";
print_r($res);
echo "</pre>";

$stmt2 = $conn->prepare("
    SELECT u.full_name, d.is_verified
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    WHERE u.full_name LIKE ? AND d.is_verified = 'Verified'
");
$stmt2->bind_param("s", $search_param);
$stmt2->execute();
$res2 = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
echo "TEST_RESULT_FOR_STRING_VERIFIED\n";
echo "<pre>";
print_r($res2);
echo "</pre>";
?>
