
<?php

$peran = $_SESSION['peran'] ?? 'publik';
$nama = $_SESSION['nama_lengkap'] ?? 'Pengunjung';
$menu_aktif = $menu_aktif ?? '';
$inisial = strtoupper(substr(trim($nama), 0, 1));
$label_peran = $peran === 'media' ? 'Tim Media' : ucfirst($peran);

// Daftar ikon SVG
$ikon = [
    'dashboard' => 'M3 3H10V10H3Z M14 3H21V10H14Z M3 14H10V21H3Z M14 14H21V21H14Z',
    'tambah' => 'M14 2H6A2 2 0 0 0 4 4V20A2 2 0 0 0 6 22H18A2 2 0 0 0 20 20V8Z M14 2V8H20 M12 11V17 M9 14H15',
    'pengajuan' => 'M6 3H18V21H6Z M9 8H15 M9 12H15 M9 16H15',
    'riwayat' => 'M8 3H16V10A4 4 0 0 1 8 10Z M8 5H4V8A4 4 0 0 0 8 12 M16 5H20V8A4 4 0 0 1 16 12 M12 14V21 M8 21H16',
    'profil' => 'M16 7A4 4 0 1 1 8 7A4 4 0 1 1 16 7 M4 21V19A6 6 0 0 1 10 13H14A6 6 0 0 1 20 19V21',
    'pengguna' => 'M16 7A4 4 0 1 1 8 7A4 4 0 1 1 16 7 M4 21V19A6 6 0 0 1 10 13H14A6 6 0 0 1 20 19V21 M19 4A4 4 0 0 1 19 12 M21 15Q23 17 23 21',
    'publikasi' => 'M3 10V14H7L19 20V4L7 10Z M7 14L9 21H12L10 15',
    'laporan' => 'M3 3V21H21 M8 16V12 M13 16V8 M18 16V5',
    'beranda' => 'M3 10L12 3L21 10 M5 9V21H19V9 M9 21V14H15V21',
    'masuk' => 'M14 4H20V20H14 M3 12H15 M11 8L15 12L11 16',
    'daftar' => 'M15 6A4 4 0 1 1 7 6A4 4 0 1 1 15 6 M3 21V18A6 6 0 0 1 9 12H13 M19 13V21 M15 17H23',
    'keluar' => 'M10 4H4V20H10 M9 12H21 M17 8L21 12L17 16'
];

// Menu berdasarkan peran pengguna
if ($peran === 'mahasiswa') {

    $judul_menu = 'MENU MAHASISWA';

    $menu = [
        ['dashboard', 'Dashboard', '/mahasiswa/dasbor.php'],
        ['tambah', 'Pengajuan Baru', '/mahasiswa/tambah_pengajuan.php'],
        ['pengajuan', 'Pengajuan Saya', '/mahasiswa/pengajuan.php'],
        ['riwayat', 'Riwayat Prestasi', '/mahasiswa/pengajuan.php?status=terbit'],
        ['profil', 'Profil Saya', '/mahasiswa/profil.php'],
        ['keluar', 'Keluar', '/keluar.php']
    ];

} elseif ($peran === 'media') {

    $judul_menu = 'MENU TIM MEDIA';

    $menu = [
        ['dashboard', 'Dashboard', '/media/dasbor.php'],
        ['pengajuan', 'Daftar Pengajuan', '/media/pengajuan.php'],
        ['publikasi', 'Publikasi', '/media/publikasi.php'],
        ['pengguna', 'Pengguna', '/media/pengguna.php'],
        ['laporan', 'Rekapitulasi', '/media/laporan.php'],
        ['keluar', 'Keluar', '/keluar.php']
    ];

} else {

    $judul_menu = 'MENU PUBLIK';

    $menu = [
        ['beranda', 'Beranda', '/index.php'],
        ['masuk', 'Masuk', '/masuk.php'],
        ['daftar', 'Registrasi', '/daftar.php']
    ];

}

// Menyesuaikan menu aktif pada riwayat prestasi
if ($peran === 'mahasiswa' &&
    $menu_aktif === 'pengajuan' &&
    ($_GET['status'] ?? '') === 'terbit') {

    $menu_aktif = 'riwayat';
}

?>

<div class="rams-layout">

    <!-- SIDEBAR -->
    <aside class="rams-sidebar" id="ramsSidebar">

        <button type="button"
                class="rams-sidebar-close"
                aria-label="Tutup menu">
            &times;
        </button>

        <!-- IDENTITAS WEBSITE -->
        <a href="<?php echo RAMS_BASE_URL; ?>/index.php"
           class="rams-brand">

            <div class="rams-brand-logo">R</div>

            <div class="rams-brand-text">
                <strong>RAMS</strong>
                <small>Recognition and Achievement Management System</small>
            </div>

        </a>

        <!-- IDENTITAS PENGGUNA -->
        <div class="rams-sidebar-user">

            <div class="rams-avatar">
                <?php echo htmlspecialchars($inisial); ?>
            </div>

            <div>
                <strong>
                    <?php echo htmlspecialchars($nama); ?>
                </strong>

                <small>
                    <?php echo htmlspecialchars($label_peran); ?>
                </small>
            </div>

        </div>

        <!-- MENU NAVIGASI -->
        <nav class="rams-nav">

            <p class="rams-nav-title">
                <?php echo $judul_menu; ?>
            </p>

            <?php foreach ($menu as $item): ?>

                <a href="<?php echo RAMS_BASE_URL . $item[2]; ?>"
                   class="rams-nav-link <?php echo $menu_aktif === $item[0] ? 'aktif' : ''; ?>">

                    <svg width="18"
                         height="18"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         style="flex-shrink: 0;"
                         aria-hidden="true">

                        <path d="<?php echo $ikon[$item[0]]; ?>"/>

                    </svg>

                    <?php echo $item[1]; ?>

                </a>

            <?php endforeach; ?>

        </nav>

    </aside>

    <!-- BAGIAN KONTEN -->
    <div class="rams-main-wrapper">

        <!-- TOPBAR -->
        <header class="rams-topbar">

            <button type="button"
                    class="rams-menu-toggle"
                    id="ramsSidebarToggle"
                    aria-label="Buka menu"
                    aria-controls="ramsSidebar"
                    aria-expanded="false">

                <svg width="20"
                     height="20"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     aria-hidden="true">

                    <path d="M4 6H20 M4 12H20 M4 18H20"/>

                </svg>

            </button>

            <div class="rams-topbar-title">
                Recognition and Achievement Management System
            </div>

            <!-- AVATAR DAN NAMA PENGGUNA -->
            <div class="rams-topbar-user">

                <span class="rams-avatar rams-avatar-topbar"
                      style="width:32px; height:32px; font-size:13px;
                             background:#EEF3F8; color:#16365F;">

                    <?php echo htmlspecialchars($inisial); ?>

                </span>

                <strong>
                    <?php echo htmlspecialchars($nama); ?>
                </strong>

            </div>

        </header>

        <!-- KONTEN HALAMAN -->
        <main class="rams-content">
