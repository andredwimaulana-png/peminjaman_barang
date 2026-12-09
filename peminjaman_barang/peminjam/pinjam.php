<?php
// peminjam/pinjam.php - katalog barang, ajukan peminjaman tanpa scan
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_peminjam.php';
cekRole('peminjam');

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/peminjam/pinjam.php');
    }
    try {
        $idBarang = (int)($_POST['id_barang'] ?? 0);
        $jumlah   = max(1, (int)($_POST['jumlah'] ?? 1));
        $tp       = $_POST['tgl_pinjam'] ?? '';
        $tk       = $_POST['tgl_kembali_rencana'] ?? '';

        if ($idBarang <= 0) { throw new InvalidArgumentException('Pilih barang dulu.'); }
        if (!tgl_valid($tp) || !tgl_valid($tk)) { throw new InvalidArgumentException('Format tanggal tidak valid.'); }
        if ($tp < date('Y-m-d')) { throw new InvalidArgumentException('Tanggal pinjam tidak boleh sebelum hari ini.'); }
        if ($tk < $tp) { throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.'); }

        $info = info_barang($koneksi, $idBarang);
        if (!$info) { throw new InvalidArgumentException('Barang tidak ditemukan.'); }
        if ($info['kondisi'] === 'rusak berat' || (int)$info['tersedia'] <= 0) {
            throw new InvalidArgumentException('Barang ini sedang tidak bisa dipinjam.');
        }
        if ($jumlah > (int)$info['tersedia']) {
            throw new InvalidArgumentException('Jumlah melebihi yang tersedia. Tersedia ' . (int)$info['tersedia'] . ' unit.');
        }
        $sudah = total_barang_aktif($koneksi, $uid);
        if ($sudah + $jumlah > MAKS_PINJAM) {
            throw new InvalidArgumentException('Maksimal meminjam ' . MAKS_PINJAM . ' barang. Kamu sudah memegang ' . $sudah . ' barang.');
        }

        // Siswa tidak memilih unit; id_unit selalu NULL. Unit ditentukan petugas saat serah terima.
        ajukan_pinjam($koneksi, $uid, $idBarang, $jumlah, null, $tp, $tk);
        flash_set('success', 'Pengajuan "' . $info['nama_barang'] . '" x' . $jumlah . ' berhasil. Tunggu persetujuan petugas.');
        redirect('/peminjam/laporan.php');
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        if ((int)$ex->getCode() === 1644) { flash_set('danger', $ex->getMessage()); }
        else { flash_set('danger', 'Pengajuan gagal: ' . mb_substr($ex->getMessage(), 0, 160)); }
    }
    redirect('/peminjam/pinjam.php');
}

// ---------- Data katalog ----------
$cari   = trim($_GET['cari'] ?? '');
$fKat   = (int)($_GET['kategori'] ?? 0);
$kategori = ambil_semua($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');

$where = ['1=1']; $tipe = ''; $par = [];
if ($cari !== '') {
    $where[] = '(b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    $tipe .= 'ss'; array_push($par, "%$cari%", "%$cari%");
}
if ($fKat > 0) { $where[] = 'b.id_kategori = ?'; $tipe .= 'i'; $par[] = $fKat; }
$sqlWhere = implode(' AND ', $where);

$daftar = ambil_semua($koneksi,
    "SELECT b.id_barang, b.nama_barang, b.kode_barang, b.stok, b.kondisi, k.nama_kategori, k.id_kategori,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang) AS jumlah_unit,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang AND x.status = 'tersedia'
                AND NOT EXISTS (SELECT 1 FROM peminjaman p WHERE p.id_unit = x.id_unit AND p.status IN ('menunggu','disetujui'))) AS unit_bebas
     FROM barang b
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     WHERE $sqlWhere
     ORDER BY k.nama_kategori, b.nama_barang", $tipe, $par);

$aktif = total_barang_aktif($koneksi, $uid);
$sisa  = max(0, MAKS_PINJAM - $aktif);

$judul      = 'Pinjam barang';
$menu_aktif = 'pinjam';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Pinjam barang</h1>
    <p>Pilih barang yang mau dipinjam. Slot terpakai: <?= $aktif ?> dari <?= MAKS_PINJAM ?> barang.</p>
</div>

<form method="get" class="toolbar" style="margin-top:14px">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="cari" placeholder="Cari barang" value="<?= e($cari) ?>">
    </div>
    <select name="kategori" data-auto-submit>
        <option value="0">Semua kategori</option>
        <?php foreach ($kategori as $k): ?>
            <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-light">Cari</button>
</form>

<?php if ($aktif >= MAKS_PINJAM): ?>
    <div class="alert alert-warning" style="margin-top:14px"><span class="isi">Kamu sudah meminjam <?= MAKS_PINJAM ?> barang. Kembalikan dulu salah satu sebelum meminjam lagi.</span></div>
<?php endif; ?>

<div class="katalog-grid">
    <?php if (!$daftar): ?>
        <div class="kartu kosong"><strong>Tidak ada barang</strong>Coba kata kunci lain.</div>
    <?php else: foreach ($daftar as $b):
        $info = hitung_tersedia($b);
        $bisa = $info['tersedia'] > 0 && $info['kondisi'] !== 'rusak berat' && $sisa > 0;
    ?>
        <article class="kartu katalog-item" style="--warna:<?= warna_kategori($b['nama_kategori']) ?>">
            <div class="kepala">
                <div>
                    <h3><?= e($b['nama_barang']) ?></h3>
                    <span class="kode"><?= e($b['kode_barang']) ?></span>
                </div>
                <span class="chip-kategori"><?= e($b['nama_kategori']) ?></span>
            </div>
            <dl>
                <dt>Tersedia</dt><dd><?= (int)$info['tersedia'] ?> unit</dd>
                <dt>Kondisi</dt><dd><?= badge_kondisi($b['kondisi']) ?></dd>
            </dl>
            <?php if (!$bisa): ?>
                <p class="catatan tolak"><?= $sisa <= 0 ? 'Slot peminjaman penuh.' : ($info['kondisi'] === 'rusak berat' ? 'Barang rusak berat.' : 'Stok kosong.') ?></p>
            <?php else: ?>
                <form method="post" class="form-pinjam" data-konfirmasi="Ajukan peminjaman <?= e($b['nama_barang']) ?>?" data-konfirmasi-ya="Ajukan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
                    <div class="field-inline"><label>Jumlah</label>
                        <input type="number" name="jumlah" min="1" max="<?= (int)$info['tersedia'] ?>" value="1" required>
                    </div>
                    <div class="field-inline"><label>Pinjam</label>
                        <input type="date" name="tgl_pinjam" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="field-inline"><label>Kembali</label>
                        <input type="date" name="tgl_kembali_rencana" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <button type="submit" class="btn" style="width:100%;margin-top:10px">Pinjam</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>