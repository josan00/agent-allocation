<?php
// Database Configuration
// IMPORTANT: Update these values with your actual database credentials

$host = "localhost";
$db   = "database_name";
$user = "db_user";
$pass = "db_password";

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        error_log("DB Connection Error: " . $conn->connect_error);
        die("Connection failed: " . $conn->connect_error);
    }
    
    error_log("DB Connection successful to " . DB_NAME);
    return $conn;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
