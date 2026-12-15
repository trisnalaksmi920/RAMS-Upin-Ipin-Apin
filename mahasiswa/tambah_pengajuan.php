<?php
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$judul_halaman = 'Pengajuan Prestasi Baru';
$menu_aktif    = 'tambah';

$flash_error = $_SESSION['flash_error'] ?? '';
$old         = $_SESSION['old_input'] ?? [];
unset($_SESSION['flash_error'], $_SESSION['old_input']);

$daftar_tingkat = rams_daftar_tingkat();

include __DIR__ . '/../komponen/kepala.php';
include __DIR__ . '/../komponen/navigasi.php';
?>

<div class="rams-header-flex">
    <div class="rams-page-heading" style="margin-bottom:0;">
        <h1>Ajukan Prestasi Baru</h1>
        <p>Lengkapi detail capaian akademik maupun nonakademik untuk diverifikasi dan dipublikasikan oleh Tim Media Prodi.</p>
    </div>
    <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/pengajuan.php" class="rams-btn rams-btn-outline">
        ← Kembali ke Daftar
    </a>
</div>

<?php if ($flash_error !== ''): ?>
    <div class="rams-alert rams-alert-danger">
        <div><strong>Periksa Kembali Data:</strong> <?php echo rams_esc($flash_error); ?></div>
    </div>
<?php endif; ?>

