<?php
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna = (int)$_SESSION['id_pengguna'];

$q        = trim($_GET['q'] ?? '');
$kategori = $_GET['kategori'] ?? '';
$status   = $_GET['status'] ?? '';

$kategori_valid = ['akademik', 'nonakademik'];
if (!in_array($kategori, $kategori_valid, true)) {
    $kategori = '';
}

$status_valid = ['terkirim', 'tolak', 'terbit'];
if (!in_array($status, $status_valid, true)) {
    $status = '';
}

$judul_halaman = ($status === 'terbit') ? 'Riwayat Prestasi Terbit' : 'Pengajuan Saya';
$menu_aktif    = ($status === 'terbit') ? 'riwayat' : 'pengajuan';

$flash_sukses = $_SESSION['flash_sukses'] ?? '';
$flash_error  = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_sukses'], $_SESSION['flash_error']);

$sql = "
    SELECT p.*,
           (SELECT COUNT(*) FROM riwayat_verifikasi rv WHERE rv.id_pengajuan = p.id_pengajuan) AS jml_riwayat,
           (SELECT rv2.catatan FROM riwayat_verifikasi rv2 WHERE rv2.id_pengajuan = p.id_pengajuan ORDER BY rv2.diperiksa_pada DESC, rv2.id_verifikasi DESC LIMIT 1) AS catatan_terakhir,
           (SELECT pub.tautan_publikasi FROM publikasi pub WHERE pub.id_pengajuan = p.id_pengajuan ORDER BY pub.diterbitkan_pada DESC LIMIT 1) AS link_publikasi_utama
    FROM pengajuan p
    WHERE p.id_pengguna = ?
";

$params = [$id_pengguna];
$types  = "i";

if ($q !== '') {
    $sql .= " AND (p.judul LIKE ? OR p.nama_kegiatan LIKE ? OR p.capaian LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($kategori !== '') {
    $sql .= " AND p.kategori = ?";
    $params[] = $kategori;
    $types .= "s";
}

