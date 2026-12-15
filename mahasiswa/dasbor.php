<?php
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna = (int)$_SESSION['id_pengguna'];
$judul_halaman = 'Dashboard Mahasiswa';
$menu_aktif = 'dashboard';

// Hitung statistik pengajuan milik mahasiswa yang sedang login
$stmt_stat = mysqli_prepare($koneksi, "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'terkirim' THEN 1 ELSE 0 END) AS total_terkirim,
        SUM(CASE WHEN status = 'tolak' THEN 1 ELSE 0 END) AS total_tolak,
        SUM(CASE WHEN status = 'terbit' THEN 1 ELSE 0 END) AS total_terbit
    FROM pengajuan
    WHERE id_pengguna = ?
");
mysqli_stmt_bind_param($stmt_stat, "i", $id_pengguna);
mysqli_stmt_execute($stmt_stat);
$stat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_stat));
mysqli_stmt_close($stmt_stat);

$total_semua    = (int)($stat['total'] ?? 0);
$total_terkirim = (int)($stat['total_terkirim'] ?? 0);
$total_tolak    = (int)($stat['total_tolak'] ?? 0);
$total_terbit   = (int)($stat['total_terbit'] ?? 0);

// Ambil 5 pengajuan terbaru milik mahasiswa
$stmt_terbaru = mysqli_prepare($koneksi, "
    SELECT p.id_pengajuan, p.judul, p.kategori, p.subkategori, p.tingkat_kegiatan,
           p.capaian, p.tanggal_kegiatan, p.status, p.diubah_pada,
           (SELECT COUNT(*) FROM riwayat_verifikasi rv WHERE rv.id_pengajuan = p.id_pengajuan) AS jml_riwayat
    FROM pengajuan p
    WHERE p.id_pengguna = ?
    ORDER BY p.diubah_pada DESC, p.id_pengajuan DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt_terbaru, "i", $id_pengguna);
mysqli_stmt_execute($stmt_terbaru);
$res_terbaru = mysqli_stmt_get_result($stmt_terbaru);
$daftar_terbaru = [];
while ($row = mysqli_fetch_assoc($res_terbaru)) {
    $daftar_terbaru[] = $row;
}
mysqli_stmt_close($stmt_terbaru);

$daftar_tingkat = rams_daftar_tingkat();

include __DIR__ . '/../komponen/kepala.php';
include __DIR__ . '/../komponen/navigasi.php';
?>

<div class="rams-header-flex">
    <div class="rams-page-heading" style="margin-bottom:0;">
        <h1>Selamat Datang, <?php echo rams_esc($_SESSION['nama_lengkap'] ?? 'Mahasiswa'); ?></h1>
        <p>Pantau status pengajuan prestasi akademik dan nonakademik milikmu di Program Studi Sistem Informasi.</p>
    </div>
    <div class="rams-btn-group">
        <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/tambah_pengajuan.php" class="rams-btn rams-btn-accent">
            ＋ Ajukan Prestasi Baru
        </a>
    </div>
</div>

<?php if ($total_tolak > 0): ?>
<div class="rams-alert rams-alert-danger">
    <div>
        <strong>Perhatian: Ada <?php echo $total_tolak; ?> pengajuan prestasi yang ditolak Tim Media.</strong>
        <div class="rams-text-caption" style="color:inherit;margin-top:4px;">
            Silakan periksa catatan penolakan (seperti akses link Google Drive privat atau kelengkapan foto dokumentasi), lalu perbaiki dan kirim ulang.
        </div>
    </div>
    <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/pengajuan.php?status=tolak" class="rams-btn rams-btn-danger rams-btn-sm">
        Lihat &amp; Perbaiki
    </a>
</div>
<?php endif; ?>

