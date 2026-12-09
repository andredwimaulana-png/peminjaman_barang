<?php
// petugas/nota.php - cari peminjaman lalu cetak nota (nota memuat barcode nomor nota dan kode barang)
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_cetak.php';
cekRole('petugas');

$status = $_GET['status'] ?? 'semua';
$tabs   = ['semua' => 'Semua', 'disetujui' => 'Sedang dipinjam', 'dikembalikan' => 'Sudah dikembalikan'];
if (!isset($tabs[$status])) { $status = 'semua'; }
$fUser = (int)($_GET['user'] ?? 0);
$cari  = trim($_GET['cari'] ?? '');

$where = ["p.status IN ('disetujui', 'dikembalikan')"]; $tipe = ''; $par = [];
if ($status !== 'semua') { $where[] = 'p.status = ?'; $tipe .= 's'; $par[] = $status; }
if ($fUser > 0) { $where[] = 'u.id_user = ?'; $tipe .= 'i'; $par[] = $fUser; }
if ($cari !== '') {
    $where[] = '(u.nama_lengkap LIKE ? OR u.username LIKE ? OR b.nama_barang LIKE ? OR un.kode_aset LIKE ?)';
    $tipe .= 'ssss'; array_push($par, "%$cari%", "%$cari%", "%$cari%", "%$cari%");
}

$rows = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.status, p.jumlah, p.tgl_pengajuan, p.tgl_pinjam, p.tgl_kembali_rencana,
            u.nama_lengkap, u.username, b.nama_barang, b.kode_barang, un.kode_aset
     FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
     WHERE " . implode(' AND ', $where) . "
     ORDER BY p.id_peminjaman DESC LIMIT 100", $tipe, $par);

$userList = ambil_semua($koneksi, "SELECT id_user, nama_lengkap, username FROM users WHERE role = 'peminjam' ORDER BY nama_lengkap");

$judul      = 'Nota';
$menu_aktif = 'nota';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Nota</h1>
    <p>Cari peminjaman, lalu cetak notanya. Setiap nota memuat barcode nomor nota dan kode barang.</p>
</div>

<nav class="tab-filter" aria-label="Filter status" style="margin-top:16px">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="?<?= e(http_build_query(array_filter(['status' => $k, 'user' => $fUser ?: null, 'cari' => $cari]))) ?>" class="<?= $status === $k ? 'aktif' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<form class="pt-filter" method="get">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <div>
        <label for="n-user">User</label>
        <select id="n-user" name="user" data-auto-submit>
            <option value="0">Semua user</option>
            <?php foreach ($userList as $u): ?>
                <option value="<?= (int)$u['id_user'] ?>" <?= $fUser === (int)$u['id_user'] ? 'selected' : '' ?>><?= e($u['nama_lengkap']) ?> (<?= e($u['username']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="n-cari">Cari nama, barang, atau kode</label>
        <input type="search" id="n-cari" name="cari" value="<?= e($cari) ?>" placeholder="Contoh: siswa1 atau PC-0007">
    </div>
    <div class="pt-aksi">
        <button type="submit" class="btn">Terapkan</button>
        <a class="btn btn-light" href="?status=<?= e($status) ?>">Reset</a>
    </div>
</form>

<?php if (!$rows): ?>
    <section class="kartu kosong" style="margin-top:16px"><strong>Tidak ada data</strong>Nota hanya tersedia untuk peminjaman yang sudah disetujui atau dikembalikan.</section>
<?php else: ?>
    <div class="pt-tabel-wrap">
        <table class="pt-tabel">
            <thead><tr><th>No. nota</th><th>Peminjam</th><th>Barang</th><th>Tgl pinjam</th><th>Status</th><th>Cetak</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $kembali = $r['status'] === 'dikembalikan'; ?>
                <tr>
                    <td><?= e(nomor_nota((int)$r['id_peminjaman'], $r['tgl_pengajuan'])) ?></td>
                    <td><?= e($r['nama_lengkap']) ?><small><?= e($r['username']) ?></small></td>
                    <td><?= e($r['nama_barang']) ?> x<?= (int)$r['jumlah'] ?><small><?= e($r['kode_aset'] ?? $r['kode_barang']) ?></small></td>
                    <td><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                    <td><span class="badge <?= $kembali ? 'b-kembali' : 'b-pinjam' ?>"><?= $kembali ? 'Dikembalikan' : 'Dipinjam' ?></span></td>
                    <td>
                        <a class="btn btn-sm" href="<?= BASE_URL ?>/petugas/nota_cetak.php?id=<?= (int)$r['id_peminjaman'] ?>&amp;format=a5" target="_blank" rel="noopener">Nota A5</a>
                        <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/petugas/nota_cetak.php?id=<?= (int)$r['id_peminjaman'] ?>&amp;format=struk" target="_blank" rel="noopener">Struk</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
