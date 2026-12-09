<?php
// peminjam/barang.php - katalog barang: cari, filter, lalu masukkan ke keranjang
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_peminjam.php';
cekRole('peminjam');

$uid = (int)$_SESSION['user_id'];
if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$cari     = trim($_GET['cari'] ?? $_POST['cari'] ?? '');
$kategori = (int)($_GET['kategori'] ?? $_POST['kategori'] ?? 0);
$hanya    = (($_GET['hanya'] ?? $_POST['hanya'] ?? '') === '1');
$balik    = '/peminjam/barang.php?' . http_build_query(array_filter(['cari' => $cari, 'kategori' => $kategori ?: null, 'hanya' => $hanya ? '1' : null]));

// ---------- Tambah ke keranjang ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect($balik);
    }
    $id     = (int)($_POST['id'] ?? 0);
    $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
    $b      = info_barang($koneksi, $id);
    if (!$b) {
        flash_set('danger', 'Barang tidak ditemukan.');
    } elseif ($b['tersedia'] <= 0) {
        flash_set('danger', $b['nama_barang'] . ' sedang tidak tersedia.');
    } elseif (((int)($_SESSION['keranjang'][$id] ?? 0)) + $jumlah > $b['tersedia']) {
        flash_set('danger', 'Jumlah melebihi yang tersedia. ' . $b['nama_barang'] . ' tersedia ' . $b['tersedia'] . ' dan sudah ada ' . (int)($_SESSION['keranjang'][$id] ?? 0) . ' di keranjangmu.');
    } else {
        $aktif = total_barang_aktif($koneksi, $uid);
        $sisa  = MAKS_PINJAM - $aktif - total_keranjang();
        if ($jumlah > $sisa) {
            flash_set('danger', 'Maksimal meminjam ' . MAKS_PINJAM . ' barang. Kamu memegang ' . $aktif . ' dan ada ' . total_keranjang() . ' di keranjang, sisa ' . max(0, $sisa) . ' slot.');
        } else {
            $_SESSION['keranjang'][$id] = (int)($_SESSION['keranjang'][$id] ?? 0) + $jumlah;
            flash_set('success', $b['nama_barang'] . ' ditambahkan ke keranjang. Isi keranjang: ' . total_keranjang() . ' barang.');
        }
    }
    redirect($balik);
}

// ---------- Daftar barang ----------
$where = ['1=1']; $tipe = ''; $par = [];
if ($cari !== '') {
    $where[] = '(b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR k.nama_kategori LIKE ?)';
    $tipe .= 'sss'; array_push($par, "%$cari%", "%$cari%", "%$cari%");
}
if ($kategori > 0) {
    $where[] = 'b.id_kategori = ?'; $tipe .= 'i'; $par[] = $kategori;
}
$rows = ambil_semua($koneksi,
    "SELECT b.id_barang, b.nama_barang, b.kode_barang, b.stok, b.kondisi, k.nama_kategori,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang) AS jumlah_unit,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang AND x.status = 'tersedia'
                AND NOT EXISTS (SELECT 1 FROM peminjaman p WHERE p.id_unit = x.id_unit AND p.status IN ('menunggu', 'disetujui'))) AS unit_bebas
     FROM barang b
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     WHERE " . implode(' AND ', $where) . "
     ORDER BY b.nama_barang LIMIT 80", $tipe, $par);
$barang = array_map('hitung_tersedia', $rows);
if ($hanya) {
    $barang = array_values(array_filter($barang, fn($b) => $b['tersedia'] > 0));
}
$kategoriList = ambil_semua($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');

$aktif     = total_barang_aktif($koneksi, $uid);
$sisaSlot  = max(0, MAKS_PINJAM - $aktif - total_keranjang());

$judul      = 'Pilih barang';
$menu_aktif = 'barang';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Pilih barang</h1>
    <p>Sisa slot: <?= $sisaSlot ?> dari <?= MAKS_PINJAM ?> barang. Masukkan ke keranjang, lalu ajukan sekaligus.</p>
</div>

<form class="filter-bar" method="get" role="search">
    <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, kode, atau kategori" aria-label="Cari barang">
    <select name="kategori" aria-label="Kategori">
        <option value="0">Semua kategori</option>
        <?php foreach ($kategoriList as $k): ?>
            <option value="<?= (int)$k['id_kategori'] ?>" <?= $kategori === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="cek"><input type="checkbox" name="hanya" value="1" <?= $hanya ? 'checked' : '' ?>> Hanya yang tersedia</label>
    <button type="submit" class="btn"><?= ikon('cari', 18) ?> Cari</button>
</form>

<?php if (!$barang): ?>
    <section class="kartu kosong" style="margin-top:16px"><strong>Barang tidak ditemukan</strong>Coba kata kunci lain atau hapus filter.</section>
<?php else: ?>
    <div class="katalog">
        <?php foreach ($barang as $b):
            $diKeranjang = (int)($_SESSION['keranjang'][$b['id_barang']] ?? 0);
            $maks = min($b['tersedia'] - $diKeranjang, $sisaSlot);
        ?>
            <article class="barang-kartu" style="--warna:<?= warna_kategori($b['nama_kategori']) ?>">
                <div class="kepala">
                    <div>
                        <h3><?= e($b['nama_barang']) ?></h3>
                        <span class="kode"><?= e($b['kode_barang']) ?></span>
                        <div class="kategori"><?= e($b['nama_kategori']) ?></div>
                    </div>
                    <?php if ($b['tersedia'] > 0): ?>
                        <span class="badge b-ok">Tersedia <?= (int)$b['tersedia'] ?></span>
                    <?php else: ?>
                        <span class="badge b-habis">Habis</span>
                    <?php endif; ?>
                </div>
                <?php if ($diKeranjang > 0): ?><div class="di-keranjang">Di keranjang: <?= $diKeranjang ?></div><?php endif; ?>
                <form method="post" class="tambah">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$b['id_barang'] ?>">
                    <input type="hidden" name="cari" value="<?= e($cari) ?>">
                    <input type="hidden" name="kategori" value="<?= $kategori ?>">
                    <input type="hidden" name="hanya" value="<?= $hanya ? '1' : '' ?>">
                    <input type="number" name="jumlah" value="1" min="1" max="<?= max(1, $maks) ?>" aria-label="Jumlah" <?= $maks < 1 ? 'disabled' : '' ?>>
                    <button type="submit" class="btn" <?= $maks < 1 ? 'disabled' : '' ?>>Tambah ke keranjang</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
