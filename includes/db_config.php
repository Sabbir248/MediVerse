<?php
// Database Configuration for MediVerse 2.0

// Define database parameters
define('DB_HOST', 'localhost');
define('DB_USER', 'root');     // Your XAMPP default user
define('DB_PASS', '');         // Your XAMPP default password
define('DB_NAME', 'MediVerse2_0'); // Your database name
define('DB_PORT', 3306);       // --- THIS IS THE NEW AND IMPORTANT LINE ---

// --- Create a new MySQLi connection with the specified port ---
// We pass the new DB_PORT variable as the 5th parameter to the mysqli constructor
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Check if the connection failed
if ($conn->connect_error) {
    // If connection fails, stop the script and show a detailed, user-friendly error
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set the character set to utf8mb4 for full Bangla and emoji support
$conn->set_charset("utf8mb4");
?>