<div class="rams-card">
    <h2 class="rams-card-title">Formulir Data Prestasi Mahasiswa</h2>

    <form id="formPengajuanMahasiswa" method="POST" action="<?php echo RAMS_BASE_URL; ?>/aksi/simpan_pengajuan.php">
        <div class="rams-form-grid">
            <div class="rams-form-group rams-form-full">
                <label for="judul">Judul Prestasi <span style="color:#DC2626;">*</span></label>
                <input type="text" id="judul" name="judul" required maxlength="255"
                       value="<?php echo rams_esc($old['judul'] ?? ''); ?>"
                       placeholder="Contoh: Juara I Lomba Desain UI/UX Tingkat Nasional 2026">
            </div>

            <div class="rams-form-group">
                <label for="kategori">Kategori Prestasi <span style="color:#DC2626;">*</span></label>
                <select id="kategori" name="kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="akademik" <?php echo ($old['kategori'] ?? '') === 'akademik' ? 'selected' : ''; ?>>Akademik</option>
                    <option value="nonakademik" <?php echo ($old['kategori'] ?? '') === 'nonakademik' ? 'selected' : ''; ?>>Nonakademik</option>
                </select>
            </div>

            <div class="rams-form-group">
                <label for="subkategori">Subkategori <span style="color:#DC2626;">*</span></label>
                <select id="subkategori" name="subkategori" required data-selected="<?php echo rams_esc($old['subkategori'] ?? ''); ?>">
                    <option value="">-- Pilih Kategori Terlebih Dahulu --</option>
                </select>
            </div>

            <div class="rams-form-group">
                <label for="nama_kegiatan">Nama Kegiatan / Lomba <span style="color:#DC2626;">*</span></label>
                <input type="text" id="nama_kegiatan" name="nama_kegiatan" required maxlength="255"
                       value="<?php echo rams_esc($old['nama_kegiatan'] ?? ''); ?>"
                       placeholder="Contoh: Pagelaran Mahasiswa Nasional Bidang TIK (GEMASTIK)">
            </div>

            <div class="rams-form-group">
                <label for="penyelenggara">Penyelenggara <span style="color:#DC2626;">*</span></label>
                <input type="text" id="penyelenggara" name="penyelenggara" required maxlength="150"
                       value="<?php echo rams_esc($old['penyelenggara'] ?? ''); ?>"
                       placeholder="Contoh: Balai Pengembangan Talenta Indonesia (BPTI)">
            </div>

            <div class="rams-form-group">
                <label for="tingkat_kegiatan">Tingkat Kegiatan <span style="color:#DC2626;">*</span></label>
                <select id="tingkat_kegiatan" name="tingkat_kegiatan" required>
                    <option value="">-- Pilih Tingkat Kegiatan --</option>
                    <?php foreach ($daftar_tingkat as $kode => $label): ?>
                        <option value="<?php echo rams_esc($kode); ?>" <?php echo ($old['tingkat_kegiatan'] ?? '') === $kode ? 'selected' : ''; ?>>
                            <?php echo rams_esc($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="rams-form-group">
                <label for="capaian">Capaian / Peringkat <span style="color:#DC2626;">*</span></label>
                <input type="text" id="capaian" name="capaian" required maxlength="150"
                       value="<?php echo rams_esc($old['capaian'] ?? ''); ?>"
                       placeholder="Contoh: Juara I, Juara II, Finalis, atau Best Paper">
            </div>

            <div class="rams-form-group">
                <label for="tanggal_kegiatan">Tanggal Kegiatan <span style="color:#DC2626;">*</span></label>
                <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" required
                       value="<?php echo rams_esc($old['tanggal_kegiatan'] ?? ''); ?>">
            </div>

            <div class="rams-form-group">
                <label for="lokasi">Lokasi Kegiatan <span class="rams-text-caption">(Opsional)</span></label>
                <input type="text" id="lokasi" name="lokasi" maxlength="150"
                       value="<?php echo rams_esc($old['lokasi'] ?? ''); ?>"
                       placeholder="Contoh: Denpasar, Bali atau Daring">
            </div>

            <div class="rams-form-group rams-form-full">
                <label for="deskripsi">Deskripsi / Keterangan Prestasi <span style="color:#DC2626;">*</span></label>
                <textarea id="deskripsi" name="deskripsi" required
                          placeholder="Jelaskan secara singkat ringkasan prestasi, tim/individu, atau peranmu dalam kegiatan tersebut..."><?php echo rams_esc($old['deskripsi'] ?? ''); ?></textarea>
            </div>

            <div class="rams-form-group rams-form-full">
                <label for="tautan_bukti">Tautan Bukti Pendukung (URL Google Drive — Tanpa Upload File)</label>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <input type="url" id="tautan_bukti" name="tautan_bukti" maxlength="500" style="flex:1; min-width:0;"
                           value="<?php echo rams_esc($old['tautan_bukti'] ?? ''); ?>"
                           placeholder="https://drive.google.com/drive/folders/...">
                    <a id="btnUjiLink" href="#" target="_blank" rel="noopener noreferrer"
                       class="rams-btn rams-btn-outline" style="display:none; white-space:nowrap;">
                        ↗ Uji Buka Link
                    </a>
                </div>

                <div class="rams-drive-box">
                    <div class="rams-drive-box-title">
                        <span>ℹ Panduan Kelengkapan Tautan Bukti Prestasi</span>
                    </div>
                    <ul class="rams-drive-guide">
                        <li>Sistem tidak menerima unggah berkas fisik; silakan simpan dokumen ke dalam <strong>1 Folder Google Drive</strong>.</li>
                        <li>Isi folder mencakup: <strong>(1) Sertifikat / Piagam / SK Pemenang</strong> dan <strong>(2) Foto Dokumentasi saat meraih prestasi</strong> (boleh dibedakan ke dalam subfolder terpisah di dalam folder utama).</li>
                        <li>Pastikan pengaturan berbagi diubah menjadi <strong>"Siapa saja yang memiliki link (Anyone with the link)"</strong> agar tidak ditolak oleh Tim Media.</li>
                    </ul>
                    <div id="statusDriveHelper"></div>

                    <label class="rams-checkbox-row" for="konfirmasi_akses_publik">
                        <input type="checkbox" id="konfirmasi_akses_publik" name="konfirmasi_akses_publik" value="1"
                               <?php echo !empty($old['konfirmasi_akses_publik']) ? 'checked' : ''; ?>>
                        <span>Saya memastikan tautan Google Drive sudah berstatus publik (<em>Anyone with the link</em>) dan memuat sertifikat serta foto dokumentasi prestasi.</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="rams-btn-group" style="margin-top:24px;">
            <button type="submit" class="rams-btn rams-btn-primary">
                ✓ Kirim Pengajuan Prestasi
            </button>
            <a href="<?php echo RAMS_BASE_URL; ?>/mahasiswa/pengajuan.php" class="rams-btn rams-btn-outline">
                Batal
            </a>
        </div>
    </form>
</div>

<script src="<?php echo RAMS_BASE_URL; ?>/aset/js/mahasiswa.js"></script>
<?php include __DIR__ . '/../komponen/kaki.php'; ?>
