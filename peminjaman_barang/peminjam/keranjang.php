<?php
// peminjam/keranjang.php - keranjang pilihan barang, diajukan sekaligus
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_peminjam.php';
cekRole('peminjam');

$uid = (int)$_SESSION['user_id'];
if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/peminjam/keranjang.php');
    }
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        unset($_SESSION['keranjang'][$id]);
        flash_set('success', 'Barang dihapus dari keranjang.');
        redirect('/peminjam/keranjang.php');
    }
    if ($aksi === 'kosong') {
        $_SESSION['keranjang'] = [];
        flash_set('success', 'Keranjang dikosongkan.');
        redirect('/peminjam/keranjang.php');
    }
    if ($aksi === 'ubah') {
        $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
        $b = info_barang($koneksi, $id);
        $lain = total_keranjang() - (int)($_SESSION['keranjang'][$id] ?? 0);
        if (!$b || !isset($_SESSION['keranjang'][$id])) {
            flash_set('danger', 'Barang tidak ada di keranjang.');
        } elseif ($jumlah > $b['tersedia']) {
            flash_set('danger', 'Jumlah melebihi yang tersedia. ' . $b['nama_barang'] . ' tersedia ' . $b['tersedia'] . '.');
        } elseif (total_barang_aktif($koneksi, $uid) + $lain + $jumlah > MAKS_PINJAM) {
            flash_set('danger', 'Maksimal meminjam ' . MAKS_PINJAM . ' barang. Kurangi jumlahnya.');
        } else {
            $_SESSION['keranjang'][$id] = $jumlah;
            flash_set('success', 'Jumlah diperbarui.');
        }
        redirect('/peminjam/keranjang.php');
    }

    if ($aksi === 'ajukan') {
        try {
            $tp = $_POST['tgl_pinjam'] ?? '';
            $tk = $_POST['tgl_kembali_rencana'] ?? '';
            if (!$_SESSION['keranjang']) {
                throw new InvalidArgumentException('Keranjang masih kosong.');
            }
            if (!tgl_valid($tp) || !tgl_valid($tk)) {
                throw new InvalidArgumentException('Format tanggal tidak valid.');
            }
            if ($tp < date('Y-m-d')) {
                throw new InvalidArgumentException('Tanggal pinjam tidak boleh sebelum hari ini.');
            }
            if ($tk < $tp) {
                throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
            }
            $aktif = total_barang_aktif($koneksi, $uid);
            if ($aktif + total_keranjang() > MAKS_PINJAM) {
                throw new InvalidArgumentException('Maksimal meminjam ' . MAKS_PINJAM . ' barang. Kamu memegang ' . $aktif . ' barang, sisa ' . max(0, MAKS_PINJAM - $aktif) . ' slot.');
            }

            // Periksa semua barang lebih dulu supaya tidak ada pengajuan setengah jalan
            $rencana = [];
            foreach ($_SESSION['keranjang'] as $idB => $qty) {
                $idB = (int)$idB; $qty = (int)$qty;
                $b = info_barang($koneksi, $idB);
                if (!$b || $qty < 1) {
                    throw new InvalidArgumentException('Ada barang di keranjang yang sudah tidak ditemukan. Hapus lalu pilih ulang.');
                }
                if ($qty > $b['tersedia']) {
                    throw new InvalidArgumentException($b['nama_barang'] . ' tinggal ' . $b['tersedia'] . ' yang tersedia. Ubah jumlahnya di keranjang.');
                }
                $units = $b['pakai_unit'] ? unit_bebas_list($koneksi, $idB, $qty) : [];
                if ($b['pakai_unit'] && count($units) < $qty) {
                    throw new InvalidArgumentException('Unit ' . $b['nama_barang'] . ' yang bebas tidak cukup. Muat ulang halaman lalu coba lagi.');
                }
                $rencana[] = ['id' => $idB, 'qty' => $qty, 'b' => $b, 'units' => $units];
            }

            // Ajukan satu per satu
            $diajukan = [];
            foreach ($rencana as $r) {
                if ($r['b']['pakai_unit']) {
                    foreach ($r['units'] as $u) {
                        ajukan_pinjam($koneksi, $uid, $r['id'], 1, (int)$u['id_unit'], $tp, $tk);
                        $diajukan[] = $r['b']['nama_barang'] . ' (' . $u['kode_aset'] . ')';
                    }
                } else {
                    ajukan_pinjam($koneksi, $uid, $r['id'], $r['qty'], null, $tp, $tk);
                    $diajukan[] = $r['b']['nama_barang'] . ($r['qty'] > 1 ? ' x' . $r['qty'] : '');
                }
                unset($_SESSION['keranjang'][$r['id']]);
            }
            flash_set('success', 'Peminjaman berhasil diajukan: ' . implode(', ', $diajukan) . '. Tunggu persetujuan petugas, lalu ambil barangnya.');
            redirect('/peminjam/dashboard.php');
        } catch (InvalidArgumentException $ex) {
            flash_set('danger', $ex->getMessage());
        } catch (mysqli_sql_exception $ex) {
            if ((int)$ex->getCode() === 1644) {
                flash_set('danger', $ex->getMessage());
            } else {
                flash_set('danger', 'Pengajuan belum berhasil karena terjadi kesalahan pada database. Barang yang sudah terkirim ada di Riwayat.');
            }
        }
        redirect('/peminjam/keranjang.php');
    }
    redirect('/peminjam/keranjang.php');
}

