<?php
/**
 * =====================================
 * RAMS - DAFTAR SELURUH PENGAJUAN (TIM MEDIA)
 * =====================================
 * Pencarian nama mahasiswa / judul prestasi, filter status, kategori,
 * tingkat, dan rentang tanggal pengajuan. Pengajuan Terkirim tampil paling atas.
 */

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/fungsi_media.php';

$judul_halaman = 'Daftar Pengajuan';
$menu_aktif = 'pengajuan';


// 1. Ambil & validasi filter (whitelist: hanya nilai yang dikenal yang dipakai)
$cari     = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$status   = array_key_exists($_GET['status'] ?? '', MEDIA_STATUS) ? $_GET['status'] : '';
$kategori = array_key_exists($_GET['kategori'] ?? '', MEDIA_KATEGORI) ? $_GET['kategori'] : '';
$tingkat  = array_key_exists($_GET['tingkat'] ?? '', MEDIA_TINGKAT) ? $_GET['tingkat'] : '';
$dari     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['dari'] ?? '') ? $_GET['dari'] : '';
$sampai   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['sampai'] ?? '') ? $_GET['sampai'] : '';
if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$halaman  = max(1, (int)($_GET['hal'] ?? 1));
$per_hal  = 10;


// 2. Susun klausa WHERE dengan parameter (aman dari SQL Injection)
$syarat = [];
$tipe = '';
$param = [];

if ($cari !== '') {
    $syarat[] = '(u.nama_lengkap LIKE ? OR p.judul LIKE ? OR u.nomor_identitas LIKE ?)';
    $tipe .= 'sss';
    array_push($param, "%$cari%", "%$cari%", "%$cari%");
}
if ($status !== '')   { $syarat[] = 'p.status = ?';           $tipe .= 's'; $param[] = $status; }
if ($kategori !== '') { $syarat[] = 'p.kategori = ?';         $tipe .= 's'; $param[] = $kategori; }
if ($tingkat !== '')  { $syarat[] = 'p.tingkat_kegiatan = ?'; $tipe .= 's'; $param[] = $tingkat; }
if ($dari !== '')     { $syarat[] = 'DATE(p.dibuat_pada) >= ?'; $tipe .= 's'; $param[] = $dari; }
if ($sampai !== '')   { $syarat[] = 'DATE(p.dibuat_pada) <= ?'; $tipe .= 's'; $param[] = $sampai; }

$where = $syarat ? 'WHERE ' . implode(' AND ', $syarat) : '';


