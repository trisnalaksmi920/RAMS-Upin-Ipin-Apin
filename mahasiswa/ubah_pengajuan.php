<?php
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna  = (int)$_SESSION['id_pengguna'];
$id_pengajuan = (int)($_GET['id'] ?? 0);

if ($id_pengajuan <= 0) {
    $_SESSION['flash_error'] = "ID pengajuan tidak valid.";
    header("Location: " . RAMS_BASE_URL . "/mahasiswa/pengajuan.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $id_pengajuan, $id_pengguna);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    $_SESSION['flash_error'] = "Data pengajuan tidak ditemukan atau bukan milikmu.";
    header("Location: " . RAMS_BASE_URL . "/mahasiswa/pengajuan.php");
    exit;
}

$jml_riwayat = rams_jumlah_riwayat($koneksi, $id_pengajuan);
$status_saat_ini = $data['status'];

// Aturan bisnis:
// - Status 'terbit' tidak bisa diubah
// - Status 'terkirim' hanya bisa diubah jika belum punya riwayat keputusan
// - Status 'tolak' bisa diperbaiki dan dikirim ulang
$boleh_ubah = ($status_saat_ini === 'tolak') || ($status_saat_ini === 'terkirim' && $jml_riwayat === 0);

if (!$boleh_ubah) {
    $_SESSION['flash_error'] = "Pengajuan dengan status '" . rams_label_status($status_saat_ini) . "' yang sudah diverifikasi tidak dapat diubah lagi.";
    header("Location: " . RAMS_BASE_URL . "/mahasiswa/detail_pengajuan.php?id=" . $id_pengajuan);
    exit;
}

// Ambil catatan penolakan terakhir jika berstatus 'tolak'
$catatan_tolak = '';
if ($status_saat_ini === 'tolak') {
    $stmt_rv = mysqli_prepare($koneksi, "
        SELECT rv.catatan, rv.diperiksa_pada, u.nama_lengkap AS pemeriksa
        FROM riwayat_verifikasi rv
        INNER JOIN pengguna u ON rv.id_pemeriksa = u.id_pengguna
        WHERE rv.id_pengajuan = ? AND rv.keputusan = 'tolak'
        ORDER BY rv.diperiksa_pada DESC, rv.id_verifikasi DESC
        LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt_rv, "i", $id_pengajuan);
    mysqli_stmt_execute($stmt_rv);
    $rv_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_rv));
    mysqli_stmt_close($stmt_rv);
    if ($rv_row) {
        $catatan_tolak = $rv_row['catatan'] ?? '';
    }
}

$flash_error = $_SESSION['flash_error'] ?? '';
$old         = $_SESSION['old_input'] ?? [];
unset($_SESSION['flash_error'], $_SESSION['old_input']);

$form_data = array_merge($data, $old);

$judul_halaman = ($status_saat_ini === 'tolak') ? 'Perbaiki & Kirim Ulang Pengajuan' : 'Ubah Pengajuan Prestasi';
$menu_aktif    = 'pengajuan';
$daftar_tingkat = rams_daftar_tingkat();

include __DIR__ . '/../komponen/kepala.php';
include __DIR__ . '/../komponen/navigasi.php';
?>

<div class="rams-header-flex">
    <div class="rams-page-heading" style="margin-bottom:0;">
        <h1><?php echo rams_esc($judul_halaman); ?></h1>
        <p>
            <?php if ($status_saat_ini === 'tolak'): ?>
                Perbaiki data atau tautan bukti pendukung sesuai catatan Tim Media, lalu kirim ulang untuk diverifikasi kembali.
            <?php else: ?>
                Kamu masih dapat memperbarui data pengajuan ini karena belum diperiksa oleh Tim Media.
            <?php endif; ?>
        </p>
    </div>
    <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/detail_pengajuan.php?id=<?php echo $id_pengajuan; ?>" class="rams-btn rams-btn-outline">
        ← Kembali ke Detail
    </a>
</div>

<?php if ($status_saat_ini === 'tolak' && $catatan_tolak !== ''): ?>
    <div class="rams-alert rams-alert-danger">
        <div>
            <strong>Alasan Penolakan dari Tim Media:</strong>
            <p style="margin-top:4px;font-size:15px;"><?php echo nl2br(rams_esc($catatan_tolak)); ?></p>
            <div class="rams-text-caption" style="color:inherit;margin-top:8px;">
                Catatan riwayat penolakan sebelumnya akan tetap tersimpan setelah kamu mengirim ulang pengajuan ini.
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($flash_error !== ''): ?>
    <div class="rams-alert rams-alert-danger">
        <div><strong>Periksa Kembali Data:</strong> <?php echo rams_esc($flash_error); ?></div>
    </div>
<?php endif; ?>

