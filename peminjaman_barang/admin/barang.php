<?php
// admin/barang.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_cetak.php';
cekRole('admin');

$kondisiList = ['baik', 'rusak ringan', 'rusak berat'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/barang.php');
    }
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $id          = (int)($_POST['id_barang'] ?? 0);
            $id_kategori = (int)($_POST['id_kategori'] ?? 0);
            $kode        = trim($_POST['kode_barang'] ?? '');
            $nama        = trim($_POST['nama_barang'] ?? '');
            $stok        = (int)($_POST['stok'] ?? 0);
            $kondisi     = $_POST['kondisi'] ?? 'baik';
            $ket         = trim($_POST['keterangan'] ?? '');
            $ket         = $ket === '' ? null : mb_substr($ket, 0, 255);

            if ($id_kategori <= 0 || $kode === '' || $nama === '') {
                throw new InvalidArgumentException('Kategori, kode barang, dan nama barang wajib diisi.');
            }
            if (mb_strlen($kode) > 20 || mb_strlen($nama) > 100) {
                throw new InvalidArgumentException('Kode barang maksimal 20 karakter dan nama barang maksimal 100 karakter.');
            }
            if ($stok < 0) { throw new InvalidArgumentException('Stok tidak boleh negatif.'); }
            if (!in_array($kondisi, $kondisiList, true)) { throw new InvalidArgumentException('Kondisi barang tidak valid.'); }

            if ($id > 0) {
                jalankan($koneksi,
                    'UPDATE barang SET id_kategori = ?, kode_barang = ?, barcode = COALESCE(NULLIF(barcode, ""), ?), nama_barang = ?, stok = ?, kondisi = ?, keterangan = ? WHERE id_barang = ?',
                    'isssissi', [$id_kategori, $kode, $kode, $nama, $stok, $kondisi, $ket, $id]);
                flash_set('success', 'Data barang berhasil diperbarui.');
                redirect('/admin/barang.php' . qs_kembali());
            } else {
                // Pastikan barcode terisi manual bila trigger tidak ada
                jalankan($koneksi,
                    'INSERT INTO barang (id_kategori, kode_barang, barcode, nama_barang, stok, kondisi, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    'isssiss', [$id_kategori, $kode, $kode, $nama, $stok, $kondisi, $ket]);
                $idBaru = (int)$koneksi->insert_id;
                flash_set('success', 'Barang "' . $nama . '" berhasil ditambahkan. Modal barcode terbuka otomatis.');
                redirect('/admin/barang.php?barcode=' . $idBaru);
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id_barang'] ?? 0);
            jalankan($koneksi, 'DELETE FROM barang WHERE id_barang = ?', 'i', [$id]);
            flash_set('success', 'Barang berhasil dihapus.');
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        switch ((int)$ex->getCode()) {
            case 1062: flash_set('danger', 'Kode barang sudah dipakai barang lain.'); break;
            case 1451: flash_set('danger', 'Barang tidak bisa dihapus karena sudah tercatat pada peminjaman.'); break;
            case 1644: flash_set('danger', $ex->getMessage()); break;
            default:   flash_set('danger', 'Data belum tersimpan karena kesalahan database.');
        }
    }
    redirect('/admin/barang.php' . qs_kembali());
}

