<?php

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Alamat dasar website
if (!defined('RAMS_BASE_URL')) {
    define('RAMS_BASE_URL', '/rams');
}

// Judul halaman
$judul_halaman = $judul_halaman ?? 'RAMS';

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($judul_halaman); ?> | RAMS</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Global -->
    <link rel="stylesheet" href="<?php echo RAMS_BASE_URL; ?>/aset/css/gaya.css?v=2">
    <?php if (($_SESSION['peran'] ?? '') === 'media'): ?>
        <link rel="stylesheet" href="<?php echo RAMS_BASE_URL; ?>/aset/css/media.css?v=2">
    <?php endif; ?>

</head>

<body>
