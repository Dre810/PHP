<?php
$host = 'localhost';
$db = 'php';
$user = 'root';      

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
?>