<div class="rams-stat-grid">
    <div class="rams-stat-card stat-total">
        <span class="rams-stat-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2 2 7l10 5 10-5-10-5z M2 12l10 5 10-5 M2 17l10 5 10-5"/>
            </svg>
        </span>
        <div class="rams-stat-info">
            <h3>Total Pengajuan</h3>
            <strong><?php echo $total_semua; ?></strong>
        </div>
    </div>
    <div class="rams-stat-card stat-terkirim">
        <span class="rams-stat-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 2 9 15 M22 2l-7 20-4-9-9-4 20-7z"/>
            </svg>
        </span>
        <div class="rams-stat-info">
            <h3>Terkirim (Menunggu)</h3>
            <strong><?php echo $total_terkirim; ?></strong>
        </div>
    </div>
    <div class="rams-stat-card stat-tolak">
        <span class="rams-stat-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 6l12 12 M18 6 6 18"/>
            </svg>
        </span>
        <div class="rams-stat-info">
            <h3>Perlu Perbaikan (Ditolak)</h3>
            <strong><?php echo $total_tolak; ?></strong>
        </div>
    </div>
    <div class="rams-stat-card stat-terbit">
        <span class="rams-stat-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12l4 4L19 6"/>
            </svg>
        </span>
        <div class="rams-stat-info">
            <h3>Sudah Terbit</h3>
            <strong><?php echo $total_terbit; ?></strong>
        </div>
    </div>
</div>

<div class="rams-card">
    <div class="rams-header-flex" style="margin-bottom:16px;">
        <h2 class="rams-card-title" style="margin-bottom:0;">Pengajuan Prestasi Terbaru</h2>
        <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/pengajuan.php" class="rams-btn rams-btn-outline rams-btn-sm">
            Lihat Semua Pengajuan →
        </a>
    </div>

    <div class="rams-table-wrapper">
        <table class="rams-table">
            <thead>
                <tr>
                    <th>Judul Prestasi</th>
                    <th>Kategori</th>
                    <th>Tingkat</th>
                    <th>Capaian</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_terbaru)): ?>
                    <tr>
                        <td colspan="7" class="rams-empty">
                            Belum ada data pengajuan prestasi. Klik <strong>Ajukan Prestasi Baru</strong> untuk mulai mencatat prestasimu.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftar_terbaru as $item): ?>
                        <?php
                        $st = $item['status'];
                        $bisa_edit = ($st === 'tolak') || ($st === 'terkirim' && (int)$item['jml_riwayat'] === 0);
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo rams_esc($item['judul']); ?></strong>
                                <div class="rams-text-caption"><?php echo rams_esc($item['subkategori']); ?></div>
                            </td>
                            <td>
                                <span class="rams-chip <?php echo $item['kategori'] === 'akademik' ? '' : 'rams-chip-accent'; ?>">
                                    <?php echo rams_esc(ucfirst($item['kategori'])); ?>
                                </span>
                            </td>
                            <td><?php echo rams_esc($daftar_tingkat[$item['tingkat_kegiatan']] ?? $item['tingkat_kegiatan']); ?></td>
                            <td><?php echo rams_esc($item['capaian']); ?></td>
                            <td><?php echo date('d M Y', strtotime($item['tanggal_kegiatan'])); ?></td>
                            <td>
                                <span class="rams-status status-<?php echo rams_esc($st); ?>">
                                    <?php echo rams_esc(rams_label_status($st)); ?>
                                </span>
                            </td>
                            <td>
                                <div class="rams-btn-group">
                                    <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/detail_pengajuan.php?id=<?php echo (int)$item['id_pengajuan']; ?>"
                                       class="rams-btn rams-btn-outline rams-btn-sm">Detail</a>
                                    <?php if ($bisa_edit): ?>
                                        <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/ubah_pengajuan.php?id=<?php echo (int)$item['id_pengajuan']; ?>"
                                           class="rams-btn rams-btn-primary rams-btn-sm">
                                           <?php echo $st === 'tolak' ? 'Perbaiki' : 'Ubah'; ?>
                                        </a>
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
