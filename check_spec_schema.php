<?php
require_once('includes/db_config.php');

$result = $conn->query("DESCRIBE symptom_specialization_mapping");
while ($row = $result->fetch_assoc()) {
    print_r($row);
    echo "\n";
}
?>
