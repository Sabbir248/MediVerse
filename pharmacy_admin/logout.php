<?php
session_start();
session_unset();
session_destroy();
header("Location: ../pharmacy_login.php");
exit();
?>
