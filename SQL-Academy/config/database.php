<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "rejohn_sql_learning";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
