<?php
/**
 * =====================================
 * RAMS - PUBLIKASI PRESTASI (TIM MEDIA)
 * =====================================
 * 1. Formulir catat publikasi (media, URL, tanggal) -> aksi/simpan_publikasi.php
 *    - Pengajuan Terkirim hanya dapat dipilih bila tautan buktinya sudah dibuka
 *      oleh petugas ini (dicatat di sesi saat menekan "Buka & Periksa Tautan Bukti").
 *    - Pengajuan Terbit dapat diberi tautan publikasi tambahan.
 * 2. Riwayat seluruh tautan publikasi, dapat disaring per media.
 */

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/fungsi_media.php';

$judul_halaman = 'Publikasi';
$menu_aktif = 'publikasi';


// 1. Pilihan pengajuan untuk formulir
$terkirim = media_ambil_semua($koneksi, "
    SELECT p.id_pengajuan, p.judul, p.tautan_bukti, u.nama_lengkap
    FROM pengajuan p INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    WHERE p.status = 'terkirim'
    ORDER BY p.diubah_pada ASC
");
$siap = $belum_dibuka = [];
foreach ($terkirim as $t) {
    if (media_tautan_valid($t['tautan_bukti']) && media_bukti_sudah_dibuka((int)$t['id_pengajuan'])) {
        $siap[] = $t;
    } else {
        $belum_dibuka[] = $t;
    }
}
$sudah_terbit = media_ambil_semua($koneksi, "
    SELECT p.id_pengajuan, p.judul, u.nama_lengkap
    FROM pengajuan p INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    WHERE p.status = 'terbit'
    ORDER BY p.diubah_pada DESC
");


// 2. Riwayat publikasi + filter
$f_media = array_key_exists($_GET['media'] ?? '', MEDIA_PUBLIKASI) ? $_GET['media'] : '';
$f_cari  = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);

$syarat = []; $tipe = ''; $param = [];
if ($f_media !== '') { $syarat[] = 'pb.media_publikasi = ?'; $tipe .= 's'; $param[] = $f_media; }
if ($f_cari !== '')  { $syarat[] = '(p.judul LIKE ? OR m.nama_lengkap LIKE ?)'; $tipe .= 'ss'; array_push($param, "%$f_cari%", "%$f_cari%"); }
$where = $syarat ? 'WHERE ' . implode(' AND ', $syarat) : '';

$riwayat = media_ambil_semua($koneksi, "
    SELECT pb.media_publikasi, pb.tautan_publikasi, pb.diterbitkan_pada,
           p.id_pengajuan, p.judul, m.nama_lengkap, t.nama_lengkap AS petugas
    FROM publikasi pb
    INNER JOIN pengajuan p ON p.id_pengajuan = pb.id_pengajuan
    INNER JOIN pengguna m ON m.id_pengguna = p.id_pengguna
    INNER JOIN pengguna t ON t.id_pengguna = pb.id_penerbit
    $where
    ORDER BY pb.diterbitkan_pada DESC, pb.id_publikasi DESC
", $tipe, $param);


// 3. Isian & galat dari percobaan sebelumnya
$isian = $_SESSION['isian_media'] ?? [];
$galat = $_SESSION['galat_media'] ?? [];
unset($_SESSION['isian_media'], $_SESSION['galat_media']);
$id_terpilih = (int)($isian['id_pengajuan'] ?? ($_GET['id'] ?? 0));
$isi = fn(string $k, string $bawaan = '') => (string)($isian[$k] ?? $bawaan);

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php'; ?>

<div class="rams-page-heading">
    <h1>Publikasi Prestasi</h1>
    <p>Catat publikasi prestasi di media resmi program studi dan lihat riwayat seluruh tautan publikasi.</p>
</div>

<?php media_tampilkan_pesan(); ?>

<div class="media-detail">
    <!-- Riwayat publikasi -->
    <section class="rams-card">
        <div class="media-kepala-kartu">
            <h2><?php echo media_ikon('toa', 22); ?> Riwayat Publikasi</h2>
            <span class="media-sub"><b><?php echo count($riwayat); ?></b> tautan</span>
        </div>

        <form class="media-filter media-filter-ringkas" method="get" action="">
            <div class="rams-form-group media-filter-cari">
                <label for="q">Cari</label>
                <input type="search" id="q" name="q" value="<?php echo media_esc($f_cari); ?>" placeholder="Judul atau nama mahasiswa">
            </div>
            <div class="rams-form-group">
                <label for="media">Media</label>
                <select id="media" name="media">
                    <option value="">Semua media</option>
                    <?php foreach (MEDIA_PUBLIKASI as $k => $v): ?>
                        <option value="<?php echo $k; ?>" <?php echo $f_media === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="media-filter-aksi">
                <button type="submit" class="rams-btn rams-btn-primary">Terapkan</button>
            </div>
        </form>

        <div class="rams-table-wrapper">
            <table class="rams-table media-tabel">
                <thead>
                    <tr><th>Tanggal</th><th>Prestasi</th><th>Media</th><th>Tautan</th><th>Petugas</th></tr>
                </thead>
                <tbody>
                <?php if (!$riwayat): ?>
                    <tr><td colspan="5" class="media-kosong">Belum ada tautan publikasi.</td></tr>
                <?php endif; ?>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td data-label="Tanggal" class="media-nowrap"><?php echo media_tgl($r['diterbitkan_pada']); ?></td>
                        <td data-label="Prestasi">
                            <span><a href="<?php echo media_url('media/detail_pengajuan.php?id=' . (int)$r['id_pengajuan']); ?>"><?php echo media_esc($r['judul']); ?></a>
                                <span class="media-kecil"><?php echo media_esc($r['nama_lengkap']); ?></span></span>
                        </td>
                        <td data-label="Media"><span class="media-chip"><?php echo media_esc(MEDIA_PUBLIKASI[$r['media_publikasi']] ?? $r['media_publikasi']); ?></span></td>
                        <td data-label="Tautan">
                            <a href="<?php echo media_esc($r['tautan_publikasi']); ?>" target="_blank" rel="noopener noreferrer" class="media-tautan-kecil">
                                <?php echo media_ikon('tautan', 14); ?> Buka
                            </a>
                        </td>
                        <td data-label="Petugas"><?php echo media_esc($r['petugas']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Formulir publikasi -->
    <aside>
        <section class="rams-card media-panel">
            <h2 class="rams-card-title">Catat Publikasi</h2>

            <?php if ($galat): ?>
                <div class="media-pesan media-pesan-gagal">
                    <?php foreach ($galat as $g): ?><div>• <?php echo media_esc($g); ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo media_url('aksi/simpan_publikasi.php'); ?>" class="media-form-keputusan">
                <?php echo media_csrf_field(); ?>
                <input type="hidden" name="kembali" value="publikasi">

                <div class="rams-form-group">
                    <label for="id_pengajuan">Pengajuan <span class="media-wajib">*</span></label>
                    <select id="id_pengajuan" name="id_pengajuan" required data-pilih-pengajuan>
                        <option value="">— Pilih pengajuan —</option>
                        <?php if ($siap): ?>
                            <optgroup label="Terkirim, bukti sudah dibuka">
                                <?php foreach ($siap as $s): ?>
                                    <option value="<?php echo (int)$s['id_pengajuan']; ?>" data-status="terkirim" <?php echo $id_terpilih === (int)$s['id_pengajuan'] ? 'selected' : ''; ?>>
                                        #<?php echo (int)$s['id_pengajuan']; ?> <?php echo media_esc($s['judul']); ?> (<?php echo media_esc($s['nama_lengkap']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if ($belum_dibuka): ?>
                            <optgroup label="Terkirim, buka bukti dulu di halaman detail">
                                <?php foreach ($belum_dibuka as $s): ?>
                                    <option value="<?php echo (int)$s['id_pengajuan']; ?>" disabled>
                                        #<?php echo (int)$s['id_pengajuan']; ?> <?php echo media_esc($s['judul']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if ($sudah_terbit): ?>
                            <optgroup label="Terbit, tambah tautan publikasi">
                                <?php foreach ($sudah_terbit as $s): ?>
                                    <option value="<?php echo (int)$s['id_pengajuan']; ?>" data-status="terbit" <?php echo $id_terpilih === (int)$s['id_pengajuan'] ? 'selected' : ''; ?>>
                                        #<?php echo (int)$s['id_pengajuan']; ?> <?php echo media_esc($s['judul']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                    <span class="media-sub">Pengajuan Terkirim muncul di sini setelah tautan buktinya dibuka dari halaman detail.</span>
                </div>

                <div class="rams-form-group">
                    <label for="media_publikasi">Media publikasi <span class="media-wajib">*</span></label>
                    <select id="media_publikasi" name="media_publikasi" required>
                        <?php foreach (MEDIA_PUBLIKASI as $k => $label): ?>
                            <option value="<?php echo $k; ?>" <?php echo $isi('media_publikasi') === $k ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="rams-form-group">
                    <label for="tautan_publikasi">URL publikasi <span class="media-wajib">*</span></label>
                    <input type="url" id="tautan_publikasi" name="tautan_publikasi" maxlength="500" required
                           value="<?php echo media_esc($isi('tautan_publikasi')); ?>" placeholder="https://www.instagram.com/p/...">
                </div>
                <div class="rams-form-group">
                    <label for="tanggal_publikasi">Tanggal publikasi <span class="media-wajib">*</span></label>
                    <input type="date" id="tanggal_publikasi" name="tanggal_publikasi" required max="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo media_esc($isi('tanggal_publikasi', date('Y-m-d'))); ?>">
                </div>

                <!-- Hanya diperlukan untuk publikasi pertama (status Terkirim) -->
                <div class="media-bagian" data-khusus-terkirim>
                    <div class="rams-form-group">
                        <label for="hasil_akses">Hasil pemeriksaan akses tautan bukti</label>
                        <select id="hasil_akses" name="hasil_akses">
                            <option value="">— Pilih —</option>
                            <?php foreach (MEDIA_HASIL_AKSES as $k => $label): ?>
                                <option value="<?php echo $k; ?>" <?php echo $isi('hasil_akses') === $k ? 'selected' : ''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label class="media-pilihan media-konfirmasi">
                        <input type="checkbox" name="konfirmasi" value="1" <?php echo $isi('konfirmasi') === '1' ? 'checked' : ''; ?>>
                        Saya menyatakan bukti pendukung telah saya periksa.
                    </label>
                </div>

                <button type="submit" class="rams-btn media-btn-sukses media-penuh-lebar"
                        data-konfirmasi="Simpan publikasi ini? Pengajuan Terkirim akan berubah menjadi Terbit.">
                    <?php echo media_ikon('toa', 16); ?> Simpan Publikasi
                </button>
            </form>
        </section>
    </aside>
</div>

<script src="<?php echo RAMS_BASE_URL; ?>/aset/js/media.js"></script>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
