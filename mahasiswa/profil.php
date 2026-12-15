<?php
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna = (int)$_SESSION['id_pengguna'];
$judul_halaman = 'Profil Saya';
$menu_aktif = 'profil';

$pesan_sukses = '';
$pesan_error  = '';

// Proses ganti password opsional di halaman profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass_lama = $_POST['kata_sandi_lama'] ?? '';
    $pass_baru = $_POST['kata_sandi_baru'] ?? '';
    $pass_konf = $_POST['konfirmasi_sandi'] ?? '';

    if ($pass_lama === '' || $pass_baru === '' || $pass_konf === '') {
        $pesan_error = "Semua kolom kata sandi wajib diisi.";
    } elseif (strlen($pass_baru) < 6) {
        $pesan_error = "Kata sandi baru minimal 6 karakter.";
    } elseif ($pass_baru !== $pass_konf) {
        $pesan_error = "Konfirmasi kata sandi baru tidak cocok.";
    } else {
        $stmt_cek = mysqli_prepare($koneksi, "SELECT kata_sandi FROM pengguna WHERE id_pengguna = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, "i", $id_pengguna);
        mysqli_stmt_execute($stmt_cek);
        $row_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
        mysqli_stmt_close($stmt_cek);

        if (!$row_user || !password_verify($pass_lama, $row_user['kata_sandi'])) {
            $pesan_error = "Kata sandi lama tidak sesuai.";
        } else {
            $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
            $stmt_upd = mysqli_prepare($koneksi, "UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?");
            mysqli_stmt_bind_param($stmt_upd, "si", $hash_baru, $id_pengguna);
            if (mysqli_stmt_execute($stmt_upd)) {
                $pesan_sukses = "Kata sandi berhasil diperbarui.";
            } else {
                $pesan_error = "Gagal memperbarui kata sandi.";
            }
            mysqli_stmt_close($stmt_upd);
        }
    }
}

$stmt = mysqli_prepare($koneksi, "SELECT nama_lengkap, nomor_identitas, surel, peran, dibuat_pada FROM pengguna WHERE id_pengguna = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id_pengguna);
mysqli_stmt_execute($stmt);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

include __DIR__ . '/../komponen/kepala.php';
include __DIR__ . '/../komponen/navigasi.php';
?>

<div class="rams-page-heading">
    <h1>Profil Mahasiswa</h1>
    <p>Informasi identitas akun mahasiswa pada Sistem Pengelolaan Rekognisi dan Prestasi (RAMS).</p>
</div>

<?php if ($pesan_sukses !== ''): ?>
    <div class="rams-alert rams-alert-success">
        <div><strong>Berhasil!</strong> <?php echo rams_esc($pesan_sukses); ?></div>
    </div>
<?php endif; ?>

<?php if ($pesan_error !== ''): ?>
    <div class="rams-alert rams-alert-danger">
        <div><strong>Gagal!</strong> <?php echo rams_esc($pesan_error); ?></div>
    </div>
<?php endif; ?>

<div class="rams-card">
    <h2 class="rams-card-title">Data Identitas Mahasiswa</h2>
    <div class="rams-detail-grid">
        <div class="rams-detail-item">
            <small>Nama Lengkap</small>
            <strong><?php echo rams_esc($profil['nama_lengkap'] ?? '-'); ?></strong>
        </div>
        <div class="rams-detail-item">
            <small>Nomor Induk Mahasiswa (NIM)</small>
            <strong><?php echo rams_esc($profil['nomor_identitas'] ?? '-'); ?></strong>
        </div>
        <div class="rams-detail-item">
            <small>Surel (Email)</small>
            <strong><?php echo rams_esc($profil['surel'] ?? '-'); ?></strong>
        </div>
        <div class="rams-detail-item">
            <small>Peran &amp; Tanggal Terdaftar</small>
            <strong><?php echo rams_esc(ucfirst($profil['peran'] ?? 'mahasiswa')); ?> • <?php echo date('d M Y', strtotime($profil['dibuat_pada'] ?? 'now')); ?></strong>
        </div>
    </div>
</div>

<div class="rams-card">
    <h2 class="rams-card-title">Ubah Kata Sandi</h2>
    <form method="POST" action="">
        <div class="rams-form-grid">
            <div class="rams-form-group rams-form-full">
                <label for="kata_sandi_lama">Kata Sandi Lama</label>
                <input type="password" id="kata_sandi_lama" name="kata_sandi_lama" required>
            </div>
            <div class="rams-form-group">
                <label for="kata_sandi_baru">Kata Sandi Baru</label>
                <input type="password" id="kata_sandi_baru" name="kata_sandi_baru" required minlength="6">
            </div>
            <div class="rams-form-group">
                <label for="konfirmasi_sandi">Konfirmasi Kata Sandi Baru</label>
                <input type="password" id="konfirmasi_sandi" name="konfirmasi_sandi" required minlength="6">
            </div>
        </div>
        <button type="submit" class="rams-btn rams-btn-primary" style="margin-top:16px">Simpan Kata Sandi Baru</button>
    </form>
</div>

<?php include __DIR__ . '/../komponen/kaki.php'; ?>
