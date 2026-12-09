<?php
// admin/kategori.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/kategori.php');
    }
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'simpan') {
            $id   = (int)($_POST['id_kategori'] ?? 0);
            $nama = trim($_POST['nama_kategori'] ?? '');
            $desk = trim($_POST['deskripsi'] ?? '');
            $desk = $desk === '' ? null : mb_substr($desk, 0, 255);

            if ($nama === '' || mb_strlen($nama) > 50) {
                throw new InvalidArgumentException('Nama kategori wajib diisi dan maksimal 50 karakter.');
            }
            if ($id > 0) {
                jalankan($koneksi, 'UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?', 'ssi', [$nama, $desk, $id]);
                flash_set('success', 'Kategori berhasil diperbarui.');
            } else {
                jalankan($koneksi, 'INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)', 'ss', [$nama, $desk]);
                flash_set('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            jalankan($koneksi, 'DELETE FROM kategori WHERE id_kategori = ?', 'i', [$id]);
            flash_set('success', 'Kategori berhasil dihapus.');
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        switch ((int)$ex->getCode()) {
            case 1062:
                flash_set('danger', 'Nama kategori sudah ada. Gunakan nama yang berbeda.');
                break;
            case 1451:
                flash_set('danger', 'Kategori tidak bisa dihapus karena masih dipakai oleh barang. Pindahkan barangnya ke kategori lain dulu.');
                break;
            default:
                flash_set('danger', 'Data belum tersimpan karena terjadi kesalahan pada database.');
        }
    }
    redirect('/admin/kategori.php');
}

$daftar = ambil_semua($koneksi,
    "SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
            COUNT(b.id_barang) AS jenis, COALESCE(SUM(b.stok), 0) AS stok
     FROM kategori k
     LEFT JOIN barang b ON b.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
     ORDER BY k.nama_kategori");

$judul      = 'Kategori';
$menu_aktif = 'kategori';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Kategori mengelompokkan barang. Warna tiap kategori ikut tampil pada daftar barang dan label aset.</p>
    <div class="aksi-bar">
        <button type="button" class="btn" data-modal="modal-kategori" data-judul="Tambah kategori" data-simpan="Tambah kategori">
            <?= ikon('tambah', 18) ?> Tambah kategori
        </button>
    </div>
</div>

<?php if (!$daftar): ?>
    <section class="kartu kosong">
        <strong>Belum ada kategori</strong>
        Buat kategori dulu sebelum menambahkan barang.
    </section>
<?php else: ?>
<div class="grid-kategori">
    <?php foreach ($daftar as $k): ?>
        <article class="label-aset" style="--warna:<?= warna_kategori($k['nama_kategori']) ?>">
            <div class="warna-strip"></div>
            <div class="badan">
                <h3><?= e($k['nama_kategori']) ?></h3>
                <p><?= $k['deskripsi'] ? e($k['deskripsi']) : 'Belum ada deskripsi.' ?></p>
                <div class="angka">
                    <span><b><?= (int)$k['jenis'] ?></b>jenis barang</span>
                    <span><b><?= (int)$k['stok'] ?></b>unit stok</span>
                </div>
            </div>
            <div class="kaki">
                <button type="button" class="btn btn-light btn-sm" data-modal="modal-kategori"
                        data-judul="Ubah kategori" data-simpan="Simpan perubahan"
                        data-isi="<?= data_isi(['id_kategori' => (int)$k['id_kategori'], 'nama_kategori' => $k['nama_kategori'], 'deskripsi' => $k['deskripsi']]) ?>">
                    <?= ikon('ubah', 16) ?> Ubah
                </button>
                <form method="post" action="<?= BASE_URL ?>/admin/kategori.php"
                      data-konfirmasi="Hapus kategori &quot;<?= e($k['nama_kategori']) ?>&quot;? Kategori yang masih punya barang tidak bisa dihapus."
                      data-konfirmasi-ya="Hapus kategori">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_kategori" value="<?= (int)$k['id_kategori'] ?>">
                    <button type="submit" class="btn btn-garis-danger btn-sm"><?= ikon('hapus', 16) ?> Hapus</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<dialog id="modal-kategori" class="modal kecil" aria-labelledby="judul-kategori">
    <form method="post" action="<?= BASE_URL ?>/admin/kategori.php">
        <div class="modal-head">
            <h3 id="judul-kategori" data-judul-target>Tambah kategori</h3>
            <button type="button" class="btn btn-light btn-ikon" data-tutup aria-label="Tutup"><?= ikon('tutup', 18) ?></button>
        </div>
        <div class="modal-body">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_kategori" value="0">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="k-nama">Nama kategori</label>
                    <input type="text" id="k-nama" name="nama_kategori" maxlength="50" required>
                </div>
                <div class="field span-2">
                    <label for="k-desk">Deskripsi</label>
                    <input type="text" id="k-desk" name="deskripsi" maxlength="255" placeholder="Opsional">
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-light" data-tutup>Batal</button>
            <button type="submit" class="btn" data-label-simpan>Tambah kategori</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/partials/footer.php'; ?>