<?php
// admin/unit.php - unit fisik barang (contoh: PC-0001 sampai PC-0031)
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_cetak.php';
cekRole('admin');

// ---------- Proses POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/unit.php');
    }
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah') {
            $idBarang = (int)($_POST['id_barang'] ?? 0);
            $prefix   = strtoupper(trim($_POST['prefix'] ?? ''));
            $jumlah   = (int)($_POST['jumlah'] ?? 0);
            $lokasi   = trim($_POST['lokasi'] ?? '');
            $lokasi   = $lokasi === '' ? null : mb_substr($lokasi, 0, 100);

            if ($idBarang <= 0 || !ambil_satu($koneksi, 'SELECT id_barang FROM barang WHERE id_barang = ?', 'i', [$idBarang])) {
                throw new InvalidArgumentException('Pilih barang yang valid.');
            }
            if (!preg_match('/^[A-Z]{2,6}$/', $prefix)) {
                throw new InvalidArgumentException('Awalan kode hanya huruf kapital 2 sampai 6 karakter, contoh: PC, MON, RTR.');
            }
            if ($jumlah < 1 || $jumlah > 100) {
                throw new InvalidArgumentException('Jumlah unit yang dibuat antara 1 sampai 100.');
            }

            $koneksi->begin_transaction();
            try {
                // Nomor urut berikutnya. Unit tidak pernah dihapus, jadi nomor tidak dipakai ulang.
                $terakhir = (int)skalar($koneksi,
                    "SELECT COALESCE(MAX(CAST(SUBSTRING(kode_aset, LENGTH(?) + 2) AS UNSIGNED)), 0)
                     FROM unit_barang WHERE kode_aset LIKE CONCAT(?, '-%')", 'ss', [$prefix, $prefix]);
                for ($i = 1; $i <= $jumlah; $i++) {
                    $kode = $prefix . '-' . str_pad((string)($terakhir + $i), 4, '0', STR_PAD_LEFT);
                    jalankan($koneksi, 'INSERT INTO unit_barang (id_barang, kode_aset, lokasi) VALUES (?, ?, ?)', 'iss', [$idBarang, $kode, $lokasi]);
                }
                jalankan($koneksi, 'UPDATE barang SET stok = stok + ? WHERE id_barang = ?', 'ii', [$jumlah, $idBarang]);
                $koneksi->commit();
            } catch (Throwable $t) {
                $koneksi->rollback();
                throw $t;
            }
            flash_set('success', $jumlah . ' unit baru ditambahkan (' . $prefix . '-' . str_pad((string)($terakhir + 1), 4, '0', STR_PAD_LEFT)
                . ($jumlah > 1 ? ' sampai ' . $prefix . '-' . str_pad((string)($terakhir + $jumlah), 4, '0', STR_PAD_LEFT) : '') . '). Stok barang ikut bertambah.');

        } elseif ($aksi === 'ubah') {
            $id     = (int)($_POST['id_unit'] ?? 0);
            $seri   = trim($_POST['nomor_seri'] ?? '');
            $seri   = $seri === '' ? null : mb_substr($seri, 0, 50);
            $lokasi = trim($_POST['lokasi'] ?? '');
            $lokasi = $lokasi === '' ? null : mb_substr($lokasi, 0, 100);
            $baru   = $_POST['status'] ?? '';

            $unit = ambil_satu($koneksi, 'SELECT id_unit, id_barang, status FROM unit_barang WHERE id_unit = ?', 'i', [$id]);
            if (!$unit) {
                throw new InvalidArgumentException('Unit tidak ditemukan.');
            }

            $koneksi->begin_transaction();
            try {
                $lama = $unit['status'];
                if ($lama !== 'dipinjam' && in_array($baru, ['tersedia', 'rusak', 'hilang'], true) && $baru !== $lama) {
                    // Stok hanya menghitung unit yang tersedia di rak
                    if ($lama === 'tersedia') {
                        jalankan($koneksi, 'UPDATE barang SET stok = stok - 1 WHERE id_barang = ?', 'i', [$unit['id_barang']]);
                    } elseif ($baru === 'tersedia') {
                        jalankan($koneksi, 'UPDATE barang SET stok = stok + 1 WHERE id_barang = ?', 'i', [$unit['id_barang']]);
                    }
                    jalankan($koneksi, 'UPDATE unit_barang SET status = ? WHERE id_unit = ?', 'si', [$baru, $id]);
                }
                jalankan($koneksi, 'UPDATE unit_barang SET nomor_seri = ?, lokasi = ? WHERE id_unit = ?', 'ssi', [$seri, $lokasi, $id]);
                $koneksi->commit();
            } catch (Throwable $t) {
                $koneksi->rollback();
                throw $t;
            }
            flash_set('success', 'Data unit berhasil diperbarui.');
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        if ((int)$ex->getCode() === 1644) {
            flash_set('danger', $ex->getMessage());
        } elseif ((int)$ex->getCode() === 1062) {
            flash_set('danger', 'Kode unit sudah ada.');
        } else {
            flash_set('danger', 'Data belum tersimpan karena terjadi kesalahan pada database.');
        }
    } catch (Throwable $ex) {
        flash_set('danger', 'Data belum tersimpan karena terjadi kesalahan.');
    }
    redirect('/admin/unit.php' . qs_kembali());
}

