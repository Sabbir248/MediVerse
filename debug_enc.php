<?php
include_once('includes/db_config.php');
header('Content-Type: text/plain; charset=utf-8');

echo "Character set: " . $conn->character_set_name() . "\n\n";

$result = $conn->query("SELECT * FROM hospital_services LIMIT 10");
while ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . "\n";
    echo "Name (EN): " . $row['service_name'] . "\n";
    echo "Name (BN): " . $row['service_name_bn'] . "\n";
    echo "Icon: " . $row['icon'] . "\n";
    echo "--------------------------\n";
}
?>
