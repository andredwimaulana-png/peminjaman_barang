<?php
// peminjam/laporan.php - 3 tab status milik sendiri
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_peminjam.php';
cekRole('peminjam');

$uid = (int)$_SESSION['user_id'];
$tab = in_array(($_GET['tab'] ?? 'pinjam'), ['pinjam', 'menunggu', 'kembali'], true) ? $_GET['tab'] : 'pinjam';

$sqlBase = sql_peminjaman_user() . " WHERE p.id_user = ?";
$hitung = [
    'pinjam'  => (int)skalar($koneksi, "SELECT COUNT(*) FROM peminjaman p WHERE p.id_user = ? AND p.status = 'disetujui'", 'i', [$uid]),
    'menunggu'=> (int)skalar($koneksi, "SELECT COUNT(*) FROM peminjaman p WHERE p.id_user = ? AND p.status = 'menunggu'", 'i', [$uid]),
    'kembali' => (int)skalar($koneksi, "SELECT COUNT(*) FROM peminjaman p WHERE p.id_user = ? AND p.status = 'dikembalikan'", 'i', [$uid]),
];

$status = $tab === 'pinjam' ? 'disetujui' : ($tab === 'menunggu' ? 'menunggu' : 'dikembalikan');
$daftar = ambil_semua($koneksi, $sqlBase . " AND p.status = ? ORDER BY p.tgl_pengajuan DESC, p.id_peminjaman DESC", 'is', [$uid, $status]);

$judul      = 'Laporan';
$menu_aktif = 'laporan';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Laporan peminjaman</h1>
    <p>Hanya menampilkan peminjaman milikmu sendiri.</p>
</div>

<nav class="tab-status" aria-label="Status peminjaman">
    <a href="?tab=pinjam"  class="<?= $tab === 'pinjam' ? 'aktif' : '' ?>">Sedang dipinjam <b><?= $hitung['pinjam'] ?></b></a>
    <a href="?tab=menunggu" class="<?= $tab === 'menunggu' ? 'aktif' : '' ?>">Menunggu <b><?= $hitung['menunggu'] ?></b></a>
    <a href="?tab=kembali"  class="<?= $tab === 'kembali' ? 'aktif' : '' ?>">Sudah dikembalikan <b><?= $hitung['kembali'] ?></b></a>
</nav>

<?php if (!$daftar): ?>
    <section class="kartu kosong"><strong>Belum ada data</strong>Belum ada peminjaman pada tab ini.</section>
<?php else: ?>
    <div class="pinjam-daftar">
        <?php foreach ($daftar as $r) { kartu_pinjam($r); } ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>