// 3. Hitung total untuk paginasi
$total = (int)media_ambil_satu($koneksi, "
    SELECT COUNT(*) AS jumlah
    FROM pengajuan p
    INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    $where
", $tipe, $param)['jumlah'];

$jumlah_hal = max(1, (int)ceil($total / $per_hal));
$halaman = min($halaman, $jumlah_hal);
$offset = ($halaman - 1) * $per_hal;


// 4. Ambil data halaman ini
$data = media_ambil_semua($koneksi, "
    SELECT p.id_pengajuan, p.judul, p.kategori, p.subkategori, p.tingkat_kegiatan,
           p.capaian, p.status, p.dibuat_pada,
           u.nama_lengkap, u.nomor_identitas,
           (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pengajuan = p.id_pengajuan) AS jml_riwayat
    FROM pengajuan p
    INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    $where
    ORDER BY FIELD(p.status, 'terkirim', 'tolak', 'terbit'), p.dibuat_pada DESC, p.id_pengajuan DESC
    LIMIT $per_hal OFFSET $offset
", $tipe, $param);

$ada_filter = $cari !== '' || $status !== '' || $kategori !== '' || $tingkat !== '' || $dari !== '' || $sampai !== '';

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php'; ?>

<div class="rams-page-heading">
    <h1>Daftar Pengajuan</h1>
    <p>Seluruh pengajuan prestasi mahasiswa. Pengajuan berstatus Terkirim perlu diperiksa.</p>
</div>

<?php media_tampilkan_pesan(); ?>

<!-- Filter -->
<form class="rams-card media-filter" method="get" action="">
    <div class="rams-form-group media-filter-cari">
        <label for="q">Cari</label>
        <input type="search" id="q" name="q" value="<?php echo media_esc($cari); ?>"
               placeholder="Nama mahasiswa, NIM, atau judul prestasi">
    </div>
    <div class="rams-form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua status</option>
            <?php foreach (MEDIA_STATUS as $k => $v): ?>
                <option value="<?php echo $k; ?>" <?php echo $status === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="rams-form-group">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach (MEDIA_KATEGORI as $k => $v): ?>
                <option value="<?php echo $k; ?>" <?php echo $kategori === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="rams-form-group">
        <label for="tingkat">Tingkat</label>
        <select id="tingkat" name="tingkat">
            <option value="">Semua tingkat</option>
            <?php foreach (MEDIA_TINGKAT as $k => $v): ?>
                <option value="<?php echo $k; ?>" <?php echo $tingkat === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="rams-form-group">
        <label for="dari">Diajukan dari</label>
        <input type="date" id="dari" name="dari" value="<?php echo media_esc($dari); ?>">
    </div>
    <div class="rams-form-group">
        <label for="sampai">Sampai</label>
        <input type="date" id="sampai" name="sampai" value="<?php echo media_esc($sampai); ?>">
    </div>
    <div class="media-filter-aksi">
        <button type="submit" class="rams-btn rams-btn-primary"><?php echo media_ikon('cari', 16); ?> Terapkan</button>
        <?php if ($ada_filter): ?>
            <a class="rams-btn rams-btn-outline" href="<?php echo media_url('media/pengajuan.php'); ?>">Atur ulang</a>
        <?php endif; ?>
    </div>
</form>

<section class="rams-card">
    <div class="media-kepala-kartu">
        <h2><?php echo media_ikon('dokumen', 22); ?> Pengajuan</h2>
        <span class="media-sub"><b><?php echo $total; ?></b> pengajuan ditemukan</span>
    </div>

    <div class="rams-table-wrapper">
        <table class="rams-table media-tabel">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Mahasiswa</th>
                    <th>Judul Prestasi</th>
                    <th>Kategori</th>
                    <th>Tingkat</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$data): ?>
                <tr><td colspan="8" class="media-kosong">Tidak ada pengajuan yang cocok dengan pencarian atau filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($data as $i => $r): ?>
                <tr>
                    <td data-label="No."><?php echo $offset + $i + 1; ?></td>
                    <td data-label="Nama Mahasiswa">
                        <span><?php echo media_esc($r['nama_lengkap']); ?>
                            <span class="media-kecil"><?php echo media_esc($r['nomor_identitas']); ?></span></span>
                    </td>
                    <td data-label="Judul Prestasi">
                        <span><?php echo media_esc($r['judul']); ?>
                            <span class="media-kecil"><?php echo media_esc($r['capaian']); ?></span></span>
                    </td>
                    <td data-label="Kategori">
                        <span><?php echo media_esc(MEDIA_KATEGORI[$r['kategori']] ?? $r['kategori']); ?>
                            <span class="media-kecil"><?php echo media_esc($r['subkategori']); ?></span></span>
                    </td>
                    <td data-label="Tingkat"><span class="media-chip"><?php echo media_esc(MEDIA_TINGKAT[$r['tingkat_kegiatan']] ?? $r['tingkat_kegiatan']); ?></span></td>
                    <td data-label="Tanggal Pengajuan" class="media-nowrap"><?php echo media_tgl($r['dibuat_pada'], true); ?></td>
                    <td data-label="Status">
                        <span><?php echo media_lencana($r['status']); ?>
                            <?php if ($r['status'] === 'terkirim' && (int)$r['jml_riwayat'] > 0): ?>
                                <span class="media-kecil">Kiriman ulang</span>
                            <?php endif; ?></span>
                    </td>
                    <td data-label="Aksi">
                        <a class="rams-btn media-btn-kecil <?php echo $r['status'] === 'terkirim' ? 'rams-btn-primary' : 'media-btn-lihat'; ?>"
                           href="<?php echo media_url('media/detail_pengajuan.php?id=' . (int)$r['id_pengajuan']); ?>">
                            <?php echo media_ikon('mata', 15); ?> <?php echo $r['status'] === 'terkirim' ? 'Periksa' : 'Lihat'; ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($jumlah_hal > 1): ?>
        <nav class="media-paginasi" aria-label="Halaman">
            <?php for ($h = 1; $h <= $jumlah_hal; $h++):
                $q = $_GET; $q['hal'] = $h; ?>
                <a class="<?php echo $h === $halaman ? 'aktif' : ''; ?>"
                   href="?<?php echo media_esc(http_build_query($q)); ?>"><?php echo $h; ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
