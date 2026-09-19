<?php
$host = "localhost";
$user = "root"; // XAMPP default username
$pass = "Sanika@123"; // XAMPP default password is empty
$db = "donation_db"; // Change this to your actual database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