// ---------- Data ----------
$fBarang = (int)($_GET['barang'] ?? 0);
$fStatus = $_GET['status'] ?? '';
$cari    = trim($_GET['cari'] ?? '');
$hal     = max(1, (int)($_GET['hal'] ?? 1));
$perHal  = 15;
$statusList = ['tersedia', 'dipinjam', 'rusak', 'hilang'];
if (!in_array($fStatus, $statusList, true)) {
    $fStatus = '';
}

$hitung = ['tersedia' => 0, 'dipinjam' => 0, 'rusak' => 0, 'hilang' => 0];
foreach (ambil_semua($koneksi, 'SELECT status, COUNT(*) AS n FROM unit_barang GROUP BY status') as $r) {
    $hitung[$r['status']] = (int)$r['n'];
}
$totalUnit = array_sum($hitung);

$where = ['1=1']; $tipe = ''; $par = [];
if ($fBarang > 0) { $where[] = 'u.id_barang = ?'; $tipe .= 'i'; $par[] = $fBarang; }
if ($fStatus !== '') { $where[] = 'u.status = ?'; $tipe .= 's'; $par[] = $fStatus; }
if ($cari !== '') {
    $where[] = '(u.kode_aset LIKE ? OR u.nomor_seri LIKE ? OR u.lokasi LIKE ?)';
    $tipe .= 'sss'; array_push($par, "%$cari%", "%$cari%", "%$cari%");
}
$sqlWhere = implode(' AND ', $where);

