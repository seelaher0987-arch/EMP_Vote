<?php
// Default XAMPP MySQL credentials: user "root", empty password.
// Change these if you've set a MySQL password.
$host = 'localhost';
$db   = 'employee_feedback';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json');
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}

$conn->set_charset('utf8mb4');