<?php
// db.php
$DB_HOST = 'localhost';
$DB_NAME = 'hrmsv1';   // change if you used another name
$DB_USER = 'root';            // change if needed
$DB_PASS = '';                // change if needed

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed');
}
$conn->set_charset('utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
