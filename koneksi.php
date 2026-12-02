<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_labaku";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}


define('AUTH_CODE_TOKO', 'LABAKU PUNYA YASSAR');

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>
