<?php
include_once('includes/db_config.php');
$res = $conn->query("DESCRIBE doctors")->fetch_all(MYSQLI_ASSOC);
echo "SCHEMA_DEBUG_OUTPUT\n";
echo "<pre>";
print_r($res);
echo "</pre>";
?>