<div class="rams-card">
    <h2 class="rams-card-title">Formulir Perubahan Data Prestasi</h2>

    <form id="formPengajuanMahasiswa" method="POST" action="<?php echo RAMS_BASE_URL; ?>/aksi/ubah_pengajuan.php">
        <input type="hidden" name="id_pengajuan" value="<?php echo $id_pengajuan; ?>">

        <div class="rams-form-grid">
            <div class="rams-form-group rams-form-full">
                <label for="judul">Judul Prestasi <span style="color:#DC2626;">*</span></label>
                <input type="text" id="judul" name="judul" required maxlength="255"
                       value="<?php echo rams_esc($form_data['judul'] ?? ''); ?>">
            </div>

            <div class="rams-form-group">
                <label for="kategori">Kategori Prestasi <span style="color:#DC2626;">*</span></label>
                <select id="kategori" name="kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="akademik" <?php echo ($form_data['kategori'] ?? '') === 'akademik' ? 'selected' : ''; ?>>Akademik</option>
                    <option value="nonakademik" <?php echo ($form_data['kategori'] ?? '') === 'nonakademik' ? 'selected' : ''; ?>>Nonakademik</option>
                </select>
            </div>

            <div class="rams-form-group">
                <label for="subkategori">Subkategori <span style="color:#DC2626;">*</span></label>
                <select id="subkategori" name="subkategori" required data-selected="<?php echo rams_esc($form_data['subkategori'] ?? ''); ?>">
                    <option value="">-- Pilih Kategori Terlebih Dahulu --</option>
                </select>
            </div>

            <div class="rams-form-group">
                <label for="nama_kegiatan">Nama Kegiatan / Lomba <span style="color:#DC2626;">*</span></label>
                <input type="text" id="nama_kegiatan" name="nama_kegiatan" required maxlength="255"
                       value="<?php echo rams_esc($form_data['nama_kegiatan'] ?? ''); ?>">
            </div>

            <div class="rams-form-group">
                <label for="penyelenggara">Penyelenggara <span style="color:#DC2626;">*</span></label>
                <input type="text" id="penyelenggara" name="penyelenggara" required maxlength="150"
                       value="<?php echo rams_esc($form_data['penyelenggara'] ?? ''); ?>">
            </div>

            <div class="rams-form-group">
                <label for="tingkat_kegiatan">Tingkat Kegiatan <span style="color:#DC2626;">*</span></label>
                <select id="tingkat_kegiatan" name="tingkat_kegiatan" required>
                    <option value="">-- Pilih Tingkat Kegiatan --</option>
                    <?php foreach ($daftar_tingkat as $kode => $label): ?>
                        <option value="<?php echo rams_esc($kode); ?>" <?php echo ($form_data['tingkat_kegiatan'] ?? '') === $kode ? 'selected' : ''; ?>>
                            <?php echo rams_esc($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="rams-form-group">
                <label for="capaian">Capaian / Peringkat <span style="color:#DC2626;">*</span></label>
                <input type="text" id="capaian" name="capaian" required maxlength="150"
                       value="<?php echo rams_esc($form_data['capaian'] ?? ''); ?>">
            </div>

            <div class="rams-form-group">
                <label for="tanggal_kegiatan">Tanggal Kegiatan <span style="color:#DC2626;">*</span></label>
                <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" required
                       value="<?php echo rams_esc($form_data['tanggal_kegiatan'] ?? ''); ?>">
            </div>

            <div class="rams-form-group">
                <label for="lokasi">Lokasi Kegiatan <span class="rams-text-caption">(Opsional)</span></label>
                <input type="text" id="lokasi" name="lokasi" maxlength="150"
                       value="<?php echo rams_esc($form_data['lokasi'] ?? ''); ?>">
            </div>

            <div class="rams-form-group rams-form-full">
                <label for="deskripsi">Deskripsi / Keterangan Prestasi <span style="color:#DC2626;">*</span></label>
                <textarea id="deskripsi" name="deskripsi" required><?php echo rams_esc($form_data['deskripsi'] ?? ''); ?></textarea>
            </div>

            <div class="rams-form-group rams-form-full">
                <label for="tautan_bukti">Tautan Bukti Pendukung (URL Google Drive — Tanpa Upload File)</label>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <input type="url" id="tautan_bukti" name="tautan_bukti" maxlength="500" style="flex:1; min-width:0;"
                           value="<?php echo rams_esc($form_data['tautan_bukti'] ?? ''); ?>"
                           placeholder="https://drive.google.com/drive/folders/...">
                    <a id="btnUjiLink" href="#" target="_blank" rel="noopener noreferrer"
                       class="rams-btn rams-btn-outline" style="display:none; white-space:nowrap;">
                        ↗ Uji Buka Link
                    </a>
                </div>

                <div class="rams-drive-box">
                    <div class="rams-drive-box-title">
                        <span>ℹ Pastikan Akses Google Drive Sudah Dibuka</span>
                    </div>
                    <ul class="rams-drive-guide">
                        <li>Sertakan <strong>Sertifikat</strong> dan <strong>Foto Dokumentasi saat meraih prestasi</strong> (boleh dipisah dalam subfolder di folder Drive yang sama).</li>
                        <li>Ubah hak akses folder/file menjadi <strong>"Siapa saja yang memiliki link (Anyone with the link)"</strong>.</li>
                    </ul>
                    <div id="statusDriveHelper"></div>

                    <label class="rams-checkbox-row" for="konfirmasi_akses_publik">
                        <input type="checkbox" id="konfirmasi_akses_publik" name="konfirmasi_akses_publik" value="1">
                        <span>Saya sudah memeriksa ulang dan memastikan tautan Google Drive berstatus publik (<em>Anyone with the link</em>) serta berisi sertifikat dan foto prestasi.</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="rams-btn-group" style="margin-top:24px;">
            <button type="submit" class="rams-btn <?php echo $status_saat_ini === 'tolak' ? 'rams-btn-accent' : 'rams-btn-primary'; ?>">
                <?php echo $status_saat_ini === 'tolak' ? '✓ Simpan Perbaikan & Kirim Ulang' : '✓ Simpan Perubahan'; ?>
            </button>
            <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/detail_pengajuan.php?id=<?php echo $id_pengajuan; ?>" class="rams-btn rams-btn-outline">
                Batal
            </a>
        </div>
    </form>
</div>

<script src="<?php echo RAMS_BASE_URL; ?>/aset/js/mahasiswa.js"></script>
<?php include __DIR__ . '/../komponen/kaki.php'; ?>
