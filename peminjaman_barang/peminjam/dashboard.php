<?php
// peminjam/dashboard.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_peminjam.php';
cekRole('peminjam');

$uid = (int)$_SESSION['user_id'];

$semua = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.status, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.catatan,
            b.nama_barang, k.nama_kategori, un.kode_aset,
            g.tgl_kembali, g.hari_terlambat, g.denda,
            DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS lewat
     FROM peminjaman p
     INNER JOIN barang b ON p.id_barang = b.id_barang
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
     LEFT JOIN pengembalian g ON g.id_peminjaman = p.id_peminjaman
     WHERE p.id_user = ?
     ORDER BY p.tgl_pengajuan DESC, p.id_peminjaman DESC
     LIMIT 60", 'i', [$uid]);

$berjalan = array_values(array_filter($semua, fn($r) => in_array($r['status'], ['menunggu', 'disetujui'], true)));
$riwayat  = array_values(array_filter($semua, fn($r) => in_array($r['status'], ['dikembalikan'], true)));
$ditolak  = array_values(array_filter($semua, fn($r) => $r['status'] === 'ditolak'));
$jumlahAktif = array_sum(array_map(fn($r) => (int)$r['jumlah'], $berjalan));
$slots = [];
foreach ($berjalan as $r) {
    for ($n = 0; $n < (int)$r['jumlah'] && count($slots) < 3; $n++) { $slots[] = $r; }
}
$totalDenda = (float)skalar($koneksi,
    "SELECT COALESCE(SUM(g.denda), 0) FROM pengembalian g INNER JOIN peminjaman p ON g.id_peminjaman = p.id_peminjaman WHERE p.id_user = ?", 'i', [$uid]);

$namaDepan  = explode(' ', trim($_SESSION['nama'] ?? 'Peminjam'))[0];
$judul      = 'Beranda';
$menu_aktif = 'beranda';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Halo, <?= e($namaDepan) ?></h1>
    <p><?= e(tanggal_panjang()) ?></p>
</div>

<section class="kartu kuota" style="margin-top:16px">
    <div class="kuota-judul">
        <strong>Slot peminjaman</strong>
        <span><?= $jumlahAktif ?> dari 3 barang terpakai</span>
    </div>
    <div class="slot-wrap">
        <?php for ($i = 0; $i < 3; $i++): $r = $slots[$i] ?? null; ?>
            <?php if ($r): ?>
                <div class="slot terisi <?= e($r['status']) ?>"><span><?= e($r['kode_aset'] ?? mb_strimwidth($r['nama_barang'], 0, 14, '…')) ?><small><?= $r['status'] === 'menunggu' ? 'Menunggu' : 'Dipinjam' ?></small></span></div>
            <?php else: ?>
                <div class="slot">Kosong</div>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
</section>

<?php if ($jumlahAktif >= 3): ?>
    <a class="cta-pindai mati" href="#" aria-disabled="true">
        <span class="lingkar"><?= ikon('jam', 26) ?></span>
        <span><strong>Batas 3 barang tercapai</strong><span class="t">Kembalikan satu barang untuk meminjam lagi</span></span>
    </a>
<?php else: ?>
    <a class="cta-pindai" href="<?= BASE_URL ?>/peminjam/pinjam.php">
        <span class="lingkar"><?= ikon('tambah', 26) ?></span>
        <span><strong>Pinjam barang</strong><span class="t">Pilih barang dari katalog, tanpa scan</span></span>
    </a>
<?php endif; ?>

<?php if ($ditolak): ?>
    <h2 class="pj-judul-bagian">Pengajuan ditolak</h2>
    <div class="pinjam-daftar">
        <?php foreach ($ditolak as $r): ?>
            <article class="pinjam-item" style="--warna:<?= warna_kategori($r['nama_kategori']) ?>">
                <div class="kepala">
                    <div><h3><?= e($r['nama_barang']) ?></h3></div>
                    <?= badge_status($r['status']) ?>
                </div>
                <div class="catatan tolak">Alasan: <?= e($r['catatan'] ?: 'Tidak ada keterangan.') ?></div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($totalDenda > 0): ?>
    <div class="ringkas-denda"><span>Total denda keterlambatan sebelumnya</span><strong><?= e(rupiah($totalDenda)) ?></strong></div>
<?php endif; ?>

<h2 class="pj-judul-bagian">Sedang berjalan</h2>
<?php if (!$berjalan): ?>
    <section class="kartu kosong"><strong>Belum ada peminjaman</strong>Buka menu Pinjam untuk memilih barang.</section>
<?php else: ?>
    <div class="pinjam-daftar">
        <?php foreach ($berjalan as $r) { kartu_pinjam($r); } ?>
    </div>
<?php endif; ?>

<?php if ($riwayat): ?>
    <h2 class="pj-judul-bagian">Riwayat</h2>
    <div class="pinjam-daftar">
        <?php foreach ($riwayat as $r) { kartu_pinjam($r); } ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>