$cari     = trim($_GET['cari'] ?? '');
$fKat     = (int)($_GET['kategori'] ?? 0);
$hal      = max(1, (int)($_GET['hal'] ?? 1));
$perHal   = 12;
$kategori = ambil_semua($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');

$where = ['1=1']; $tipe = ''; $par = [];
if ($cari !== '') {
    $where[] = '(b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    $tipe .= 'ss'; $par[] = "%$cari%"; $par[] = "%$cari%";
}
if ($fKat > 0) { $where[] = 'b.id_kategori = ?'; $tipe .= 'i'; $par[] = $fKat; }
$sqlWhere = implode(' AND ', $where);

$total = (int)skalar($koneksi, "SELECT COUNT(*) FROM barang b WHERE $sqlWhere", $tipe, $par);
$offset = ($hal - 1) * $perHal;
$daftar = ambil_semua($koneksi,
    "SELECT b.id_barang, b.id_kategori, b.kode_barang, b.barcode, b.nama_barang, b.stok, b.kondisi, b.keterangan,
            k.nama_kategori,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang) AS jml_unit,
            COALESCE((SELECT SUM(p.jumlah) FROM peminjaman p WHERE p.id_barang = b.id_barang AND p.status = 'disetujui'), 0) AS dipinjam
     FROM barang b
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     WHERE $sqlWhere
     ORDER BY k.nama_kategori, b.nama_barang
     LIMIT $perHal OFFSET $offset", $tipe, $par);

// Barcode auto-open (setelah insert)
$barcodeId = (int)($_GET['barcode'] ?? 0);
$barcodeBarang = $barcodeId > 0 ? ambil_satu($koneksi,
    "SELECT b.id_barang, b.nama_barang, b.kode_barang, COALESCE(NULLIF(b.barcode, ''), b.kode_barang) AS barcode,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang) AS jml_unit
     FROM barang b WHERE b.id_barang = ?", 'i', [$barcodeId]) : null;

$judul      = 'Data barang';
$menu_aktif = 'barang';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Kelola inventaris laboratorium: jumlah stok, kondisi, dan kategori setiap barang.</p>
    <div class="aksi-bar">
        <button type="button" class="btn" data-modal="modal-barang" data-judul="Tambah barang" data-simpan="Tambah barang">
            <?= ikon('tambah', 18) ?> Tambah barang
        </button>
    </div>
</div>

<form method="get" class="toolbar">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="cari" placeholder="Cari nama atau kode barang" value="<?= e($cari) ?>">
    </div>
    <select name="kategori" data-auto-submit>
        <option value="0">Semua kategori</option>
        <?php foreach ($kategori as $k): ?>
            <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-light">Cari</button>
</form>

<section class="kartu rapat">
    <?php if (!$daftar): ?>
        <div class="kosong"><strong>Barang tidak ditemukan</strong>Coba kata kunci lain.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead><tr><th>Barang</th><th>Kode</th><th>Kategori</th><th class="num">Stok</th><th class="num">Dipinjam</th><th>Kondisi</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $b): ?>
                    <tr>
                        <td data-label="Barang">
                            <div class="sel-strip">
                                <?= strip_kategori($b['nama_kategori']) ?>
                                <div><strong><?= e($b['nama_barang']) ?></strong>
                                <?php if ($b['keterangan']): ?><span class="sub"><?= e($b['keterangan']) ?></span><?php endif; ?></div>
                            </div>
                        </td>
                        <td data-label="Kode"><span class="kode"><?= e($b['kode_barang']) ?></span></td>
                        <td data-label="Kategori"><?= e($b['nama_kategori']) ?></td>
                        <td data-label="Stok" class="num"><?= badge_stok((int)$b['stok']) ?></td>
                        <td data-label="Dipinjam" class="num"><?= (int)$b['dipinjam'] ?> unit</td>
                        <td data-label="Kondisi"><?= badge_kondisi($b['kondisi']) ?></td>
                        <td class="aksi">
                            <button type="button" class="btn btn-light btn-sm"
                                    data-modal="modal-barcode"
                                    data-isi="<?= data_isi([
                                        'id_barang' => (int)$b['id_barang'],
                                        'nama' => $b['nama_barang'],
                                        'kode' => $b['kode_barang'],
                                        'jml_unit' => (int)$b['jml_unit'],
                                    ]) ?>">
                                <?= ikon('barcode', 16) ?> Barcode
                            </button>
                            <button type="button" class="btn btn-light btn-sm" data-modal="modal-barang"
                                    data-judul="Ubah barang" data-simpan="Simpan perubahan"
                                    data-isi="<?= data_isi([
                                        'id_barang' => (int)$b['id_barang'], 'id_kategori' => (int)$b['id_kategori'],
                                        'kode_barang' => $b['kode_barang'], 'nama_barang' => $b['nama_barang'],
                                        'stok' => (int)$b['stok'], 'kondisi' => $b['kondisi'], 'keterangan' => $b['keterangan'],
                                    ]) ?>"><?= ikon('ubah', 16) ?> Ubah</button>
                            <form method="post" action="<?= BASE_URL ?>/admin/barang.php"
                                  data-konfirmasi="Hapus &quot;<?= e($b['nama_barang']) ?>&quot;?"
                                  data-konfirmasi-ya="Hapus barang">
                                <?= csrf_field() . field_qs() ?>
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
                                <button type="submit" class="btn btn-garis-danger btn-sm btn-ikon" aria-label="Hapus"><?= ikon('hapus', 16) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($daftar) ?> dari <?= $total ?> barang</div>
        <?= paging_html($total, $perHal, $hal, ['cari' => $cari, 'kategori' => $fKat]) ?>
    <?php endif; ?>
