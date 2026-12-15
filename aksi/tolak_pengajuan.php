<?php

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../media/fungsi_media.php';

media_wajib_post_csrf('media/pengajuan.php');

$id_pengajuan = (int)($_POST['id_pengajuan'] ?? 0);
$id_pemeriksa = (int)$_SESSION['id_pengguna'];


// 1. Pastikan pengajuan ada
$pengajuan = media_ambil_satu($koneksi, 'SELECT id_pengajuan, status, tautan_bukti FROM pengajuan WHERE id_pengajuan = ?', 'i', [$id_pengajuan]);
if (!$pengajuan) {
    media_pesan('gagal', 'Pengajuan tidak ditemukan.');
    media_alihkan('media/pengajuan.php');
}


// 2. Validasi input
$alasan_dipilih = array_values(array_intersect(array_keys(MEDIA_ALASAN_TOLAK), (array)($_POST['alasan'] ?? [])));
$catatan = trim((string)($_POST['catatan'] ?? ''));
$hasil_akses = (string)($_POST['hasil_akses'] ?? '');

$galat = media_validasi_pemeriksaan($id_pengajuan, $pengajuan['tautan_bukti'], $_POST);

if (!$alasan_dipilih) {
    $galat[] = 'Pilih minimal satu alasan penolakan.';
}
if (in_array('lainnya', $alasan_dipilih, true) && mb_strlen($catatan) < 10) {
    $galat[] = 'Jelaskan "Alasan lainnya" pada catatan tambahan (minimal 10 karakter).';
}
if (mb_strlen($catatan) > 1000) {
    $galat[] = 'Catatan tambahan maksimal 1000 karakter.';
}

if ($galat) {
    media_kembali_dengan_galat($id_pengajuan, $galat, $_POST);
}


// 3. Susun catatan riwayat (alasan + hasil pemeriksaan + catatan petugas)
$teks_catatan = 'Alasan: ' . implode('; ', array_map(fn($k) => MEDIA_ALASAN_TOLAK[$k], $alasan_dipilih)) . '.'
    . "\nHasil pemeriksaan tautan: " . (MEDIA_HASIL_AKSES[$hasil_akses] ?? MEDIA_HASIL_AKSES['tidak_dapat']) . '.';
if ($catatan !== '') {
    $teks_catatan .= "\nCatatan petugas: " . $catatan;
}


// 4. Simpan dalam satu transaksi
mysqli_begin_transaction($koneksi);
try {
    // Kunci baris lalu periksa status AKTUAL (mencegah dua petugas memutuskan bersamaan)
    $kini = media_ambil_satu($koneksi, 'SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE', 'i', [$id_pengajuan]);
    if (!$kini || $kini['status'] !== 'terkirim') {
        throw new RuntimeException('Pengajuan sudah tidak berstatus Terkirim (mungkin baru saja diputuskan petugas lain).');
    }

    media_jalankan($koneksi,
        "INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan, diperiksa_pada)
         VALUES (?, ?, 'tolak', ?, NOW())",
        'iis', [$id_pengajuan, $id_pemeriksa, $teks_catatan]);

    media_jalankan($koneksi,
        "UPDATE pengajuan SET status = 'tolak' WHERE id_pengajuan = ? AND status = 'terkirim'",
        'i', [$id_pengajuan]);

    mysqli_commit($koneksi);

    unset($_SESSION['bukti_dibuka'][$id_pengajuan]);
    media_pesan('sukses', 'Pengajuan #' . $id_pengajuan . ' ditolak. Alasan sudah dicatat di riwayat verifikasi.');

} catch (RuntimeException $e) {
    mysqli_rollback($koneksi);
    media_pesan('gagal', $e->getMessage());
} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    media_pesan('gagal', 'Terjadi kesalahan pada basis data. Penolakan dibatalkan.');
}

media_alihkan('media/detail_pengajuan.php?id=' . $id_pengajuan);
