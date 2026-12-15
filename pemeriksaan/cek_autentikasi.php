<?php

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa apakah pengguna sudah login
if (!isset($_SESSION['id_pengguna'])) {

    // Jika belum login, kembali ke halaman login
    header("Location: /rams/masuk.php");
    exit;
}

?>
