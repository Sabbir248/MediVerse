<?php
include_once('includes/db_config.php');

$sql = file_get_contents('insert_lab_tests.sql');

if ($conn->multi_query($sql)) {
    echo "Lab tests inserted successfully.";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
