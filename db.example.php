<?php

$host = "localhost";
$user = "root";
$password = "YOUR_MYSQL_PASSWORD";
$database = "YOUR_DATABASE_NAME";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

?>