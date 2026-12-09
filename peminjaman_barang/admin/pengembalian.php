<?php
// admin/pengembalian.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('admin');

$adminId     = (int)$_SESSION['user_id'];
$kondisiList = ['baik', 'rusak ringan', 'rusak berat'];

// ---------- Proses pengembalian ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/pengembalian.php');
    }

    try {
        $id      = (int)($_POST['id_peminjaman'] ?? 0);
        $tgl     = $_POST['tgl_kembali'] ?? '';
        $kondisi = $_POST['kondisi'] ?? 'baik';

        if (!tgl_valid($tgl)) {
            throw new InvalidArgumentException('Tanggal kembali tidak valid.');
        }
        if (!in_array($kondisi, $kondisiList, true)) {
            throw new InvalidArgumentException('Kondisi barang saat kembali tidak valid.');
        }
        $pinjam = ambil_satu($koneksi, 'SELECT status, tgl_pinjam FROM peminjaman WHERE id_peminjaman = ?', 'i', [$id]);
        if (!$pinjam || $pinjam['status'] !== 'disetujui') {
            flash_set('warning', 'Peminjaman ini tidak sedang dipinjam, jadi tidak bisa diproses.');
            redirect('/admin/pengembalian.php');
        }
        if ($tgl < $pinjam['tgl_pinjam']) {
            throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
        }

        panggil_sp($koneksi, "CALL sp_proses_pengembalian($id, $adminId, " . kutip($koneksi, $tgl) . ', ' . kutip($koneksi, $kondisi) . ')');

        $hasil = ambil_satu($koneksi, 'SELECT hari_terlambat, denda FROM pengembalian WHERE id_peminjaman = ?', 'i', [$id]);
        if ($hasil) {
            $pesan = 'Pengembalian #' . $id . ' dicatat dan stok sudah bertambah. ';
            $pesan .= (int)$hasil['hari_terlambat'] > 0
                ? 'Terlambat ' . (int)$hasil['hari_terlambat'] . ' hari, denda ' . rupiah($hasil['denda']) . '.'
                : 'Tepat waktu, tidak ada denda.';
            flash_set('success', $pesan);
        } else {
            flash_set('danger', 'Pengembalian belum tercatat. Periksa kembali data peminjaman.');
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        flash_set('danger', (int)$ex->getCode() === 1644 ? $ex->getMessage() : 'Pengembalian belum berhasil diproses karena terjadi kesalahan pada database.');
    }
    redirect('/admin/pengembalian.php');
}

// ---------- Data ----------
$aktif = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
            u.nama_lengkap AS peminjam, b.nama_barang, b.kode_barang,
            DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS lewat,
            fn_hitung_denda(p.tgl_kembali_rencana, CURDATE(), p.jumlah) AS estimasi
     FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     WHERE p.status = 'disetujui'
     ORDER BY p.tgl_kembali_rencana ASC, p.id_peminjaman ASC");

$ringkas = ambil_satu($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(denda), 0) AS denda,
            COALESCE(SUM(hari_terlambat > 0), 0) AS telat
     FROM pengembalian");

