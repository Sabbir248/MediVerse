<?php
include_once('includes/db_config.php');
echo "DEBUG_START_HERE\n";
$res = $conn->query("DESCRIBE doctors")->fetch_all(MYSQLI_ASSOC);
echo "<pre>";
print_r($res);
echo "</pre>";
?>
