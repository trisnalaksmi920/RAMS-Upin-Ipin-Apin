<?php
/**
 * =====================================
 * RAMS - DASHBOARD TIM MEDIA
 * =====================================
 * Mengikuti referensi dosen: 4 kartu statistik (Total, Terkirim, Tolak, Terbit)
 * dan tabel Pengajuan Terbaru (No., Nama Mahasiswa, Judul Prestasi,
 * Tanggal Pengajuan, Status, Aksi). Tambahan: antrean pemeriksaan dan
 * ringkasan per tingkat. Semua data dinamis dari database.
 */

// 1. Proteksi: hanya Tim Media (cek login + peran di sisi server)
require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/fungsi_media.php';

$judul_halaman = 'Dashboard Tim Media';
$menu_aktif = 'dashboard';


// 2. Statistik seluruh pengajuan (satu kueri)
$statistik = media_ambil_satu($koneksi, "
    SELECT COUNT(*)                  AS total,
           COALESCE(SUM(status = 'terkirim'), 0) AS terkirim,
           COALESCE(SUM(status = 'tolak'), 0)    AS tolak,
           COALESCE(SUM(status = 'terbit'), 0)   AS terbit
    FROM pengajuan
");


// 3. Lima pengajuan terbaru
$terbaru = media_ambil_semua($koneksi, "
    SELECT p.id_pengajuan, p.judul, p.status, p.dibuat_pada,
           u.nama_lengkap, u.nomor_identitas
    FROM pengajuan p
    INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC
    LIMIT 5
");


// 4. Antrean pemeriksaan: status terkirim, yang paling lama menunggu di atas
$antrean = media_ambil_semua($koneksi, "
    SELECT p.id_pengajuan, p.judul, u.nama_lengkap,
           GREATEST(0, DATEDIFF(CURDATE(), DATE(p.diubah_pada))) AS lama_hari
    FROM pengajuan p
    INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    WHERE p.status = 'terkirim'
    ORDER BY p.diubah_pada ASC
    LIMIT 5
");


// 5. Jumlah pengajuan per tingkat (urut sesuai ENUM)
$per_tingkat_db = media_ambil_semua($koneksi, "
    SELECT tingkat_kegiatan, COUNT(*) AS jumlah
    FROM pengajuan
    GROUP BY tingkat_kegiatan
");
$per_tingkat = array_fill_keys(array_keys(MEDIA_TINGKAT), 0);
foreach ($per_tingkat_db as $baris) {
    $per_tingkat[$baris['tingkat_kegiatan']] = (int)$baris['jumlah'];
}
$maks_tingkat = max(1, max($per_tingkat));


// 6. Data kartu statistik
$kartu = [
    ['total',    'Total',    'tumpuk',  (int)$statistik['total'],    ''],
    ['terkirim', 'Terkirim', 'kirim',   (int)$statistik['terkirim'], '?status=terkirim'],
    ['tolak',    'Tolak',    'silang',  (int)$statistik['tolak'],    '?status=tolak'],
    ['terbit',   'Terbit',   'centang', (int)$statistik['terbit'],   '?status=terbit'],
];

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php'; ?>

<div class="rams-page-heading">
    <h1>Dashboard Tim Media</h1>
    <p>Ringkasan pengajuan prestasi untuk keperluan publikasi media.</p>
</div>

<?php media_tampilkan_pesan(); ?>

<!-- Kartu statistik: dapat diklik untuk menyaring daftar pengajuan -->
<div class="media-stat-grid">
    <?php foreach ($kartu as [$kunci, $label, $ikon, $angka, $saring]): ?>
        <a class="media-stat media-stat-<?php echo $kunci; ?>"
           href="<?php echo media_url('media/pengajuan.php' . $saring); ?>">
            <span class="media-stat-ikon"><?php echo media_ikon($ikon, 26); ?></span>
            <span>
                <span class="media-stat-label"><?php echo $label; ?></span>
                <span class="media-stat-angka"><?php echo $angka; ?></span>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<!-- Tabel pengajuan terbaru -->
<section class="rams-card">
    <div class="media-kepala-kartu">
        <h2><?php echo media_ikon('dokumen', 22); ?> Pengajuan Terbaru</h2>
        <a class="rams-btn rams-btn-primary media-btn-kecil"
           href="<?php echo media_url('media/pengajuan.php'); ?>">
            <?php echo media_ikon('daftar', 16); ?> Lihat Semua Pengajuan
        </a>
    </div>

    <div class="rams-table-wrapper">
        <table class="rams-table media-tabel">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Mahasiswa</th>
                    <th>Judul Prestasi</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$terbaru): ?>
                <tr><td colspan="6" class="media-kosong">Belum ada pengajuan prestasi.</td></tr>
            <?php endif; ?>

            <?php foreach ($terbaru as $no => $baris): ?>
                <tr>
                    <td data-label="No."><?php echo $no + 1; ?></td>
                    <td data-label="Nama Mahasiswa">
                        <span>
                            <?php echo media_esc($baris['nama_lengkap']); ?>
                            <span class="media-kecil"><?php echo media_esc($baris['nomor_identitas']); ?></span>
                        </span>
                    </td>
                    <td data-label="Judul Prestasi"><?php echo media_esc($baris['judul']); ?></td>
                    <td data-label="Tanggal Pengajuan" class="media-nowrap"><?php echo media_tgl($baris['dibuat_pada'], true); ?></td>
                    <td data-label="Status"><?php echo media_lencana($baris['status']); ?></td>
                    <td data-label="Aksi">
                        <a class="rams-btn media-btn-lihat media-btn-kecil"
                           href="<?php echo media_url('media/detail_pengajuan.php?id=' . (int)$baris['id_pengajuan']); ?>">
                            <?php echo media_ikon('mata', 15); ?> Lihat
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Informasi pendukung -->
<div class="media-dua-kolom">
    <section class="rams-card">
        <div class="media-kepala-kartu">
            <div>
                <h2><?php echo media_ikon('jam', 20); ?> Menunggu Pemeriksaan</h2>
                <p>Pengajuan berstatus Terkirim, paling lama menunggu di atas.</p>
            </div>
        </div>
        <?php if (!$antrean): ?>
            <p class="media-kosong">Semua pengajuan sudah diperiksa.</p>
        <?php else: ?>
            <ul class="media-daftar">
                <?php foreach ($antrean as $a): ?>
                    <li>
                        <span>
                            <a href="<?php echo media_url('media/detail_pengajuan.php?id=' . (int)$a['id_pengajuan']); ?>">
                                <?php echo media_esc($a['judul']); ?>
                            </a>
                            <span class="media-sub">
                                <?php echo media_esc($a['nama_lengkap']); ?>
                            </span>
                        </span>
                        <span class="media-chip <?php echo $a['lama_hari'] >= 3 ? 'media-chip-peringatan' : ''; ?>">
                            <?php echo (int)$a['lama_hari'] === 0 ? 'Hari ini' : (int)$a['lama_hari'] . ' hari'; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="rams-card">
        <div class="media-kepala-kartu">
            <div>
                <h2><?php echo media_ikon('tumpuk', 20); ?> Pengajuan per Tingkat</h2>
                <p>Seluruh status.</p>
            </div>
        </div>
        <?php foreach ($per_tingkat as $tingkat => $jumlah): ?>
            <div class="media-batang">
                <span><?php echo MEDIA_TINGKAT[$tingkat]; ?></span>
                <span class="media-batang-jalur">
                    <span class="media-batang-isi" style="width: <?php echo round($jumlah / $maks_tingkat * 100); ?>%"></span>
                </span>
                <b><?php echo $jumlah; ?></b>
            </div>
        <?php endforeach; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
