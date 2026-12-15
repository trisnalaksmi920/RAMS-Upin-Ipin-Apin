<?php
/**
 * =====================================
 * RAMS - LAPORAN & REKAPITULASI (TIM MEDIA)
 * =====================================
 * Rekap dinamis: total prestasi, per kategori, per tingkat, per tahun (tanggal kegiatan),
 * dan per status. Dapat disaring per tahun dan status, dilengkapi grafik Chart.js
 * dan tombol cetak.
 */

require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/fungsi_media.php';

$judul_halaman = 'Laporan & Rekapitulasi';
$menu_aktif = 'laporan';


// 1. Filter
$daftar_tahun = array_map('intval', array_column(media_ambil_semua($koneksi,
    'SELECT DISTINCT YEAR(tanggal_kegiatan) AS tahun FROM pengajuan ORDER BY tahun DESC'), 'tahun'));
$tahun  = in_array((int)($_GET['tahun'] ?? 0), $daftar_tahun, true) ? (int)$_GET['tahun'] : 0;
$status = array_key_exists($_GET['status'] ?? '', MEDIA_STATUS) ? $_GET['status'] : '';

$syarat = []; $tipe = ''; $param = [];
if ($tahun)          { $syarat[] = 'YEAR(tanggal_kegiatan) = ?'; $tipe .= 'i'; $param[] = $tahun; }
if ($status !== '')  { $syarat[] = 'status = ?';                 $tipe .= 's'; $param[] = $status; }
$where = $syarat ? 'WHERE ' . implode(' AND ', $syarat) : '';

$kolom_status = "COUNT(*) AS total,
    COALESCE(SUM(status = 'terkirim'), 0) AS terkirim,
    COALESCE(SUM(status = 'tolak'), 0)    AS tolak,
    COALESCE(SUM(status = 'terbit'), 0)   AS terbit";


// 2. Ringkasan
$ringkas = media_ambil_satu($koneksi, "SELECT $kolom_status FROM pengajuan $where", $tipe, $param);

/** Mengubah hasil GROUP BY menjadi array lengkap sesuai urutan referensi (nilai kosong = 0). */
function media_rekap_lengkap(array $baris, string $kunci, array $referensi): array
{
    $hasil = [];
    foreach ($referensi as $k => $label) {
        $hasil[$k] = ['label' => $label, 'total' => 0, 'terkirim' => 0, 'tolak' => 0, 'terbit' => 0];
    }
    foreach ($baris as $b) {
        if (isset($hasil[$b[$kunci]])) {
            foreach (['total', 'terkirim', 'tolak', 'terbit'] as $s) {
                $hasil[$b[$kunci]][$s] = (int)$b[$s];
            }
        }
    }
    return $hasil;
}

// 3. Rekap per kategori, tingkat, tahun
$per_kategori = media_rekap_lengkap(
    media_ambil_semua($koneksi, "SELECT kategori, $kolom_status FROM pengajuan $where GROUP BY kategori", $tipe, $param),
    'kategori', MEDIA_KATEGORI);

$per_tingkat = media_rekap_lengkap(
    media_ambil_semua($koneksi, "SELECT tingkat_kegiatan, $kolom_status FROM pengajuan $where GROUP BY tingkat_kegiatan", $tipe, $param),
    'tingkat_kegiatan', MEDIA_TINGKAT);

$baris_tahun = media_ambil_semua($koneksi,
    "SELECT YEAR(tanggal_kegiatan) AS tahun, $kolom_status FROM pengajuan $where GROUP BY tahun ORDER BY tahun", $tipe, $param);
$per_tahun = media_rekap_lengkap($baris_tahun, 'tahun',
    array_combine(array_column($baris_tahun, 'tahun'), array_column($baris_tahun, 'tahun')) ?: []);

