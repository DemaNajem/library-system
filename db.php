<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "library_db");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

define("EMPLOYEE_CODE", "LIB2026");   // employee verification code
define("FINE_PER_DAY", 0.15);         // late fee per day (JOD)
define("LOAN_DAYS", 14);

function check_login($role) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != $role) {
        header("Location: login.php");
        exit;
    }
}

function e($text) {
    return htmlspecialchars($text ?? '');
}
?>