</section>

<!-- Modal tambah/ubah barang -->
<dialog id="modal-barang" class="modal" aria-labelledby="judul-barang">
    <form method="post" action="<?= BASE_URL ?>/admin/barang.php">
        <div class="modal-head">
            <h3 id="judul-barang" data-judul-target>Tambah barang</h3>
            <button type="button" class="btn btn-light btn-ikon" data-tutup><?= ikon('tutup', 18) ?></button>
        </div>
        <div class="modal-body">
            <?= csrf_field() . field_qs() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_barang" value="0">
            <div class="form-grid">
                <div class="field span-2"><label>Nama barang</label><input type="text" name="nama_barang" maxlength="100" required></div>
                <div class="field"><label>Kode barang</label><input type="text" name="kode_barang" maxlength="20" required placeholder="Contoh: BRG-009"></div>
                <div class="field"><label>Kategori</label>
                    <select name="id_kategori" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($kategori as $k): ?>
                            <option value="<?= (int)$k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Stok</label><input type="number" name="stok" min="0" value="0" required></div>
                <div class="field"><label>Kondisi</label>
                    <select name="kondisi">
                        <?php foreach ($kondisiList as $kd): ?><option value="<?= e($kd) ?>"><?= e(ucfirst($kd)) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field span-2"><label>Keterangan</label><input type="text" name="keterangan" maxlength="255"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-light" data-tutup>Batal</button>
            <button type="submit" class="btn" data-label-simpan>Tambah barang</button>
        </div>
    </form>
</dialog>

<!-- Modal barcode -->
<dialog id="modal-barcode" class="modal" aria-labelledby="judul-barcode">
    <div class="modal-head">
        <h3 id="judul-barcode">Barcode barang</h3>
        <button type="button" class="btn btn-light btn-ikon" data-tutup><?= ikon('tutup', 18) ?></button>
    </div>
    <div class="modal-body">
        <div style="text-align:center;padding:8px 0">
            <div id="bc-svg" style="background:#fff;padding:14px;border-radius:8px;display:inline-block;min-width:220px"></div>
            <p style="margin-top:8px"><strong data-teks="kode"></strong></p>
            <p style="color:var(--muted)"><span data-teks="nama"></span></p>
        </div>
    </div>
    <div class="modal-foot">
        <button type="button" class="btn btn-light" data-tutup>Tutup</button>
        <a href="#" class="btn btn-light" id="bc-cetak"><?= ikon('cetak', 16) ?> Cetak label</a>
        <a href="#" class="btn" id="bc-unit"><?= ikon('unit', 16) ?> Lihat unit</a>
    </div>
</dialog>

