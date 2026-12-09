<?php
// admin/cetak_barcode.php - cetak label barcode unit dan barang
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_cetak.php';
cekRole('admin');

$jenis   = ($_GET['jenis'] ?? 'unit') === 'barang' ? 'barang' : 'unit';
$ukuran  = 'besar'; // hanya 50 x 25 mm: garis 0,33 mm tidak muat di label 30 x 15 mm
$cari    = trim($_GET['cari'] ?? '');
$fBarang = (int)($_GET['barang'] ?? 0);
$batas   = 120; // jumlah label maksimal per halaman

$items = [];
if ($jenis === 'unit') {
    $where = ['1=1']; $tipe = ''; $par = [];
    if ($cari !== '') {
        $where[] = '(u.kode_aset LIKE ? OR b.nama_barang LIKE ?)';
        $tipe .= 'ss'; array_push($par, "%$cari%", "%$cari%");
    }
    if ($fBarang > 0) {
        $where[] = 'u.id_barang = ?'; $tipe .= 'i'; $par[] = $fBarang;
    }
    $items = ambil_semua($koneksi,
        "SELECT u.kode_aset AS kode, b.nama_barang AS nama, k.nama_kategori AS kategori
         FROM unit_barang u
         INNER JOIN barang b ON u.id_barang = b.id_barang
         INNER JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE " . implode(' AND ', $where) . "
         ORDER BY u.kode_aset LIMIT $batas", $tipe, $par);
} else {
    $where = ['1=1']; $tipe = ''; $par = [];
    if ($cari !== '') {
        $where[] = '(b.kode_barang LIKE ? OR b.nama_barang LIKE ?)';
        $tipe .= 'ss'; array_push($par, "%$cari%", "%$cari%");
    }
    $items = ambil_semua($koneksi,
        "SELECT COALESCE(NULLIF(b.barcode, ''), b.kode_barang) AS kode, b.nama_barang AS nama, k.nama_kategori AS kategori
         FROM barang b
         INNER JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE " . implode(' AND ', $where) . "
         ORDER BY k.nama_kategori, b.nama_barang LIMIT $batas", $tipe, $par);
}

$barangList = ambil_semua($koneksi, 'SELECT DISTINCT b.id_barang, b.nama_barang FROM barang b INNER JOIN unit_barang u ON u.id_barang = b.id_barang ORDER BY b.nama_barang');

$judul      = 'Cetak label barcode';
$menu_aktif = 'cetak';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Pilih label yang mau dicetak, lalu klik Cetak. Gunakan stiker polyester atau vinyl berlaminasi supaya tahan gesekan di lab. Letakkan label di posisi yang sama untuk kategori yang sama.</p>
    <div class="aksi-bar">
        <button type="button" class="btn" id="btn-cetak"><?= ikon('cetak', 18) ?> Cetak <span id="jml-dipilih"><?= count($items) ?></span> label</button>
    </div>
</div>

<nav class="tab-status no-print" aria-label="Jenis label">
    <a href="?<?= e(http_build_query(['jenis' => 'unit', 'ukuran' => $ukuran])) ?>" class="<?= $jenis === 'unit' ? 'aktif' : '' ?>">Unit (kode aset)</a>
    <a href="?<?= e(http_build_query(['jenis' => 'barang', 'ukuran' => $ukuran])) ?>" class="<?= $jenis === 'barang' ? 'aktif' : '' ?>">Barang (kode barang)</a>
</nav>

<form method="get" class="toolbar no-print">
    <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="cari" placeholder="Cari kode atau nama" value="<?= e($cari) ?>" aria-label="Cari label">
    </div>
    <?php if ($jenis === 'unit'): ?>
        <select name="barang" data-auto-submit aria-label="Filter barang">
            <option value="0">Semua barang</option>
            <?php foreach ($barangList as $b): ?>
                <option value="<?= (int)$b['id_barang'] ?>" <?= $fBarang === (int)$b['id_barang'] ? 'selected' : '' ?>><?= e($b['nama_barang']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <button type="submit" class="btn btn-light">Terapkan</button>
    <button type="button" class="btn btn-light" id="btn-semua">Pilih semua</button>
    <button type="button" class="btn btn-light" id="btn-kosong">Kosongkan</button>
</form>

<section class="kartu">
    <?php if (!$items): ?>
        <div class="kosong">
            <strong>Tidak ada label</strong>
            <?= $jenis === 'unit' ? 'Belum ada unit. Tambahkan unit di halaman Unit dan barcode.' : 'Tidak ada barang yang cocok.' ?>
        </div>
    <?php else: ?>
        <div class="lembar-label ukuran-<?= e($ukuran) ?>" id="lembar">
            <?php foreach ($items as $it): ?>
                <div class="label-cetak" style="--warna:<?= warna_kategori($it['kategori']) ?>">
                    <label class="pilih no-print" title="Ikutkan saat cetak">
                        <input type="checkbox" checked aria-label="Cetak label <?= e($it['kode']) ?>">
                    </label>
                    <div class="lc-atas">SMK PGRI 2 PONOROGO</div>
                    <?= barcode128_svg($it['kode'], 40, 'barcode', 0.33, 10) ?>
                    <div class="lc-kode"><?= e($it['kode']) ?></div>
                    <div class="lc-nama"><?= e($it['nama']) ?></div>
                    <div class="lc-strip"></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($items) >= $batas): ?>
            <p class="no-print" style="margin-top:14px;color:var(--muted)">Menampilkan <?= $batas ?> label pertama. Persempit dengan pencarian untuk melihat sisanya.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<script>
(function () {
    var lembar = document.getElementById('lembar');
    if (!lembar) { return; }
    var kotak = Array.prototype.slice.call(lembar.querySelectorAll('input[type=checkbox]'));
    var jml = document.getElementById('jml-dipilih');
    var tombolCetak = document.getElementById('btn-cetak');

    function perbarui() {
        var n = 0;
        kotak.forEach(function (k) {
            k.closest('.label-cetak').classList.toggle('tak-cetak', !k.checked);
            if (k.checked) { n++; }
        });
        jml.textContent = n;
        tombolCetak.disabled = n === 0;
    }
    kotak.forEach(function (k) { k.addEventListener('change', perbarui); });
    document.getElementById('btn-semua').addEventListener('click', function () { kotak.forEach(function (k) { k.checked = true; }); perbarui(); });
    document.getElementById('btn-kosong').addEventListener('click', function () { kotak.forEach(function (k) { k.checked = false; }); perbarui(); });
    tombolCetak.addEventListener('click', function () { window.print(); });
    perbarui();
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>