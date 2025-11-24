<?php
// Define database connection constants
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');           // CHANGE THIS TO YOUR DATABASE USERNAME
define('DB_PASSWORD', '');               // CHANGE THIS TO YOUR DATABASE PASSWORD
define('DB_NAME', 'cloud_base_sms_db');

// Attempt to establish MySQL connection
// We are using the procedural mysqli approach
$con = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);


// Check connection
if ($con === false) {
    die("ERROR: Could not connect to database. " . mysqli_connect_error());
}

// Optional: Set character set
mysqli_set_charset($con, "utf8");

// *** NEW: Enable transaction handling ***
mysqli_autocommit($con, false); // Set autocommit mode off for manual transactions

// Start the session for user authentication
session_start();
?>