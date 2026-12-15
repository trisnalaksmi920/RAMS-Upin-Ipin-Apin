<?php
/**
 * =====================================
 * RAMS - MANAJEMEN PENGGUNA (TIM MEDIA)
 * =====================================
 * - Melihat seluruh mahasiswa (NIM, email, jumlah pengajuan).
 * - Melihat seluruh akun Tim Media.
 * - Membuat akun Tim Media baru (password_hash, email & nomor identitas tidak boleh duplikat).
 * Registrasi publik (proses_daftar.php milik Anggota 1) tetap hanya membuat peran mahasiswa;
 * akun Tim Media HANYA dibuat dari halaman ini oleh Tim Media yang sudah login.
 */

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/fungsi_media.php';

$judul_halaman = 'Manajemen Pengguna';
$menu_aktif = 'pengguna';


// =====================================
// 1. PROSES TAMBAH AKUN TIM MEDIA (POST)
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    media_wajib_post_csrf('media/pengguna.php');

    $nama   = preg_replace('/\s+/', ' ', trim((string)($_POST['nama_lengkap'] ?? '')));
    $surel  = strtolower(trim((string)($_POST['surel'] ?? '')));
    $nomor  = trim((string)($_POST['nomor_identitas'] ?? ''));
    $sandi  = (string)($_POST['kata_sandi'] ?? '');
    $ulangi = (string)($_POST['ulangi_kata_sandi'] ?? '');
    $galat  = [];

    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 150 || !preg_match("/^[\p{L} .'\-]+$/u", $nama)) {
        $galat[] = 'Nama lengkap 3–150 karakter dan hanya berisi huruf, spasi, titik, apostrof, atau tanda hubung.';
    }

    if (!filter_var($surel, FILTER_VALIDATE_EMAIL) || strlen($surel) > 150) {
        $galat[] = 'Format email tidak valid.';
    } elseif (media_ambil_satu($koneksi, 'SELECT 1 AS ada FROM pengguna WHERE surel = ?', 's', [$surel])) {
        $galat[] = 'Email sudah digunakan oleh akun lain.';
    }

    // Nomor identitas (NIP/NIM) opsional untuk Tim Media, tetapi jika diisi harus unik
    if ($nomor !== '') {
        if (!preg_match('/^[A-Za-z0-9.\-]{5,30}$/', $nomor)) {
            $galat[] = 'Nomor identitas 5–30 karakter (huruf, angka, titik, atau tanda hubung).';
        } elseif (media_ambil_satu($koneksi, 'SELECT 1 AS ada FROM pengguna WHERE nomor_identitas = ?', 's', [$nomor])) {
            $galat[] = 'Nomor identitas sudah terdaftar (bisa jadi NIM mahasiswa).';
        }
    }

    if (strlen($sandi) < 8 || !preg_match('/[A-Za-z]/', $sandi) || !preg_match('/\d/', $sandi)) {
        $galat[] = 'Kata sandi minimal 8 karakter dan mengandung huruf serta angka.';
    } elseif ($sandi !== $ulangi) {
        $galat[] = 'Konfirmasi kata sandi tidak sama.';
    }

    if ($galat) {
        $_SESSION['galat_media'] = $galat;
        $_SESSION['isian_media'] = ['nama_lengkap' => $nama, 'surel' => $surel, 'nomor_identitas' => $nomor];
        media_pesan('gagal', 'Akun Tim Media belum dibuat.');
        media_alihkan('media/pengguna.php#tambah');
    }

    try {
        // Peran ditetapkan langsung 'media' di server, tidak diambil dari input
        media_jalankan($koneksi,
            "INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran)
             VALUES (?, ?, ?, ?, 'media')",
            'ssss', [$nama, $nomor !== '' ? $nomor : null, $surel, password_hash($sandi, PASSWORD_DEFAULT)]);
        media_pesan('sukses', 'Akun Tim Media "' . $nama . '" berhasil dibuat.');
    } catch (mysqli_sql_exception $e) {
        // 1062 = duplikat (mis. dua petugas mendaftarkan email yang sama bersamaan)
        media_pesan('gagal', $e->getCode() === 1062
            ? 'Email atau nomor identitas baru saja terdaftar. Gunakan data lain.'
            : 'Terjadi kesalahan pada basis data. Akun belum dibuat.');
    }
    media_alihkan('media/pengguna.php');
}


