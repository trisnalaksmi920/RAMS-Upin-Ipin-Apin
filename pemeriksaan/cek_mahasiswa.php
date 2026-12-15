<?php
// Memeriksa autentikasi dan memastikan peran adalah mahasiswa
require_once __DIR__ . '/cek_autentikasi.php';

if (($_SESSION['peran'] ?? '') !== 'mahasiswa') {
    http_response_code(403);
    exit("Akses ditolak! Halaman ini khusus untuk Mahasiswa.");
}

// Helper format tampilan & aturan pasangan kategori-subkategori sesuai spesifikasi RAMS
if (!function_exists('rams_daftar_kategori')) {
    function rams_daftar_kategori(): array {
        return [
            'akademik' => [
                'Kompetisi Pemrograman',
                'Karya Tulis Ilmiah',
                'Olimpiade',
                'Desain UI/UX',
                'Penghargaan Makalah Terbaik',
                'Inovasi'
            ],
            'nonakademik' => [
                'Olahraga',
                'Seni dan Budaya',
                'Kewirausahaan',
                'Kepemimpinan',
                'Minat dan Bakat'
            ]
        ];
    }
}

if (!function_exists('rams_daftar_tingkat')) {
    function rams_daftar_tingkat(): array {
        return [
            'institusi' => 'Institusi',
            'kabupaten_kota' => 'Kabupaten / Kota',
            'provinsi' => 'Provinsi',
            'nasional' => 'Nasional',
            'internasional' => 'Internasional'
        ];
    }
}

if (!function_exists('rams_label_status')) {
    function rams_label_status(string $status): string {
        $map = [
            'terkirim' => 'Terkirim',
            'tolak'    => 'Tolak',
            'terbit'   => 'Terbit'
        ];
        return $map[$status] ?? ucfirst($status);
    }
}

if (!function_exists('rams_esc')) {
    function rams_esc($val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    }
}

// Mengecek apakah pengajuan berstatus 'terkirim' masih bisa diubah/dihapus (belum memiliki riwayat keputusan Tim Media)
if (!function_exists('rams_jumlah_riwayat')) {
    function rams_jumlah_riwayat(mysqli $koneksi, int $id_pengajuan): int {
        $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM riwayat_verifikasi WHERE id_pengajuan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_pengajuan);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
        return (int)($row['total'] ?? 0);
    }
}
?>