<script>
(function () {
    // Buka modal barcode dengan SVG yang dibuat server-side tidak tersedia di sini.
    // Kita buat SVG sederhana memakai fungsi JS minimal (Code 128 B) — alternatif cepat.
    // Lebih aman: arahkan ke halaman cetak, tetapi user minta modal berisi barcode.
    // Supaya konsisten, kita render pakai gambar dari admin/cetak_barcode.php via iframe? Tidak.
    // Gunakan generator sederhana: biarkan server yang render.
    // Karena itu, kita pakai pendekatan: modal menampilkan placeholder dan tombol ke cetak_barcode.
    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-modal="modal-barcode"]');
        if (!t) { return; }
        var data = {};
        try { data = JSON.parse(t.dataset.isi); } catch (err) {}
        var dlg = document.getElementById('modal-barcode');
        // Isi teks
        dlg.querySelector('[data-teks="kode"]').textContent = data.kode || '';
        dlg.querySelector('[data-teks="nama"]').textContent = data.nama || '';
        // Gambar barcode: pakai SVG pola minimal Code 128 B (cukup untuk label internal)
        dlg.querySelector('#bc-svg').innerHTML = buatBarcode(data.kode || '');
        var url = '<?= BASE_URL ?>/admin/cetak_barcode.php?jenis=barang&cari=' + encodeURIComponent(data.kode || '');
        dlg.querySelector('#bc-cetak').href = url;
        var urlUnit = '<?= BASE_URL ?>/admin/unit.php?barang=' + (data.id_barang || 0);
        dlg.querySelector('#bc-unit').href = urlUnit;
        dlg.querySelector('#bc-unit').style.display = (data.jml_unit > 0) ? '' : 'none';
    });

    function buatBarcode(teks) {
        // Generator Code128B ringkas
        var pola = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];
        var nilai = [104], cek = 104, urut = 1;
        teks.split('').forEach(function (ch) {
            var v = ch.charCodeAt(0) - 32;
            if (v < 0 || v > 94) { v = 31; }
            nilai.push(v); cek += v * urut; urut++;
        });
        nilai.push(cek % 103); nilai.push(106);
        var x = 10, d = '', tinggi = 40;
        nilai.forEach(function (v) {
            var bar = true;
            pola[v].split('').forEach(function (w) {
                w = parseInt(w, 10);
                if (bar) { d += 'M' + x + ' 0h' + w + 'v' + tinggi + 'h-' + w + 'z'; }
                x += w; bar = !bar;
            });
        });
        var lebar = x + 10;
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + lebar + ' ' + tinggi + '" width="' + Math.min(lebar, 360) + '" height="' + tinggi + '"><path d="' + d + '" fill="#000"/></svg>';
    }

    // Auto-buka modal barcode setelah tambah barang
    <?php if ($barcodeBarang): ?>
    window.addEventListener('load', function () {
        var dlg = document.getElementById('modal-barcode');
        dlg.querySelector('[data-teks="kode"]').textContent = <?= json_encode($barcodeBarang['barcode']) ?>;
        dlg.querySelector('[data-teks="nama"]').textContent = <?= json_encode($barcodeBarang['nama_barang']) ?>;
        dlg.querySelector('#bc-svg').innerHTML = buatBarcode(<?= json_encode($barcodeBarang['barcode']) ?>);
        var url = '<?= BASE_URL ?>/admin/cetak_barcode.php?jenis=barang&cari=' + encodeURIComponent(<?= json_encode($barcodeBarang['barcode']) ?>);
        dlg.querySelector('#bc-cetak').href = url;
        dlg.querySelector('#bc-unit').href = '<?= BASE_URL ?>/admin/unit.php?barang=<?= (int)$barcodeBarang['id_barang'] ?>';
        dlg.querySelector('#bc-unit').style.display = <?= (int)$barcodeBarang['jml_unit'] > 0 ? "''" : "'none'" ?>;
        dlg.showModal();
    });
    <?php endif; ?>
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>