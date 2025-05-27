<?php
$host = 'mysql-server';
$user = 'root';
$pass = 'root';
$dbname = 'pttkyc';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