if ($status !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY p.diubah_pada DESC, p.id_pengajuan DESC";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$daftar_pengajuan = [];
while ($row = mysqli_fetch_assoc($res)) {
    $daftar_pengajuan[] = $row;
}
mysqli_stmt_close($stmt);

$daftar_tingkat = rams_daftar_tingkat();

include __DIR__ . '/../komponen/kepala.php';
include __DIR__ . '/../komponen/navigasi.php';
?>

<div class="rams-header-flex">
    <div class="rams-page-heading" style="margin-bottom:0;">
        <h1><?php echo rams_esc($judul_halaman); ?></h1>
        <p>Daftar pengajuan prestasi yang telah kamu kirimkan beserta status verifikasi dan tautan publikasinya.</p>
    </div>
    <div class="rams-btn-group">
        <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/tambah_pengajuan.php" class="rams-btn rams-btn-accent">
            ＋ Pengajuan Baru
        </a>
    </div>
</div>

<?php if ($flash_sukses !== ''): ?>
    <div class="rams-alert rams-alert-success">
        <div><strong>Berhasil!</strong> <?php echo rams_esc($flash_sukses); ?></div>
    </div>
<?php endif; ?>

<?php if ($flash_error !== ''): ?>
    <div class="rams-alert rams-alert-danger">
        <div><strong>Gagal!</strong> <?php echo rams_esc($flash_error); ?></div>
    </div>
<?php endif; ?>

<div class="rams-card">
    <form method="GET" action="" class="rams-filter-form rams-filter-ringkas">
        <div class="rams-form-group">
            <label for="q">Cari Judul / Kegiatan / Capaian</label>
            <input type="text" id="q" name="q" value="<?php echo rams_esc($q); ?>" placeholder="Contoh: Gemastik, Juara I, UI/UX...">
        </div>
        <div class="rams-form-group">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Semua Kategori</option>
                <option value="akademik" <?php echo $kategori === 'akademik' ? 'selected' : ''; ?>>Akademik</option>
                <option value="nonakademik" <?php echo $kategori === 'nonakademik' ? 'selected' : ''; ?>>Nonakademik</option>
            </select>
        </div>
        <div class="rams-form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <option value="terkirim" <?php echo $status === 'terkirim' ? 'selected' : ''; ?>>Terkirim</option>
                <option value="tolak" <?php echo $status === 'tolak' ? 'selected' : ''; ?>>Ditolak</option>
                <option value="terbit" <?php echo $status === 'terbit' ? 'selected' : ''; ?>>Terbit</option>
            </select>
        </div>
        <div class="rams-filter-actions">
            <button type="submit" class="rams-btn rams-btn-primary">Filter</button>
            <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/pengajuan.php" class="rams-btn rams-btn-outline">Reset</a>
        </div>
    </form>
</div>

<div class="rams-card">
    <div class="rams-public-table-heading" style="margin-bottom:16px;">
        <h2 class="rams-card-title" style="margin-bottom:0;">Daftar Prestasi Mahasiswa</h2>
        <span>Menampilkan <?php echo count($daftar_pengajuan); ?> data pengajuan</span>
    </div>

    <div class="rams-table-wrapper">
        <table class="rams-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Judul &amp; Kegiatan</th>
                    <th>Kategori &amp; Tingkat</th>
                    <th>Capaian</th>
                    <th>Status &amp; Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_pengajuan)): ?>
                    <tr>
                        <td colspan="6" class="rams-empty">Tidak ada data pengajuan prestasi yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($daftar_pengajuan as $row): ?>
                        <?php
                        $st = $row['status'];
                        $jml_riw = (int)$row['jml_riwayat'];
                        // Aturan bisnis:
                        // - Terkirim dapat diubah/dihapus jika belum memiliki riwayat keputusan
                        // - Tolak dapat diperbaiki dan dikirim ulang
                        // - Terbit tidak dapat diubah atau dihapus
                        $bisa_ubah  = ($st === 'tolak') || ($st === 'terkirim' && $jml_riw === 0);
                        $bisa_hapus = ($st === 'terkirim' && $jml_riw === 0);
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <strong><?php echo rams_esc($row['judul']); ?></strong>
                                <div class="rams-text-caption">
                                    <?php echo rams_esc($row['nama_kegiatan']); ?> • <?php echo date('d M Y', strtotime($row['tanggal_kegiatan'])); ?>
                                </div>
                            </td>
                            <td>
                                <span class="rams-chip <?php echo $row['kategori'] === 'akademik' ? '' : 'rams-chip-accent'; ?>">
                                    <?php echo rams_esc(ucfirst($row['kategori'])); ?>
                                </span>
                                <div class="rams-text-caption" style="margin-top:4px;">
                                    <?php echo rams_esc($row['subkategori']); ?> (<?php echo rams_esc($daftar_tingkat[$row['tingkat_kegiatan']] ?? $row['tingkat_kegiatan']); ?>)
                                </div>
                            </td>
                            <td><strong><?php echo rams_esc($row['capaian']); ?></strong></td>
                            <td>
                                <span class="rams-status status-<?php echo rams_esc($st); ?>">
                                    <?php echo rams_esc(rams_label_status($st)); ?>
                                </span>
                                <?php if ($st === 'tolak' && !empty($row['catatan_terakhir'])): ?>
                                    <div style="color:#DC2626;font-size:12px;margin-top:4px;max-width:250px;">
                                        Catatan: <?php echo rams_esc($row['catatan_terakhir']); ?>
                                    </div>
                                <?php elseif ($st === 'terbit' && !empty($row['link_publikasi_utama'])): ?>
                                    <div style="margin-top:4px;">
                                        <a href="<?php echo rams_esc($row['link_publikasi_utama']); ?>" target="_blank" rel="noopener noreferrer" class="rams-public-link">
                                            ↗ Lihat Publikasi
                                        </a>
                                    </div>
                                <?php elseif ($st === 'terkirim' && $jml_riw > 0): ?>
                                    <div class="rams-text-caption" style="margin-top:4px;">Sedang diperiksa ulang</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="rams-btn-group">
                                    <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/detail_pengajuan.php?id=<?php echo (int)$row['id_pengajuan']; ?>"
                                       class="rams-btn rams-btn-outline rams-btn-sm">Detail</a>

                                    <?php if ($bisa_ubah): ?>
                                        <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/ubah_pengajuan.php?id=<?php echo (int)$row['id_pengajuan']; ?>"
                                           class="rams-btn <?php echo $st === 'tolak' ? 'rams-btn-warning' : 'rams-btn-primary'; ?> rams-btn-sm">
                                           <?php echo $st === 'tolak' ? 'Perbaiki' : 'Ubah'; ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($bisa_hapus): ?>
                                        <form method="POST" action="<?php echo RAMS_BASE_URL; ?>/aksi/hapus_pengajuan.php"
                                              onsubmit="return confirm('Yakin ingin menghapus pengajuan prestasi ini? Data yang dihapus tidak dapat dikembalikan.');"
                                              style="display:inline;">
                                            <input type="hidden" name="id_pengajuan" value="<?php echo (int)$row['id_pengajuan']; ?>">
                                            <button type="submit" class="rams-btn rams-btn-danger rams-btn-sm">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../komponen/kaki.php'; ?>
