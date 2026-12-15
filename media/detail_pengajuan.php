<?php
/**
 * =====================================
 * RAMS - DETAIL & PEMERIKSAAN PENGAJUAN (TIM MEDIA)
 * =====================================
 * Menampilkan seluruh informasi pengajuan, identitas mahasiswa, tautan bukti,
 * riwayat verifikasi, dan tautan publikasi.
 *
 * Alur pemeriksaan (divalidasi di server oleh file aksi):
 *  1. Petugas menekan "Buka & Periksa Tautan Bukti" -> URL ini dengan ?buka=1
 *     -> server mencatat waktu pembukaan di sesi, lalu mengalihkan ke Google Drive (tab baru).
 *  2. Petugas sendiri menilai akses Google Drive (dapat dibuka / privat / tidak dapat).
 *     Sistem TIDAK mendeteksi status privat secara otomatis (tanpa API Google).
 *  3. Petugas mencentang konfirmasi, lalu memilih Tolak atau Publikasikan.
 */

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/fungsi_media.php';

$id = (int)($_GET['id'] ?? 0);

$p = media_ambil_satu($koneksi, "
    SELECT p.*, u.nama_lengkap, u.nomor_identitas, u.surel, u.dibuat_pada AS akun_dibuat
    FROM pengajuan p
    INNER JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    WHERE p.id_pengajuan = ?
", 'i', [$id]);

if (!$p) {
    media_pesan('gagal', 'Pengajuan tidak ditemukan.');
    media_alihkan('media/pengajuan.php');
}

$tautan_bukti = trim((string)$p['tautan_bukti']);
$tautan_valid = media_tautan_valid($tautan_bukti);


// 1. Tombol "Buka & Periksa Tautan Bukti": catat di sesi, lalu alihkan ke tautan
if (($_GET['buka'] ?? '') === '1') {
    if (!$tautan_valid) {
        media_pesan('gagal', 'Tautan bukti tidak tersedia atau formatnya tidak valid.');
        media_alihkan('media/detail_pengajuan.php?id=' . $id);
    }
    media_catat_bukti_dibuka($id);
    header('Location: ' . $tautan_bukti);   // hanya http/https (sudah divalidasi)
    exit;
}


// 2. Data pendukung
$riwayat = media_ambil_semua($koneksi, "
    SELECT r.keputusan, r.catatan, r.diperiksa_pada, u.nama_lengkap AS pemeriksa
    FROM riwayat_verifikasi r
    INNER JOIN pengguna u ON u.id_pengguna = r.id_pemeriksa
    WHERE r.id_pengajuan = ?
    ORDER BY r.diperiksa_pada ASC, r.id_verifikasi ASC
", 'i', [$id]);

$publikasi = media_ambil_semua($koneksi, "
    SELECT pb.media_publikasi, pb.tautan_publikasi, pb.diterbitkan_pada, u.nama_lengkap AS penerbit
    FROM publikasi pb
    INNER JOIN pengguna u ON u.id_pengguna = pb.id_penerbit
    WHERE pb.id_pengajuan = ?
    ORDER BY pb.diterbitkan_pada ASC
", 'i', [$id]);

$rekam = media_ambil_satu($koneksi, "
    SELECT COUNT(*) AS total,
           COALESCE(SUM(status = 'terbit'), 0) AS terbit,
           COALESCE(SUM(status = 'tolak'), 0)  AS tolak
    FROM pengajuan WHERE id_pengguna = ?
", 'i', [(int)$p['id_pengguna']]);

$sudah_dibuka = $tautan_valid && media_bukti_sudah_dibuka($id);
$waktu_buka   = $_SESSION['bukti_dibuka'][$id]['waktu'] ?? null;

// Isian & galat dari percobaan sebelumnya (diisi oleh file aksi)
$isian = $_SESSION['isian_media'] ?? [];
$galat = $_SESSION['galat_media'] ?? [];
unset($_SESSION['isian_media'], $_SESSION['galat_media']);
$isi = fn(string $k, string $bawaan = '') => (string)($isian[$k] ?? $bawaan);
$alasan_lama = (array)($isian['alasan'] ?? []);

$judul_halaman = 'Pemeriksaan Pengajuan';
$menu_aktif = 'pengajuan';

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php'; ?>

<a class="media-kembali" href="<?php echo media_url('media/pengajuan.php'); ?>">
    <?php echo media_ikon('kembali', 16); ?> Kembali ke Daftar Pengajuan
</a>

<div class="rams-page-heading">
    <h1>Pengajuan #<?php echo (int)$p['id_pengajuan']; ?></h1>
    <p>Diajukan <?php echo media_tgl($p['dibuat_pada'], true); ?> · diperbarui <?php echo media_tgl($p['diubah_pada'], true); ?></p>
</div>

<?php media_tampilkan_pesan(); ?>

<div class="media-detail">

    <!-- KOLOM KIRI: data pengajuan -->
    <div>
        <section class="rams-card">
            <div class="media-baris-cip">
                <?php echo media_lencana($p['status']); ?>
                <span class="media-chip"><?php echo media_esc(MEDIA_KATEGORI[$p['kategori']] ?? $p['kategori']); ?> · <?php echo media_esc($p['subkategori']); ?></span>
                <span class="media-chip"><?php echo media_esc(MEDIA_TINGKAT[$p['tingkat_kegiatan']] ?? $p['tingkat_kegiatan']); ?></span>
            </div>
            <h2 class="media-judul-prestasi"><?php echo media_esc($p['judul']); ?></h2>

            <dl class="media-data">
                <div><dt>Capaian</dt><dd><?php echo media_esc($p['capaian']); ?></dd></div>
                <div><dt>Nama kegiatan</dt><dd><?php echo media_esc($p['nama_kegiatan']); ?></dd></div>
                <div><dt>Penyelenggara</dt><dd><?php echo media_esc($p['penyelenggara']); ?></dd></div>
                <div><dt>Tanggal kegiatan</dt><dd><?php echo media_tgl($p['tanggal_kegiatan']); ?></dd></div>
                <div><dt>Lokasi</dt><dd><?php echo media_esc($p['lokasi'] ?: '-'); ?></dd></div>
                <div><dt>Tingkat</dt><dd><?php echo media_esc(MEDIA_TINGKAT[$p['tingkat_kegiatan']] ?? $p['tingkat_kegiatan']); ?></dd></div>
                <div class="media-penuh"><dt>Deskripsi</dt><dd><?php echo nl2br(media_esc($p['deskripsi'])); ?></dd></div>
            </dl>
        </section>

        <!-- Tautan bukti -->
        <section class="rams-card">
            <h2 class="rams-card-title">Tautan Bukti Pendukung</h2>
            <?php if ($tautan_valid): ?>
                <p class="media-tautan-teks"><?php echo media_esc($tautan_bukti); ?></p>
                <div class="media-baris-cip">
                    <a class="rams-btn rams-btn-accent" target="_blank" rel="noopener noreferrer" data-buka-bukti
                       href="<?php echo media_url('media/detail_pengajuan.php?id=' . $id . '&buka=1'); ?>">
                        <?php echo media_ikon('tautan', 16); ?> Buka &amp; Periksa Tautan Bukti
                    </a>
                    <?php if ($sudah_dibuka): ?>
                        <span class="media-chip media-chip-ok">✓ Sudah dibuka pukul <?php echo date('H.i', (int)$waktu_buka); ?></span>
                    <?php else: ?>
                        <span class="media-chip media-chip-peringatan">Belum dibuka</span>
                    <?php endif; ?>
                </div>
                <p class="media-sub" style="margin-top:10px">
                    Tautan terbuka di tab baru. Periksa sendiri apakah Google Drive dapat dibuka tanpa login,
                    berisi sertifikat dan foto dokumentasi, serta sesuai dengan data di atas.
                </p>
            <?php else: ?>
                <div class="media-pesan media-pesan-gagal" style="margin:0">
                    Mahasiswa tidak melampirkan tautan bukti<?php echo $tautan_bukti !== '' ? ' yang valid' : ''; ?>.
                    Pengajuan ini tidak dapat dipublikasikan dan hanya dapat ditolak.
                </div>
            <?php endif; ?>
        </section>

        <!-- Riwayat verifikasi -->
        <section class="rams-card">
            <h2 class="rams-card-title">Riwayat Verifikasi</h2>
            <ol class="media-linimasa">
                <li class="media-lini-kirim">
                    <strong>Pengajuan dibuat</strong>
                    <span class="media-sub"><?php echo media_tgl($p['dibuat_pada'], true); ?></span>
                </li>
                <?php foreach ($riwayat as $r): ?>
                    <li class="media-lini-<?php echo media_esc($r['keputusan']); ?>">
                        <strong><?php echo $r['keputusan'] === 'tolak' ? 'Ditolak' : 'Diterbitkan'; ?></strong>
                        oleh <?php echo media_esc($r['pemeriksa']); ?>
                        <span class="media-sub"><?php echo media_tgl($r['diperiksa_pada'], true); ?></span>
                        <?php if (trim((string)$r['catatan']) !== ''): ?>
                            <div class="media-catatan"><?php echo nl2br(media_esc($r['catatan'])); ?></div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                <?php if ($p['status'] === 'terkirim'): ?>
                    <li class="media-lini-menunggu">
                        <strong><?php echo $riwayat ? 'Dikirim ulang, menunggu pemeriksaan' : 'Menunggu pemeriksaan Tim Media'; ?></strong>
                    </li>
                <?php endif; ?>
            </ol>
        </section>

        <!-- Publikasi -->
        <section class="rams-card">
            <h2 class="rams-card-title">Tautan Publikasi</h2>
            <?php if (!$publikasi): ?>
                <p class="media-sub">Belum ada publikasi.</p>
            <?php else: ?>
                <ul class="media-daftar">
                    <?php foreach ($publikasi as $pb): ?>
                        <li>
                            <span>
                                <span class="media-chip"><?php echo media_esc(MEDIA_PUBLIKASI[$pb['media_publikasi']] ?? $pb['media_publikasi']); ?></span>
                                <a href="<?php echo media_esc($pb['tautan_publikasi']); ?>" target="_blank" rel="noopener noreferrer" class="media-putus">
                                    <?php echo media_esc($pb['tautan_publikasi']); ?>
                                </a>
                            </span>
                            <span class="media-sub media-nowrap"><?php echo media_tgl($pb['diterbitkan_pada']); ?> · <?php echo media_esc($pb['penerbit']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <!-- KOLOM KANAN: identitas & keputusan -->
    <aside>
        <section class="rams-card">
            <h2 class="rams-card-title">Identitas Mahasiswa</h2>
            <div class="media-orang">
                <span class="rams-avatar"><?php echo media_esc(strtoupper(mb_substr($p['nama_lengkap'], 0, 1))); ?></span>
                <span>
                    <strong><?php echo media_esc($p['nama_lengkap']); ?></strong>
                    <span class="media-sub"><?php echo media_esc($p['surel']); ?></span>
                </span>
            </div>
            <dl class="media-data media-data-satu">
                <div><dt>NIM</dt><dd><?php echo media_esc($p['nomor_identitas'] ?: '-'); ?></dd></div>
                <div><dt>Terdaftar</dt><dd><?php echo media_tgl($p['akun_dibuat']); ?></dd></div>
                <div><dt>Riwayat pengajuan</dt><dd><?php echo (int)$rekam['total']; ?> pengajuan · <?php echo (int)$rekam['terbit']; ?> terbit · <?php echo (int)$rekam['tolak']; ?> ditolak</dd></div>
            </dl>
        </section>

        <?php if ($p['status'] === 'terkirim'): ?>
        <section class="rams-card media-panel" id="keputusan">
            <h2 class="rams-card-title">Keputusan Pemeriksaan</h2>

            <?php if ($galat): ?>
                <div class="media-pesan media-pesan-gagal">
                    <?php foreach ($galat as $g): ?><div>• <?php echo media_esc($g); ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <ol class="media-langkah">
                <li class="<?php echo $sudah_dibuka ? 'selesai' : ''; ?>">Buka tautan bukti di tab baru</li>
                <li>Nilai akses Google Drive</li>
                <li>Konfirmasi lalu ambil keputusan</li>
            </ol>

            <?php if ($tautan_valid && !$sudah_dibuka): ?>
                <div class="media-pesan media-pesan-info">
                    Tekan <b>Buka &amp; Periksa Tautan Bukti</b> terlebih dahulu. Formulir keputusan aktif setelah tautan dibuka
                    (halaman ini memuat ulang otomatis).
                </div>
            <?php endif; ?>

            <!-- Satu formulir, dua tombol: Tolak -> aksi/tolak_pengajuan.php, Publikasikan -> aksi/simpan_publikasi.php -->
            <form method="post" action="<?php echo media_url('aksi/tolak_pengajuan.php'); ?>" class="media-form-keputusan">
                <?php echo media_csrf_field(); ?>
                <input type="hidden" name="id_pengajuan" value="<?php echo $id; ?>">

                <fieldset <?php echo ($tautan_valid && !$sudah_dibuka) ? 'disabled' : ''; ?>>
                    <div class="rams-form-group">
                        <label>Hasil pemeriksaan akses tautan <span class="media-wajib">*</span></label>
                        <?php foreach (MEDIA_HASIL_AKSES as $k => $label):
                            $terpilih = $isi('hasil_akses', $tautan_valid ? '' : 'tidak_dapat') === $k; ?>
                            <label class="media-pilihan">
                                <input type="radio" name="hasil_akses" value="<?php echo $k; ?>" <?php echo $terpilih ? 'checked' : ''; ?>
                                    <?php echo (!$tautan_valid && $k !== 'tidak_dapat') ? 'disabled' : ''; ?>>
                                <?php echo $label; ?>
                            </label>
                        <?php endforeach; ?>
                        <span class="media-sub">Dinilai oleh petugas, bukan dideteksi otomatis oleh sistem.</span>
                    </div>

                    <label class="media-pilihan media-konfirmasi">
                        <input type="checkbox" name="konfirmasi" value="1" <?php echo $isi('konfirmasi') === '1' ? 'checked' : ''; ?>>
                        Saya menyatakan bukti pendukung telah saya periksa.
                    </label>

                    <!-- Bagian TOLAK -->
                    <div class="media-bagian media-bagian-tolak">
                        <h3>Tolak pengajuan</h3>
                        <div class="rams-form-group">
                            <label>Alasan penolakan (boleh lebih dari satu) <span class="media-wajib">*</span></label>
                            <?php foreach (MEDIA_ALASAN_TOLAK as $k => $label): ?>
                                <label class="media-pilihan">
                                    <input type="checkbox" name="alasan[]" value="<?php echo $k; ?>" <?php echo in_array($k, $alasan_lama, true) ? 'checked' : ''; ?>>
                                    <?php echo $label; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="rams-form-group">
                            <label for="catatan">Catatan tambahan untuk mahasiswa</label>
                            <textarea id="catatan" name="catatan" maxlength="1000"
                                      placeholder="Jelaskan apa yang perlu diperbaiki. Wajib diisi jika memilih Alasan lainnya."><?php echo media_esc($isi('catatan')); ?></textarea>
                        </div>
                        <button type="submit" class="rams-btn rams-btn-danger media-penuh-lebar"
                                formaction="<?php echo media_url('aksi/tolak_pengajuan.php'); ?>"
                                data-konfirmasi="Tolak pengajuan ini? Mahasiswa akan melihat alasan penolakan.">
                            <?php echo media_ikon('silang', 16); ?> Tolak Pengajuan
                        </button>
                    </div>

                    <!-- Bagian PUBLIKASI -->
                    <div class="media-bagian media-bagian-terbit">
                        <h3>Publikasikan prestasi</h3>
                        <?php if (!$tautan_valid): ?>
                            <p class="media-sub">Tidak tersedia karena tautan bukti tidak ada.</p>
                        <?php else: ?>
                            <div class="rams-form-group">
                                <label for="media_publikasi">Media publikasi <span class="media-wajib">*</span></label>
                                <select id="media_publikasi" name="media_publikasi">
                                    <?php foreach (MEDIA_PUBLIKASI as $k => $label): ?>
                                        <option value="<?php echo $k; ?>" <?php echo $isi('media_publikasi') === $k ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="rams-form-group">
                                <label for="tautan_publikasi">URL publikasi <span class="media-wajib">*</span></label>
                                <input type="url" id="tautan_publikasi" name="tautan_publikasi" maxlength="500"
                                       value="<?php echo media_esc($isi('tautan_publikasi')); ?>" placeholder="https://www.instagram.com/p/...">
                            </div>
                            <div class="rams-form-group">
                                <label for="tanggal_publikasi">Tanggal publikasi <span class="media-wajib">*</span></label>
                                <input type="date" id="tanggal_publikasi" name="tanggal_publikasi"
                                       value="<?php echo media_esc($isi('tanggal_publikasi', date('Y-m-d'))); ?>" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <input type="hidden" name="kembali" value="detail">
                            <button type="submit" class="rams-btn media-btn-sukses media-penuh-lebar"
                                    formaction="<?php echo media_url('aksi/simpan_publikasi.php'); ?>"
                                    data-konfirmasi="Publikasikan prestasi ini? Status akan berubah menjadi Terbit.">
                                <?php echo media_ikon('toa', 16); ?> Simpan Publikasi &amp; Terbitkan
                            </button>
                        <?php endif; ?>
                    </div>
                </fieldset>
            </form>
        </section>

        <?php elseif ($p['status'] === 'terbit'): ?>
        <section class="rams-card">
            <h2 class="rams-card-title">Tambah Tautan Publikasi</h2>
            <p class="media-sub" style="margin-bottom:12px">Prestasi sudah terbit. Tautan publikasi di media lain boleh ditambahkan.</p>
            <form method="post" action="<?php echo media_url('aksi/simpan_publikasi.php'); ?>">
                <?php echo media_csrf_field(); ?>
                <input type="hidden" name="id_pengajuan" value="<?php echo $id; ?>">
                <input type="hidden" name="kembali" value="detail">
                <div class="rams-form-group">
                    <label for="media_publikasi">Media publikasi</label>
                    <select id="media_publikasi" name="media_publikasi">
                        <?php foreach (MEDIA_PUBLIKASI as $k => $label): ?>
                            <option value="<?php echo $k; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="rams-form-group">
                    <label for="tautan_publikasi">URL publikasi</label>
                    <input type="url" id="tautan_publikasi" name="tautan_publikasi" maxlength="500" required placeholder="https://...">
                </div>
                <div class="rams-form-group">
                    <label for="tanggal_publikasi">Tanggal publikasi</label>
                    <input type="date" id="tanggal_publikasi" name="tanggal_publikasi" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <button type="submit" class="rams-btn rams-btn-primary media-penuh-lebar">Tambah Tautan</button>
            </form>
        </section>

        <?php else: ?>
        <section class="rams-card">
            <h2 class="rams-card-title">Menunggu Perbaikan</h2>
            <p class="media-sub">Pengajuan ini ditolak. Keputusan berikutnya dapat diambil setelah mahasiswa memperbaiki dan mengirim ulang.</p>
        </section>
        <?php endif; ?>
    </aside>
</div>

<script src="<?php echo RAMS_BASE_URL; ?>/aset/js/media.js"></script>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
