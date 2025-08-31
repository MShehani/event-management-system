<?php
// Database connection details
$host = "localhost";
$db_user = "root";
$db_pass = "";  // change if needed
$db_name = "event_management_system";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
