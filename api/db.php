<?php
// Database connection for PHP backend
// MySQLi connection
$host = 'localhost';
$db = 'api_db';
$user = 'root'; // Change as needed
$pass = '';     // Change as needed
$charset = 'utf8mb4';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'fail', 'message' => 'Database connection failed']);
    exit;
}
$mysqli->set_charset($charset);
?>