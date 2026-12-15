<?php
// Alamat folder aplikasi di localhost.
if (!defined('RAMS_BASE_URL')) {
    define('RAMS_BASE_URL', '/rams');
}
date_default_timezone_set('Asia/Makassar');

// Pengaturan koneksi database
$host = "localhost";
$username = "root";
$password = "";
$database = "rams";

// Menghubungkan PHP dengan MySQL
$koneksi = mysqli_connect(
    $host,
    $username,
    $password,
    $database
);

// Memeriksa koneksi
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Mengatur karakter database
mysqli_set_charset($koneksi, "utf8mb4");
?>