$total  = (int)skalar($koneksi, "SELECT COUNT(*) FROM unit_barang u WHERE $sqlWhere", $tipe, $par);
$offset = ($hal - 1) * $perHal;
$daftar = ambil_semua($koneksi,
    "SELECT u.id_unit, u.kode_aset, u.nomor_seri, u.lokasi, u.status,
            b.nama_barang, k.nama_kategori,
            pu.nama_lengkap AS peminjam, pa.status AS status_pinjam
     FROM unit_barang u
     INNER JOIN barang b ON u.id_barang = b.id_barang
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     LEFT JOIN peminjaman pa ON pa.id_unit = u.id_unit AND pa.status IN ('menunggu', 'disetujui')
     LEFT JOIN users pu ON pa.id_user = pu.id_user
     WHERE $sqlWhere
     ORDER BY u.kode_aset
     LIMIT $perHal OFFSET $offset", $tipe, $par);

$barangList = ambil_semua($koneksi, 'SELECT id_barang, nama_barang, kode_barang FROM barang ORDER BY nama_barang');

$judul      = 'Unit dan barcode';
$menu_aktif = 'unit';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Setiap unit fisik punya kode aset sendiri, misalnya PC-0007. Kode inilah yang dipindai peminjam, jadi mouse atau PC yang sama persis tetap bisa dibedakan satu per satu.</p>
    <div class="aksi-bar">
        <a class="btn btn-light" href="<?= BASE_URL ?>/admin/cetak_barcode.php"><?= ikon('cetak', 18) ?> Cetak label</a>
        <button type="button" class="btn" data-modal="modal-tambah"><?= ikon('tambah', 18) ?> Tambah unit</button>
    </div>
</div>

<div class="grid-stat">
    <div class="tag-stat" style="--warna:#0f7f7a"><div class="judul">Total unit</div><div class="angka"><?= $totalUnit ?></div><div class="ket">terdaftar dengan kode aset</div></div>
    <div class="tag-stat" style="--warna:#2a8148"><div class="judul">Tersedia</div><div class="angka"><?= $hitung['tersedia'] ?></div><div class="ket">siap dipinjam</div></div>
    <div class="tag-stat" style="--warna:#2a62c9"><div class="judul">Sedang dipinjam</div><div class="angka"><?= $hitung['dipinjam'] ?></div><div class="ket">belum dikembalikan</div></div>
    <div class="tag-stat" style="--warna:#bf3a28"><div class="judul">Rusak atau hilang</div><div class="angka"><?= $hitung['rusak'] + $hitung['hilang'] ?></div><div class="ket"><?= $hitung['rusak'] ?> rusak, <?= $hitung['hilang'] ?> hilang</div></div>
</div>

<form method="get" class="toolbar">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="cari" placeholder="Cari kode, nomor seri, atau lokasi" value="<?= e($cari) ?>" aria-label="Cari unit">
    </div>
    <select name="barang" data-auto-submit aria-label="Filter barang">
        <option value="0">Semua barang</option>
        <?php foreach ($barangList as $b): ?>
            <option value="<?= (int)$b['id_barang'] ?>" <?= $fBarang === (int)$b['id_barang'] ? 'selected' : '' ?>><?= e($b['nama_barang']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" data-auto-submit aria-label="Filter status">
        <option value="">Semua status</option>
        <?php foreach ($statusList as $s): ?>
            <option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-light">Cari</button>
    <?php if ($cari !== '' || $fBarang > 0 || $fStatus !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/unit.php" class="btn btn-light">Atur ulang</a>
    <?php endif; ?>
</form>

<section class="kartu rapat">
    <?php if (!$daftar): ?>
        <div class="kosong">
            <strong>Belum ada unit</strong>
            Tambahkan unit, atau jalankan <code>database/update_unit_scan.sql</code> untuk membuat 31 PC.
        </div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead><tr><th>Kode aset</th><th>Barang</th><th>No. seri</th><th>Lokasi</th><th>Status</th><th>Dipegang</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $u): ?>
                    <tr>
                        <td data-label="Kode aset"><div class="sel-strip"><?= strip_kategori($u['nama_kategori']) ?><span class="kode"><?= e($u['kode_aset']) ?></span></div></td>
                        <td data-label="Barang"><?= e($u['nama_barang']) ?></td>
                        <td data-label="No. seri"><?= e($u['nomor_seri'] ?? '-') ?></td>
                        <td data-label="Lokasi"><?= e($u['lokasi'] ?? '-') ?></td>
                        <td data-label="Status"><?= badge_unit($u['status']) ?></td>
                        <td data-label="Dipegang">
                            <?php if ($u['peminjam']): ?>
                                <?= e($u['peminjam']) ?><span class="sub"><?= $u['status_pinjam'] === 'menunggu' ? 'Menunggu persetujuan' : 'Sedang dipinjam' ?></span>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                        <td class="aksi">
                            <button type="button" class="btn btn-light btn-sm" data-modal="modal-ubah"
                                    data-isi="<?= data_isi([
                                        'id_unit' => (int)$u['id_unit'], 'kode' => $u['kode_aset'],
                                        'nomor_seri' => $u['nomor_seri'], 'lokasi' => $u['lokasi'], 'status' => $u['status'],
                                    ]) ?>"><?= ikon('ubah', 16) ?> Ubah</button>
                            <a class="btn btn-light btn-sm btn-ikon" title="Cetak label <?= e($u['kode_aset']) ?>"
                               href="<?= BASE_URL ?>/admin/cetak_barcode.php?jenis=unit&amp;cari=<?= e(urlencode($u['kode_aset'])) ?>"><?= ikon('barcode', 16) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($daftar) ?> dari <?= $total ?> unit</div>
        <?= paging_html($total, $perHal, $hal, ['cari' => $cari, 'barang' => $fBarang, 'status' => $fStatus]) ?>
    <?php endif; ?>
