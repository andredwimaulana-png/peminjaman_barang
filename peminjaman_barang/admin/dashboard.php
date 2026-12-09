<?php
// admin/dashboard.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('admin');

// ---------- Data ringkasan ----------
$ringkas = ambil_satu($koneksi, "SELECT COUNT(*) AS jenis, COALESCE(SUM(stok), 0) AS stok FROM barang");

$perStatus = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'dikembalikan' => 0];
foreach (ambil_semua($koneksi, "SELECT status, COUNT(*) AS n FROM peminjaman GROUP BY status") as $r) {
    $perStatus[$r['status']] = (int)$r['n'];
}
$totalPengajuan = array_sum($perStatus);

$terlambat      = (int)skalar($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'disetujui' AND tgl_kembali_rencana < CURDATE()");
$totalDenda     = skalar($koneksi, "SELECT COALESCE(SUM(denda), 0) FROM pengembalian");
$jumlahPeminjam = (int)skalar($koneksi, "SELECT COUNT(*) FROM users WHERE role = 'peminjam' AND status = 'aktif'");

$terbaru = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.jumlah, p.status, p.tgl_pinjam, u.nama_lengkap AS peminjam, b.nama_barang
     FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     ORDER BY p.tgl_pengajuan DESC, p.id_peminjaman DESC
     LIMIT 6");

$menipis = ambil_semua($koneksi,
    "SELECT b.kode_barang, b.nama_barang, b.stok, k.nama_kategori
     FROM barang b INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     WHERE b.stok <= ?
     ORDER BY b.stok, b.nama_barang
     LIMIT 6", 'i', [STOK_MENIPIS]);

$daftarTelat = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.jumlah, u.nama_lengkap AS peminjam, b.nama_barang,
            DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS lewat
     FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     WHERE p.status = 'disetujui' AND p.tgl_kembali_rencana < CURDATE()
     ORDER BY lewat DESC
     LIMIT 5");

// Tren 6 bulan terakhir
$namaBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tren = [];
for ($i = 5; $i >= 0; $i--) {
    $t = strtotime("first day of -$i month");
    $tren[date('Y-m', $t)] = ['label' => $namaBulan[(int)date('n', $t)], 'n' => 0];
}
$rows = ambil_semua($koneksi,
    "SELECT DATE_FORMAT(tgl_pengajuan, '%Y-%m') AS ym, COUNT(*) AS n
     FROM peminjaman
     WHERE tgl_pengajuan >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
     GROUP BY ym");
foreach ($rows as $r) {
    if (isset($tren[$r['ym']])) {
        $tren[$r['ym']]['n'] = (int)$r['n'];
    }
}
$maksTren = max(1, max(array_column($tren, 'n')));

$namaDepan = explode(' ', trim($_SESSION['nama'] ?? 'Admin'))[0];
$judul      = 'Dashboard';
$menu_aktif = 'dashboard';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <div>
        <h1 style="font-size:26px">Halo, <?= e($namaDepan) ?></h1>
        <p><?= e(tanggal_panjang()) ?>. Berikut kondisi peminjaman di laboratorium hari ini.</p>
    </div>
    <div class="aksi-bar">
        <a href="<?= BASE_URL ?>/admin/peminjaman.php?tambah=1" class="btn"><?= ikon('tambah', 18) ?> Catat peminjaman</a>
    </div>
</div>

<!-- Antrean tindakan -->
<div class="antrean">
    <a href="<?= BASE_URL ?>/admin/peminjaman.php?status=menunggu"
       class="antrean-item <?= $perStatus['menunggu'] > 0 ? 'perlu' : 'aman' ?>">
        <span class="lingkar"><?= ikon('jam', 26) ?></span>
        <span class="n"><?= $perStatus['menunggu'] ?></span>
        <span>
            <strong>Pengajuan menunggu</strong>
            <span class="t"><?= $perStatus['menunggu'] > 0 ? 'Perlu disetujui atau ditolak' : 'Tidak ada antrean' ?></span>
        </span>
    </a>
    <a href="<?= BASE_URL ?>/admin/pengembalian.php"
       class="antrean-item <?= $terlambat > 0 ? 'bahaya' : 'aman' ?>">
        <span class="lingkar"><?= ikon('peringatan', 26) ?></span>
        <span class="n"><?= $terlambat ?></span>
        <span>
            <strong>Peminjaman terlambat</strong>
            <span class="t"><?= $terlambat > 0 ? 'Sudah lewat tanggal rencana kembali' : 'Semua masih tepat waktu' ?></span>
        </span>
    </a>
</div>

<!-- Angka utama, bergaya label aset -->
<div class="grid-stat">
    <div class="tag-stat" style="--warna:#0f7f7a">
        <div class="judul">Jenis barang</div>
        <div class="angka"><?= (int)$ringkas['jenis'] ?></div>
        <div class="ket"><?= number_format((int)$ringkas['stok'], 0, ',', '.') ?> unit tersedia di rak</div>
    </div>
    <div class="tag-stat" style="--warna:#2a62c9">
        <div class="judul">Sedang dipinjam</div>
        <div class="angka"><?= $perStatus['disetujui'] ?></div>
        <div class="ket">dari <?= $totalPengajuan ?> pengajuan seluruhnya</div>
    </div>
    <div class="tag-stat" style="--warna:#7a4fc4">
        <div class="judul">Peminjam aktif</div>
        <div class="angka"><?= $jumlahPeminjam ?></div>
        <div class="ket">akun berstatus aktif</div>
    </div>
    <div class="tag-stat" style="--warna:#e07b16">
        <div class="judul">Total denda</div>
        <div class="angka" style="font-size:26px;padding-top:5px"><?= e(rupiah($totalDenda)) ?></div>
        <div class="ket">Rp<?= number_format(DENDA_PER_HARI, 0, ',', '.') ?> per hari per unit</div>
    </div>
</div>

<div class="dua-kolom">
    <div>
        <section class="kartu rapat">
            <div class="kartu-head">
                <h3>Pengajuan terbaru</h3>
                <a href="<?= BASE_URL ?>/admin/peminjaman.php">Lihat semua</a>
            </div>
            <?php if (!$terbaru): ?>
                <div class="kosong"><strong>Belum ada peminjaman</strong>Pengajuan akan muncul di sini.</div>
            <?php else: ?>
                <div class="tabel-bungkus">
                    <table class="tabel tabel-resp">
                        <thead><tr><th>Peminjam</th><th>Barang</th><th class="num">Jumlah</th><th>Tanggal pinjam</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($terbaru as $r): ?>
                            <tr>
                                <td data-label="Peminjam"><?= e($r['peminjam']) ?></td>
                                <td data-label="Barang"><?= e($r['nama_barang']) ?></td>
                                <td data-label="Jumlah" class="num"><?= (int)$r['jumlah'] ?></td>
                                <td data-label="Tanggal pinjam"><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                                <td data-label="Status"><?= badge_status($r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="kartu">
            <div class="kartu-head"><h3>Pengajuan 6 bulan terakhir</h3></div>
            <div class="tren" role="img" aria-label="Grafik jumlah pengajuan per bulan">
                <?php foreach ($tren as $b): ?>
                    <div class="kolom">
                        <b><?= $b['n'] ?></b>
                        <div class="batang" style="height:<?= round($b['n'] / $maksTren * 100) ?>%"></div>
                        <span><?= e($b['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div>
        <section class="kartu">
            <div class="kartu-head"><h3>Komposisi pengajuan</h3></div>
            <?php
            $warnaStatus = ['menunggu' => '#d98e04', 'disetujui' => '#2a62c9', 'ditolak' => '#bf3a28', 'dikembalikan' => '#2a8148'];
            ?>
            <div class="komposisi" role="img" aria-label="Komposisi status pengajuan">
                <?php foreach ($perStatus as $s => $n): if ($n === 0 || $totalPengajuan === 0) { continue; } ?>
                    <span style="width:<?= round($n / $totalPengajuan * 100, 2) ?>%;background:<?= $warnaStatus[$s] ?>"></span>
                <?php endforeach; ?>
            </div>
            <ul class="legenda">
                <?php foreach ($perStatus as $s => $n): ?>
                    <li><i style="background:<?= $warnaStatus[$s] ?>"></i><?= e(label_status($s)) ?><b><?= $n ?></b></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="kartu">
            <div class="kartu-head"><h3>Stok menipis</h3><a href="<?= BASE_URL ?>/admin/barang.php">Kelola</a></div>
            <?php if (!$menipis): ?>
                <p style="color:var(--muted)">Semua stok masih di atas <?= STOK_MENIPIS ?> unit.</p>
            <?php else: ?>
                <ul class="daftar-ringkas">
                    <?php foreach ($menipis as $b): ?>
                        <li>
                            <?= strip_kategori($b['nama_kategori']) ?>
                            <span class="teks"><strong><?= e($b['nama_barang']) ?></strong><small><?= e($b['kode_barang']) ?></small></span>
                            <?= badge_stok((int)$b['stok']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <?php if ($daftarTelat): ?>
        <section class="kartu">
            <div class="kartu-head"><h3>Paling lama terlambat</h3></div>
            <ul class="daftar-ringkas">
                <?php foreach ($daftarTelat as $t): ?>
                    <li>
                        <span class="teks"><strong><?= e($t['peminjam']) ?></strong><small><?= e($t['nama_barang']) ?>, <?= (int)$t['jumlah'] ?> unit</small></span>
                        <span class="chip-telat"><?= (int)$t['lewat'] ?> hari</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>