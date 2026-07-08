<?php
// koneksi.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "lapo_borek"; // Sesuai dengan nama di phpMyAdmin Anda

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>