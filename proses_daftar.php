<?php
session_start();

function gagal_daftar($pesan) {
    $_SESSION['pesan_daftar'] = $pesan;
    header('Location: daftar.php');
    exit;
}


// Menghubungkan ke database
require_once __DIR__ . '/konfigurasi/basis_data.php';

// Memastikan data dikirim melalui POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: daftar.php");
    exit;
}

// Mengambil data dari formulir
$nama = trim($_POST['nama_lengkap'] ?? '');
$nim = trim($_POST['nomor_identitas'] ?? '');
$email = trim($_POST['surel'] ?? '');
$password = $_POST['kata_sandi'] ?? '';

// Memeriksa kelengkapan data
if ($nama == "" || $nim == "" || $email == "" || $password == "") {
    gagal_daftar("Semua data wajib diisi.");
}

// Memeriksa format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    gagal_daftar("Format email tidak valid.");
}

if (strlen($password) < 6 || strlen($nama) > 150 || strlen($nim) > 30 || strlen($email) > 150) {
    gagal_daftar("Panjang data tidak valid. Password minimal 6 karakter.");
}

// Memeriksa NIM dan email apakah sudah terdaftar
$cek = mysqli_prepare(
    $koneksi,
    "SELECT id_pengguna FROM pengguna
     WHERE nomor_identitas = ? OR surel = ?"
);

mysqli_stmt_bind_param($cek, "ss", $nim, $email);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);

if (mysqli_stmt_num_rows($cek) > 0) {
    mysqli_stmt_close($cek);
    gagal_daftar("NIM atau email sudah terdaftar.");
}

mysqli_stmt_close($cek);

// Mengamankan password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Menyimpan akun mahasiswa
$query = mysqli_prepare(
    $koneksi,
    "INSERT INTO pengguna
    (nama_lengkap, nomor_identitas, surel, kata_sandi, peran)
    VALUES (?, ?, ?, ?, 'mahasiswa')"
);

mysqli_stmt_bind_param(
    $query,
    "ssss",
    $nama,
    $nim,
    $email,
    $password_hash
);

try {
    mysqli_stmt_execute($query);
} catch (mysqli_sql_exception $e) {
    gagal_daftar("Registrasi gagal. Pastikan NIM dan email belum terdaftar.");
}
$_SESSION['pesan_sukses_login'] = 'Registrasi berhasil. Silakan masuk.';
header('Location: masuk.php');
exit;

mysqli_stmt_close($query);
mysqli_close($koneksi);

?>
