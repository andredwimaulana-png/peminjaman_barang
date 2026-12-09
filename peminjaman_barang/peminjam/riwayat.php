<?php
// peminjam/riwayat.php - semua barang yang pernah, sedang, dan sudah dikembalikan; ada filter dan pencarian
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_peminjam.php';
cekRole('peminjam');

$uid  = (int)$_SESSION['user_id'];
$tab  = $_GET['status'] ?? 'semua';
$tabs = [
    'semua'        => 'Semua',
    'menunggu'     => 'Menunggu',
    'disetujui'    => 'Sedang dipinjam',
    'dikembalikan' => 'Dikembalikan',
    'ditolak'      => 'Ditolak',
];
if (!isset($tabs[$tab])) { $tab = 'semua'; }
$cari = trim($_GET['cari'] ?? '');

$where = ['p.id_user = ?']; $tipe = 'i'; $par = [$uid];
if ($tab !== 'semua') {
    $where[] = 'p.status = ?'; $tipe .= 's'; $par[] = $tab;
}
if ($cari !== '') {
    $where[] = '(b.nama_barang LIKE ? OR un.kode_aset LIKE ? OR k.nama_kategori LIKE ?)';
    $tipe .= 'sss'; array_push($par, "%$cari%", "%$cari%", "%$cari%");
}
$daftar = ambil_semua($koneksi,
    sql_peminjaman_user() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY p.tgl_pengajuan DESC, p.id_peminjaman DESC LIMIT 100', $tipe, $par);

// Ringkasan jumlah per status
$hitung = array_fill_keys(array_keys($tabs), 0);
foreach (ambil_semua($koneksi, 'SELECT status, COUNT(*) AS n FROM peminjaman WHERE id_user = ? GROUP BY status', 'i', [$uid]) as $r) {
    if (isset($hitung[$r['status']])) { $hitung[$r['status']] = (int)$r['n']; }
    $hitung['semua'] += (int)$r['n'];
}

$judul      = 'Riwayat';
$menu_aktif = 'riwayat';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Riwayat</h1>
    <p>Barang yang pernah, sedang, dan sudah kamu kembalikan.</p>
</div>

<form class="cari-bar" method="get" role="search">
    <input type="hidden" name="status" value="<?= e($tab) ?>">
    <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama barang, kode, atau kategori" aria-label="Cari riwayat">
    <button type="submit" class="btn"><?= ikon('cari', 18) ?> Cari</button>
</form>

<nav class="tab-filter" aria-label="Filter status">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="?<?= e(http_build_query(array_filter(['status' => $k, 'cari' => $cari]))) ?>" class="<?= $tab === $k ? 'aktif' : '' ?>">
            <?= e($label) ?> <span><?= (int)$hitung[$k] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$daftar): ?>
    <section class="kartu kosong" style="margin-top:16px"><strong>Tidak ada data</strong><?= $cari !== '' ? 'Coba kata kunci lain atau ganti filter.' : 'Belum ada peminjaman pada kategori ini.' ?></section>
<?php else: ?>
    <div class="pinjam-daftar" style="margin-top:16px">
        <?php foreach ($daftar as $r) { kartu_pinjam($r); } ?>
    </div>
    <?php if (count($daftar) >= 100): ?><p class="kecil" style="text-align:center;margin-top:12px">Menampilkan 100 data terbaru. Persempit dengan pencarian.</p><?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