// 4. Subkategori terbanyak (prestasi terbit)
$sub_teratas = media_ambil_semua($koneksi, "
    SELECT kategori, subkategori, COUNT(*) AS jumlah
    FROM pengajuan " . ($where ? $where . " AND status = 'terbit'" : "WHERE status = 'terbit'") . "
    GROUP BY kategori, subkategori
    ORDER BY jumlah DESC, subkategori
    LIMIT 5
", $tipe, $param);

// 5. Data untuk Chart.js
$data_grafik = [
    'status'   => ['label' => array_values(MEDIA_STATUS),
                   'nilai' => [(int)$ringkas['terkirim'], (int)$ringkas['tolak'], (int)$ringkas['terbit']]],
    'kategori' => ['label' => array_column($per_kategori, 'label'),
                   'terkirim' => array_column($per_kategori, 'terkirim'),
                   'tolak'    => array_column($per_kategori, 'tolak'),
                   'terbit'   => array_column($per_kategori, 'terbit')],
    'tingkat'  => ['label' => array_column($per_tingkat, 'label'),
                   'nilai' => array_column($per_tingkat, 'total')],
    'tahun'    => ['label' => array_map('strval', array_column($per_tahun, 'label')),
                   'nilai' => array_column($per_tahun, 'total'),
                   'terbit'=> array_column($per_tahun, 'terbit')],
];

$keterangan_filter = ($tahun ? 'Tahun ' . $tahun : 'Semua tahun') . ' · ' . ($status !== '' ? 'Status ' . MEDIA_STATUS[$status] : 'Semua status');

/** Baris tabel rekap (dipakai beberapa tabel) */
function media_sel_rekap(array $r): string
{
    return '<td data-label="Terkirim">' . $r['terkirim'] . '</td>'
        . '<td data-label="Tolak">' . $r['tolak'] . '</td>'
        . '<td data-label="Terbit">' . $r['terbit'] . '</td>'
        . '<td data-label="Total"><b>' . $r['total'] . '</b></td>';
}

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php'; ?>

<div class="rams-page-heading">
    <h1>Laporan &amp; Rekapitulasi</h1>
    <p>Rekap prestasi berdasarkan kategori, tingkat, tahun kegiatan, dan status pengajuan.</p>
</div>

<!-- Kop khusus saat dicetak -->
<div class="media-kop-cetak">
    <strong>REKAPITULASI PRESTASI MAHASISWA</strong><br>
    Recognition and Achievement Management System (RAMS)<br>
    <?php echo media_esc($keterangan_filter); ?> · Dicetak <?php echo media_tgl(date('Y-m-d H:i:s'), true); ?> WITA
</div>

<form class="rams-card media-filter media-filter-ringkas media-tidak-dicetak" method="get" action="">
    <div class="rams-form-group">
        <label for="tahun">Tahun kegiatan</label>
        <select id="tahun" name="tahun">
            <option value="">Semua tahun</option>
            <?php foreach ($daftar_tahun as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $tahun === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
            <?php endforeach; ?>
        </select>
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
    <div class="media-filter-aksi">
        <button type="submit" class="rams-btn rams-btn-primary">Terapkan</button>
        <button type="button" class="rams-btn rams-btn-outline" data-cetak><?php echo media_ikon('cetak', 16); ?> Cetak</button>
    </div>
</form>

<!-- Ringkasan -->
<div class="media-stat-grid">
    <?php foreach ([['total', 'Total Pengajuan', 'tumpuk'], ['terkirim', 'Terkirim', 'kirim'], ['tolak', 'Tolak', 'silang'], ['terbit', 'Terbit', 'centang']] as [$k, $label, $ikon]): ?>
        <div class="media-stat media-stat-<?php echo $k; ?>">
            <span class="media-stat-ikon"><?php echo media_ikon($ikon, 26); ?></span>
            <span>
                <span class="media-stat-label"><?php echo $label; ?></span>
                <span class="media-stat-angka"><?php echo (int)$ringkas[$k]; ?></span>
            </span>
        </div>
    <?php endforeach; ?>
</div>

<!-- Grafik -->
<div class="media-dua-kolom">
    <section class="rams-card">
        <h2 class="rams-card-title">Status Pengajuan</h2>
        <div class="media-grafik"><canvas id="grafikStatus" aria-label="Grafik status pengajuan"></canvas></div>
    </section>
    <section class="rams-card">
        <h2 class="rams-card-title">Kategori per Status</h2>
        <div class="media-grafik"><canvas id="grafikKategori" aria-label="Grafik kategori per status"></canvas></div>
    </section>
    <section class="rams-card">
        <h2 class="rams-card-title">Tingkat Kegiatan</h2>
        <div class="media-grafik"><canvas id="grafikTingkat" aria-label="Grafik tingkat kegiatan"></canvas></div>
    </section>
    <section class="rams-card">
        <h2 class="rams-card-title">Tahun Kegiatan</h2>
        <div class="media-grafik"><canvas id="grafikTahun" aria-label="Grafik tahun kegiatan"></canvas></div>
    </section>
</div>

<!-- Tabel rekap -->
<div class="media-dua-kolom" style="margin-top:20px">
    <section class="rams-card">
        <h2 class="rams-card-title">Rekap per Kategori</h2>
        <div class="rams-table-wrapper">
            <table class="rams-table media-tabel media-tabel-rekap">
                <thead><tr><th>Kategori</th><th>Terkirim</th><th>Tolak</th><th>Terbit</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($per_kategori as $r): ?>
                    <tr><td data-label="Kategori"><?php echo media_esc($r['label']); ?></td><?php echo media_sel_rekap($r); ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="rams-card-title" style="margin-top:20px">Subkategori Terbit Terbanyak</h2>
        <?php if (!$sub_teratas): ?>
            <p class="media-sub">Belum ada prestasi terbit pada filter ini.</p>
        <?php else: ?>
            <ul class="media-daftar">
                <?php foreach ($sub_teratas as $s): ?>
                    <li><span><?php echo media_esc($s['subkategori']); ?> <span class="media-sub"><?php echo media_esc(MEDIA_KATEGORI[$s['kategori']] ?? $s['kategori']); ?></span></span>
                        <span class="media-chip"><?php echo (int)$s['jumlah']; ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="rams-card">
        <h2 class="rams-card-title">Rekap per Tingkat</h2>
        <div class="rams-table-wrapper">
            <table class="rams-table media-tabel media-tabel-rekap">
                <thead><tr><th>Tingkat</th><th>Terkirim</th><th>Tolak</th><th>Terbit</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($per_tingkat as $r): ?>
                    <tr><td data-label="Tingkat"><?php echo media_esc($r['label']); ?></td><?php echo media_sel_rekap($r); ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="rams-card-title" style="margin-top:20px">Rekap per Tahun</h2>
        <div class="rams-table-wrapper">
            <table class="rams-table media-tabel media-tabel-rekap">
                <thead><tr><th>Tahun</th><th>Terkirim</th><th>Tolak</th><th>Terbit</th><th>Total</th></tr></thead>
                <tbody>
                <?php if (!$per_tahun): ?>
                    <tr><td colspan="5" class="media-kosong">Tidak ada data.</td></tr>
                <?php endif; ?>
                <?php foreach ($per_tahun as $r): ?>
                    <tr><td data-label="Tahun"><?php echo media_esc($r['label']); ?></td><?php echo media_sel_rekap($r); ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Chart.js (versi dikunci) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.media-grafik').forEach(function (el) {
            el.innerHTML = '<p class="media-sub">Grafik memerlukan koneksi internet (Chart.js). Data tetap tersedia pada tabel rekap.</p>';
        });
        return;
    }
    const data = <?php echo json_encode($data_grafik, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    const warna = { navy: '#16365F', emas: '#FDC13C', terkirim: '#E9A916', tolak: '#DC2626', terbit: '#16834A', biru: '#2563EB' };
    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    Chart.defaults.color = '#1B2533';
    const umum = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };
    const sumbuBulat = { y: { beginAtZero: true, ticks: { precision: 0 } } };

    new Chart(document.getElementById('grafikStatus'), {
        type: 'doughnut',
        data: { labels: data.status.label, datasets: [{ data: data.status.nilai,
            backgroundColor: [warna.terkirim, warna.tolak, warna.terbit], borderWidth: 2 }] },
        options: umum
    });

    new Chart(document.getElementById('grafikKategori'), {
        type: 'bar',
        data: { labels: data.kategori.label, datasets: [
            { label: 'Terkirim', data: data.kategori.terkirim, backgroundColor: warna.terkirim },
            { label: 'Tolak',    data: data.kategori.tolak,    backgroundColor: warna.tolak },
            { label: 'Terbit',   data: data.kategori.terbit,   backgroundColor: warna.terbit } ] },
        options: Object.assign({}, umum, { scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } })
    });

    new Chart(document.getElementById('grafikTingkat'), {
        type: 'bar',
        data: { labels: data.tingkat.label, datasets: [{ label: 'Jumlah pengajuan', data: data.tingkat.nilai,
            backgroundColor: warna.navy, borderRadius: 6 }] },
        options: Object.assign({}, umum, { indexAxis: 'y', plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } })
    });

    new Chart(document.getElementById('grafikTahun'), {
        type: 'bar',
        data: { labels: data.tahun.label, datasets: [
            { label: 'Seluruh pengajuan', data: data.tahun.nilai, backgroundColor: warna.navy, borderRadius: 6 },
            { label: 'Terbit', data: data.tahun.terbit, backgroundColor: warna.emas, borderRadius: 6 } ] },
        options: Object.assign({}, umum, { scales: sumbuBulat })
    });
})();
</script>
<script src="<?php echo RAMS_BASE_URL; ?>/aset/js/media.js"></script>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