</section>

<!-- Modal tambah unit -->
<dialog id="modal-tambah" class="modal" aria-labelledby="judul-tambah">
    <form method="post" action="<?= BASE_URL ?>/admin/unit.php">
        <div class="modal-head">
            <h3 id="judul-tambah">Tambah unit</h3>
            <button type="button" class="btn btn-light btn-ikon" data-tutup aria-label="Tutup"><?= ikon('tutup', 18) ?></button>
        </div>
        <div class="modal-body">
            <?= csrf_field() . field_qs() ?>
            <input type="hidden" name="aksi" value="tambah">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="t-barang">Barang</label>
                    <select id="t-barang" name="id_barang" required>
                        <option value="">Pilih barang</option>
                        <?php foreach ($barangList as $b): ?>
                            <option value="<?= (int)$b['id_barang'] ?>"><?= e($b['nama_barang']) ?> (<?= e($b['kode_barang']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="t-prefix">Awalan kode</label>
                    <input type="text" id="t-prefix" name="prefix" maxlength="6" required placeholder="PC" style="text-transform:uppercase">
                    <span class="bantu">PC, MON, RTR, SWT, KBD, dan seterusnya.</span>
                </div>
                <div class="field">
                    <label for="t-jumlah">Jumlah unit</label>
                    <input type="number" id="t-jumlah" name="jumlah" min="1" max="100" value="1" required>
                    <span class="bantu">Nomor urut dibuat otomatis.</span>
                </div>
                <div class="field span-2">
                    <label for="t-lokasi">Lokasi</label>
                    <input type="text" id="t-lokasi" name="lokasi" maxlength="100" placeholder="Opsional, contoh: Lab RPL 1">
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-light" data-tutup>Batal</button>
            <button type="submit" class="btn">Buat unit</button>
        </div>
    </form>
</dialog>

<!-- Modal ubah unit -->
<dialog id="modal-ubah" class="modal kecil" aria-labelledby="judul-ubah">
    <form method="post" action="<?= BASE_URL ?>/admin/unit.php">
        <div class="modal-head">
            <h3 id="judul-ubah">Ubah unit <span data-teks="kode"></span></h3>
            <button type="button" class="btn btn-light btn-ikon" data-tutup aria-label="Tutup"><?= ikon('tutup', 18) ?></button>
        </div>
        <div class="modal-body">
            <?= csrf_field() . field_qs() ?>
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_unit" value="0">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="e-seri">Nomor seri</label>
                    <input type="text" id="e-seri" name="nomor_seri" maxlength="50" placeholder="Opsional, untuk klaim garansi">
                </div>
                <div class="field span-2">
                    <label for="e-lokasi">Lokasi</label>
                    <input type="text" id="e-lokasi" name="lokasi" maxlength="100">
                </div>
                <div class="field span-2">
                    <label for="e-status">Status</label>
                    <select id="e-status" name="status">
                        <option value="tersedia">Tersedia</option>
                        <option value="dipinjam" disabled>Dipinjam (diatur otomatis)</option>
                        <option value="rusak">Rusak</option>
                        <option value="hilang">Hilang</option>
                    </select>
                    <span class="bantu">Unit rusak atau hilang tidak dihitung pada stok rak. Unit yang sedang dipinjam tidak bisa diubah statusnya.</span>
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-light" data-tutup>Batal</button>
            <button type="submit" class="btn">Simpan perubahan</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/partials/footer.php'; ?>