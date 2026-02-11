<?php
require_once('includes/db_config.php');

// Check table schema for 'status' column
$result = $conn->query("SHOW COLUMNS FROM hospital_branches LIKE 'status'");
$row = $result->fetch_assoc();

echo "Column Type: " . $row['Type'] . "<br>";

// Check current values
$result = $conn->query("SELECT id, status FROM hospital_branches WHERE status NOT IN ('Active', 'Pending', 'Rejected')");
echo "Rows with weird status:<br>";
while($r = $result->fetch_assoc()) {
    echo "ID: " . $r['id'] . " - Status: '" . $r['status'] . "'<br>";
}
?>
