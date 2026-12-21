<?php
// config.php - database connection (MySQLi)
mysqli_report(MYSQLI_REPORT_OFF);   // return errors instead of throwing exceptions

$conn = new mysqli("localhost", "root", "", "campuscare");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
