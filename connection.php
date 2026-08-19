<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student_db"; // Change this to your database name

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>