// ---------- Tampilan ----------
$isi = [];
foreach ($_SESSION['keranjang'] as $idB => $qty) {
    $b = info_barang($koneksi, (int)$idB);
    if ($b) {
        $b['qty'] = (int)$qty;
        $isi[] = $b;
    } else {
        unset($_SESSION['keranjang'][$idB]);
    }
}
$aktif = total_barang_aktif($koneksi, $uid);

$judul      = 'Keranjang';
$menu_aktif = 'keranjang';
require_once __DIR__ . '/partials/header.php';
?>

<div class="pj-sapa">
    <h1>Keranjang</h1>
    <p>Slot terpakai: <?= $aktif ?> dari <?= MAKS_PINJAM ?> barang. Isi keranjang: <?= total_keranjang() ?> barang.</p>
</div>

<?php if (!$isi): ?>
    <section class="kartu kosong" style="margin-top:16px">
        <strong>Keranjang masih kosong</strong>
        Pilih barang dulu, lalu ajukan semuanya sekaligus.
        <p><a class="btn" href="<?= BASE_URL ?>/peminjam/barang.php">Pilih barang</a></p>
    </section>
<?php else: ?>
    <div class="pinjam-daftar" style="margin-top:16px">
        <?php foreach ($isi as $b): ?>
            <article class="pinjam-item" style="--warna:<?= warna_kategori($b['nama_kategori']) ?>">
                <div class="kepala">
                    <div>
                        <h3><?= e($b['nama_barang']) ?></h3>
                        <span class="kode"><?= e($b['kode_barang']) ?></span>
                        <div class="kategori"><?= e($b['nama_kategori']) ?> - tersedia <?= (int)$b['tersedia'] ?></div>
                    </div>
                </div>
                <div class="baris-keranjang">
                    <form method="post" class="tambah">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="ubah">
                        <input type="hidden" name="id" value="<?= (int)$b['id_barang'] ?>">
                        <input type="number" name="jumlah" value="<?= (int)$b['qty'] ?>" min="1" max="<?= max(1, (int)$b['tersedia']) ?>" aria-label="Jumlah">
                        <button type="submit" class="btn btn-light">Ubah</button>
                    </form>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int)$b['id_barang'] ?>">
                        <button type="submit" class="btn btn-bahaya">Hapus</button>
                    </form>
                </div>
                <?php if ($b['pakai_unit']): ?><p class="kecil">Unit yang dipinjam dipilihkan otomatis dari yang bebas.</p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <section class="kartu" style="margin-top:16px">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="ajukan">
            <div class="form-grid">
                <div class="field">
                    <label for="k-pinjam">Tanggal pinjam</label>
                    <input type="date" id="k-pinjam" name="tgl_pinjam" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="field">
                    <label for="k-kembali">Tanggal kembali</label>
                    <input type="date" id="k-kembali" name="tgl_kembali_rencana" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <p class="kecil" style="margin:10px 0 14px">Terlambat dikenai denda <?= e(rupiah(DENDA_PER_HARI)) ?> per hari per unit. Peminjaman baru berlaku setelah disetujui petugas.</p>
            <button type="submit" class="btn" style="width:100%">Ajukan <?= total_keranjang() ?> barang</button>
        </form>
        <form method="post" style="margin-top:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="kosong">
            <button type="submit" class="btn btn-light" style="width:100%">Kosongkan keranjang</button>
        </form>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