// =====================================
// 2. DATA PENGGUNA (GET)
// =====================================
$cari = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$syarat_cari = '';
$tipe = '';
$param = [];
if ($cari !== '') {
    $syarat_cari = 'AND (u.nama_lengkap LIKE ? OR u.surel LIKE ? OR u.nomor_identitas LIKE ?)';
    $tipe = 'sss';
    $param = ["%$cari%", "%$cari%", "%$cari%"];
}

$mahasiswa = media_ambil_semua($koneksi, "
    SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.dibuat_pada,
           COUNT(p.id_pengajuan) AS jml_pengajuan,
           COALESCE(SUM(p.status = 'terbit'), 0) AS jml_terbit
    FROM pengguna u
    LEFT JOIN pengajuan p ON p.id_pengguna = u.id_pengguna
    WHERE u.peran = 'mahasiswa' $syarat_cari
    GROUP BY u.id_pengguna
    ORDER BY u.nama_lengkap
", $tipe, $param);

$tim_media = media_ambil_semua($koneksi, "
    SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.dibuat_pada,
           (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pemeriksa = u.id_pengguna) AS jml_keputusan
    FROM pengguna u
    WHERE u.peran = 'media' $syarat_cari
    ORDER BY u.nama_lengkap
", $tipe, $param);

$galat = $_SESSION['galat_media'] ?? [];
$isian = $_SESSION['isian_media'] ?? [];
unset($_SESSION['galat_media'], $_SESSION['isian_media']);

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php'; ?>

<div class="rams-page-heading">
    <h1>Manajemen Pengguna</h1>
    <p>Daftar mahasiswa dan Tim Media. Akun Tim Media hanya dapat dibuat dari halaman ini.</p>
</div>

<?php media_tampilkan_pesan(); ?>

<form class="rams-card media-filter media-filter-ringkas" method="get" action="">
    <div class="rams-form-group media-filter-cari">
        <label for="q">Cari pengguna</label>
        <input type="search" id="q" name="q" value="<?php echo media_esc($cari); ?>" placeholder="Nama, NIM, atau email">
    </div>
    <div class="media-filter-aksi">
        <button type="submit" class="rams-btn rams-btn-primary"><?php echo media_ikon('cari', 16); ?> Cari</button>
        <?php if ($cari !== ''): ?>
            <a class="rams-btn rams-btn-outline" href="<?php echo media_url('media/pengguna.php'); ?>">Atur ulang</a>
        <?php endif; ?>
    </div>
</form>

<div class="media-detail">
    <div>
        <!-- Mahasiswa -->
        <section class="rams-card">
            <div class="media-kepala-kartu">
                <h2><?php echo media_ikon('pengguna', 22); ?> Mahasiswa</h2>
                <span class="media-sub"><b><?php echo count($mahasiswa); ?></b> akun</span>
            </div>
            <div class="rams-table-wrapper">
                <table class="rams-table media-tabel">
                    <thead>
                        <tr><th>No.</th><th>Nama</th><th>NIM</th><th>Email</th><th>Pengajuan</th><th>Terdaftar</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$mahasiswa): ?>
                        <tr><td colspan="6" class="media-kosong">Tidak ada mahasiswa yang cocok.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($mahasiswa as $i => $m): ?>
                        <tr>
                            <td data-label="No."><?php echo $i + 1; ?></td>
                            <td data-label="Nama"><?php echo media_esc($m['nama_lengkap']); ?></td>
                            <td data-label="NIM"><?php echo media_esc($m['nomor_identitas'] ?: '-'); ?></td>
                            <td data-label="Email" class="media-putus"><?php echo media_esc($m['surel']); ?></td>
                            <td data-label="Pengajuan"><?php echo (int)$m['jml_pengajuan']; ?> <span class="media-sub">(<?php echo (int)$m['jml_terbit']; ?> terbit)</span></td>
                            <td data-label="Terdaftar" class="media-nowrap"><?php echo media_tgl($m['dibuat_pada']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Tim Media -->
        <section class="rams-card">
            <div class="media-kepala-kartu">
                <h2><?php echo media_ikon('toa', 22); ?> Tim Media</h2>
                <span class="media-sub"><b><?php echo count($tim_media); ?></b> akun</span>
            </div>
            <div class="rams-table-wrapper">
                <table class="rams-table media-tabel">
                    <thead>
                        <tr><th>No.</th><th>Nama</th><th>Nomor Identitas</th><th>Email</th><th>Keputusan</th><th>Terdaftar</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tim_media as $i => $t): ?>
                        <tr>
                            <td data-label="No."><?php echo $i + 1; ?></td>
                            <td data-label="Nama">
                                <span><?php echo media_esc($t['nama_lengkap']); ?>
                                    <?php if ((int)$t['id_pengguna'] === (int)$_SESSION['id_pengguna']): ?>
                                        <span class="media-chip media-chip-ok">Akun Anda</span>
                                    <?php endif; ?></span>
                            </td>
                            <td data-label="Nomor Identitas"><?php echo media_esc($t['nomor_identitas'] ?: '-'); ?></td>
                            <td data-label="Email" class="media-putus"><?php echo media_esc($t['surel']); ?></td>
                            <td data-label="Keputusan"><?php echo (int)$t['jml_keputusan']; ?></td>
                            <td data-label="Terdaftar" class="media-nowrap"><?php echo media_tgl($t['dibuat_pada']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Tambah Tim Media -->
    <aside>
        <section class="rams-card media-panel" id="tambah">
            <h2 class="rams-card-title">Tambah Akun Tim Media</h2>

            <?php if ($galat): ?>
                <div class="media-pesan media-pesan-gagal">
                    <?php foreach ($galat as $g): ?><div>• <?php echo media_esc($g); ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo media_url('media/pengguna.php'); ?>">
                <?php echo media_csrf_field(); ?>
                <div class="rams-form-group">
                    <label for="nama_lengkap">Nama lengkap <span class="media-wajib">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="150" required
                           value="<?php echo media_esc($isian['nama_lengkap'] ?? ''); ?>">
                </div>
                <div class="rams-form-group">
                    <label for="surel">Email <span class="media-wajib">*</span></label>
                    <input type="email" id="surel" name="surel" maxlength="150" required
                           value="<?php echo media_esc($isian['surel'] ?? ''); ?>" placeholder="nama@undiksha.ac.id">
                </div>
                <div class="rams-form-group">
                    <label for="nomor_identitas">Nomor identitas / NIP <small>(opsional)</small></label>
                    <input type="text" id="nomor_identitas" name="nomor_identitas" maxlength="30"
                           value="<?php echo media_esc($isian['nomor_identitas'] ?? ''); ?>">
                </div>
                <div class="rams-form-group">
                    <label for="kata_sandi">Kata sandi awal <span class="media-wajib">*</span></label>
                    <input type="password" id="kata_sandi" name="kata_sandi" minlength="8" required autocomplete="new-password">
                    <span class="media-sub">Minimal 8 karakter, berisi huruf dan angka.</span>
                </div>
                <div class="rams-form-group">
                    <label for="ulangi_kata_sandi">Ulangi kata sandi <span class="media-wajib">*</span></label>
                    <input type="password" id="ulangi_kata_sandi" name="ulangi_kata_sandi" minlength="8" required autocomplete="new-password">
                </div>
                <button type="submit" class="rams-btn rams-btn-primary media-penuh-lebar">Buat Akun Tim Media</button>
            </form>
        </section>
    </aside>
</div>

<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