$hal    = max(1, (int)($_GET['hal'] ?? 1));
$perHal = 10;
$totalRiwayat = (int)$ringkas['jumlah'];
$offset = ($hal - 1) * $perHal;
$riwayat = ambil_semua($koneksi,
    "SELECT g.id_pengembalian, g.id_peminjaman, g.tgl_kembali, g.kondisi_kembali, g.hari_terlambat, g.denda,
            u.nama_lengkap AS peminjam, b.nama_barang, p.jumlah, pt.nama_lengkap AS petugas
     FROM pengembalian g
     INNER JOIN peminjaman p ON g.id_peminjaman = p.id_peminjaman
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     INNER JOIN users pt ON g.id_petugas = pt.id_user
     ORDER BY g.id_pengembalian DESC
     LIMIT $perHal OFFSET $offset");

$judul      = 'Pengembalian dan denda';
$menu_aktif = 'pengembalian';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Catat barang yang kembali. Denda Rp<?= number_format(DENDA_PER_HARI, 0, ',', '.') ?> per hari per unit dihitung otomatis dari tanggal rencana kembali, dan stok bertambah setelah pengembalian tercatat.</p>
</div>

<div class="grid-stat">
    <div class="tag-stat" style="--warna:#2a62c9">
        <div class="judul">Belum dikembalikan</div>
        <div class="angka"><?= count($aktif) ?></div>
        <div class="ket">peminjaman berstatus dipinjam</div>
    </div>
    <div class="tag-stat" style="--warna:#2a8148">
        <div class="judul">Sudah dikembalikan</div>
        <div class="angka"><?= (int)$ringkas['jumlah'] ?></div>
        <div class="ket"><?= (int)$ringkas['telat'] ?> di antaranya terlambat</div>
    </div>
    <div class="tag-stat" style="--warna:#e07b16">
        <div class="judul">Denda terkumpul</div>
        <div class="angka" style="font-size:26px;padding-top:5px"><?= e(rupiah($ringkas['denda'])) ?></div>
        <div class="ket">dari seluruh pengembalian</div>
    </div>
</div>

<section class="kartu rapat">
    <div class="kartu-head"><h3>Menunggu pengembalian</h3></div>
    <?php if (!$aktif): ?>
        <div class="kosong"><strong>Semua barang sudah kembali</strong>Tidak ada peminjaman yang sedang berjalan.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead>
                    <tr><th>No</th><th>Peminjam</th><th>Barang</th><th class="num">Jumlah</th><th>Rencana kembali</th><th>Keterlambatan</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($aktif as $a):
                    $telat = (int)$a['lewat'] > 0;
                ?>
                    <tr>
                        <td data-label="No">#<?= (int)$a['id_peminjaman'] ?></td>
                        <td data-label="Peminjam"><strong><?= e($a['peminjam']) ?></strong></td>
                        <td data-label="Barang"><?= e($a['nama_barang']) ?><span class="sub"><?= e($a['kode_barang']) ?></span></td>
                        <td data-label="Jumlah" class="num"><?= (int)$a['jumlah'] ?></td>
                        <td data-label="Rencana kembali"><?= e(tanggal($a['tgl_kembali_rencana'])) ?></td>
                        <td data-label="Keterlambatan">
                            <?php if ($telat): ?>
                                <span class="chip-telat"><?= (int)$a['lewat'] ?> hari, denda <?= e(rupiah($a['estimasi'])) ?></span>
                            <?php else: ?>
                                <span class="badge b-baik">Tepat waktu</span>
                            <?php endif; ?>
                        </td>
                        <td class="aksi">
                            <button type="button" class="btn btn-sm" data-modal="modal-kembali"
                                    data-isi="<?= data_isi([
                                        'id_peminjaman' => (int)$a['id_peminjaman'],
                                        'tgl_pinjam' => $a['tgl_pinjam'],
                                        'peminjam' => $a['peminjam'],
                                        'barang' => $a['nama_barang'] . ' x ' . (int)$a['jumlah'],
                                        'rencana' => tanggal($a['tgl_kembali_rencana']),
                                        'estimasi' => $telat ? rupiah($a['estimasi']) . ' (jika kembali hari ini)' : 'Rp0',
                                    ]) ?>">
                                <?= ikon('pengembalian', 16) ?> Proses kembali
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="kartu rapat">
    <div class="kartu-head"><h3>Riwayat pengembalian</h3></div>
    <?php if (!$riwayat): ?>
        <div class="kosong"><strong>Belum ada pengembalian</strong>Riwayat akan muncul setelah barang pertama dikembalikan.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead>
                    <tr><th>No</th><th>Peminjam</th><th>Barang</th><th>Tanggal kembali</th><th>Kondisi</th><th class="num">Terlambat</th><th class="num">Denda</th><th>Petugas</th></tr>
                </thead>
                <tbody>
                <?php foreach ($riwayat as $g): ?>
                    <tr>
                        <td data-label="No">#<?= (int)$g['id_peminjaman'] ?></td>
                        <td data-label="Peminjam"><?= e($g['peminjam']) ?></td>
                        <td data-label="Barang"><?= e($g['nama_barang']) ?> x <?= (int)$g['jumlah'] ?></td>
                        <td data-label="Tanggal kembali"><?= e(tanggal($g['tgl_kembali'])) ?></td>
                        <td data-label="Kondisi"><?= badge_kondisi($g['kondisi_kembali']) ?></td>
                        <td data-label="Terlambat" class="num"><?= (int)$g['hari_terlambat'] > 0 ? (int)$g['hari_terlambat'] . ' hari' : '-' ?></td>
                        <td data-label="Denda" class="num"><strong><?= (float)$g['denda'] > 0 ? e(rupiah($g['denda'])) : '-' ?></strong></td>
                        <td data-label="Petugas"><?= e($g['petugas']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($riwayat) ?> dari <?= $totalRiwayat ?> pengembalian</div>
        <?= paging_html($totalRiwayat, $perHal, $hal) ?>
    <?php endif; ?>
</section>

<dialog id="modal-kembali" class="modal kecil" aria-labelledby="judul-kembali">
    <form method="post" action="<?= BASE_URL ?>/admin/pengembalian.php">
        <div class="modal-head">
            <h3 id="judul-kembali">Proses pengembalian</h3>
            <button type="button" class="btn btn-light btn-ikon" data-tutup aria-label="Tutup"><?= ikon('tutup', 18) ?></button>
        </div>
        <div class="modal-body">
            <?= csrf_field() ?>
            <input type="hidden" name="id_peminjaman" value="0">
            <div class="ringkasan">
                <div><span>Peminjam</span><b data-teks="peminjam"></b></div>
                <div><span>Barang</span><b data-teks="barang"></b></div>
                <div><span>Rencana kembali</span><b data-teks="rencana"></b></div>
                <div><span>Perkiraan denda</span><b data-teks="estimasi"></b></div>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="r-tgl">Tanggal kembali</label>
                    <input type="date" id="r-tgl" name="tgl_kembali" value="<?= date('Y-m-d') ?>" data-min-dari="tgl_pinjam" required>
                </div>
                <div class="field">
                    <label for="r-kondisi">Kondisi saat kembali</label>
                    <select id="r-kondisi" name="kondisi">
                        <?php foreach ($kondisiList as $kd): ?>
                            <option value="<?= e($kd) ?>"><?= e(ucfirst($kd)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <p style="margin-top:12px;color:var(--muted);font-size:13px">Denda final mengikuti tanggal kembali yang kamu isi di atas.</p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-light" data-tutup>Batal</button>
            <button type="submit" class="btn">Simpan pengembalian</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/partials/footer.php'; ?>