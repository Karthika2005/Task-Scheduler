<?php
// ============================================
// Database Configuration
// Update these values to match your MySQL setup
// (default XAMPP/WAMP values shown below)
// ============================================

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "task_scheduler";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error .
        "<br>Make sure MySQL is running and you have created the database using database.sql");
}

session_start();
?>