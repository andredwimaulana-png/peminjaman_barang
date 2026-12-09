<?php
// admin/peminjaman.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'petugas'], true)) {
    flash_set('danger', 'Silakan login terlebih dahulu.');
    redirect('/auth/login.php');
}   
$petugasId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/peminjaman.php');
    }
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'ajukan') {
            $u  = (int)($_POST['id_user'] ?? 0);
            $b  = (int)($_POST['id_barang'] ?? 0);
            $j  = (int)($_POST['jumlah'] ?? 0);
            $tp = $_POST['tgl_pinjam'] ?? '';
            $tk = $_POST['tgl_kembali_rencana'] ?? '';
            $kodeUnit = strtoupper(trim($_POST['kode_unit'] ?? ''));
            $unit = null;
            if ($kodeUnit !== '') {
                $unit = ambil_satu($koneksi, 'SELECT id_unit, id_barang, status FROM unit_barang WHERE kode_aset = ?', 's', [$kodeUnit]);
                if (!$unit) { throw new InvalidArgumentException('Kode unit ' . $kodeUnit . ' tidak ditemukan.'); }
                if ((int)$unit['id_barang'] !== $b) { throw new InvalidArgumentException('Kode unit bukan milik barang yang dipilih.'); }
                $sibuk = skalar($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE id_unit = ? AND status IN ('menunggu', 'disetujui')", 'i', [(int)$unit['id_unit']]);
                if ($unit['status'] !== 'tersedia' || (int)$sibuk > 0) { throw new InvalidArgumentException('Unit ' . $kodeUnit . ' tidak tersedia.'); }
                $j = 1;
            }
            if ($u <= 0 || $b <= 0 || $j <= 0) { throw new InvalidArgumentException('Peminjam, barang, dan jumlah wajib diisi.'); }
            if (!tgl_valid($tp) || !tgl_valid($tk)) { throw new InvalidArgumentException('Format tanggal tidak valid.'); }
            if ($tk < $tp) { throw new InvalidArgumentException('Tanggal kembali tidak boleh sebelum tanggal pinjam.'); }
            panggil_sp($koneksi, "CALL sp_ajukan_peminjaman($u, $b, $j, " . kutip($koneksi, $tp) . ', ' . kutip($koneksi, $tk) . ')');
            if ($unit) {
                $baru = (int)skalar($koneksi, "SELECT COALESCE(MAX(id_peminjaman), 0) FROM peminjaman WHERE id_user = ? AND id_barang = ? AND id_unit IS NULL AND status = 'menunggu'", 'ii', [$u, $b]);
                if ($baru > 0) {
                    jalankan($koneksi, 'UPDATE peminjaman SET id_unit = ? WHERE id_peminjaman = ?', 'ii', [(int)$unit['id_unit'], $baru]);
                }
            }
            flash_set('success', 'Pengajuan peminjaman berhasil dicatat.');

        } elseif ($aksi === 'setujui') {
            $id = (int)($_POST['id_peminjaman'] ?? 0);
            $kodeUnit = strtoupper(trim($_POST['kode_unit'] ?? ''));
            $sebelum = ambil_satu($koneksi, 'SELECT status, id_barang, jumlah FROM peminjaman WHERE id_peminjaman = ?', 'i', [$id]);
            if (!$sebelum || $sebelum['status'] !== 'menunggu') {
                flash_set('warning', 'Peminjaman ini sudah diproses sebelumnya.');
            } else {
                $punyaUnit = (int)skalar($koneksi, 'SELECT COUNT(*) FROM unit_barang WHERE id_barang = ?', 'i', [(int)$sebelum['id_barang']]);
                if ($punyaUnit > 0) {
                    if ($kodeUnit === '') {
                        throw new InvalidArgumentException('Barang ini dilacak per unit. Pilih unit dulu sebelum menyetujui.');
                    }
                    $unit = ambil_satu($koneksi, 'SELECT id_unit, id_barang, status FROM unit_barang WHERE kode_aset = ?', 's', [$kodeUnit]);
                    if (!$unit || (int)$unit['id_barang'] !== (int)$sebelum['id_barang']) {
                        throw new InvalidArgumentException('Kode unit tidak cocok dengan barang peminjaman.');
                    }
                    $sibuk = (int)skalar($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE id_unit = ? AND status IN ('menunggu','disetujui') AND id_peminjaman <> ?", 'ii', [(int)$unit['id_unit'], $id]);
                    if ($unit['status'] !== 'tersedia' || $sibuk > 0) { throw new InvalidArgumentException('Unit ' . $kodeUnit . ' tidak tersedia.'); }
                    jalankan($koneksi, 'UPDATE peminjaman SET id_unit = ? WHERE id_peminjaman = ?', 'ii', [(int)$unit['id_unit'], $id]);
                }
                panggil_sp($koneksi, "CALL sp_setujui_peminjaman($id, $petugasId)");
                $sesudah = skalar($koneksi, 'SELECT status FROM peminjaman WHERE id_peminjaman = ?', 'i', [$id]);
                if ($sesudah === 'disetujui') { flash_set('success', 'Peminjaman #' . $id . ' disetujui.'); }
                else { flash_set('danger', 'Gagal menyetujui: stok tidak mencukupi.'); }
            }

        } elseif ($aksi === 'tolak') {
            $id  = (int)($_POST['id_peminjaman'] ?? 0);
            $cat = trim($_POST['catatan'] ?? '');
            if ($cat === '') { throw new InvalidArgumentException('Alasan penolakan wajib diisi.'); }
            $cat = mb_substr($cat, 0, 255);
            $sebelum = skalar($koneksi, 'SELECT status FROM peminjaman WHERE id_peminjaman = ?', 'i', [$id]);
            if ($sebelum !== 'menunggu') { flash_set('warning', 'Sudah diproses sebelumnya.'); }
            else {
                panggil_sp($koneksi, "CALL sp_tolak_peminjaman($id, $petugasId, " . kutip($koneksi, $cat) . ')');
                flash_set('success', 'Peminjaman #' . $id . ' ditolak.');
            }
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        if ((int)$ex->getCode() === 1644) { flash_set('danger', $ex->getMessage()); }
        elseif (in_array((int)$ex->getCode(), [3819, 4025], true)) { flash_set('danger', 'Data tidak memenuhi aturan.'); }
        else { flash_set('danger', 'Proses belum berhasil.'); }
    }
    redirect('/admin/peminjaman.php' . qs_kembali());
}

$daftarStatus = ['semua', 'menunggu', 'disetujui', 'ditolak', 'dikembalikan'];
$status = $_GET['status'] ?? 'semua';
if (!in_array($status, $daftarStatus, true)) { $status = 'semua'; }
$cari   = trim($_GET['cari'] ?? '');
$hal    = max(1, (int)($_GET['hal'] ?? 1));
$perHal = 12;

$hitung = ['semua' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'dikembalikan' => 0];
foreach (ambil_semua($koneksi, 'SELECT status, COUNT(*) AS n FROM peminjaman GROUP BY status') as $r) {
    $hitung[$r['status']] = (int)$r['n'];
    $hitung['semua'] += (int)$r['n'];
}

$where = ['1=1']; $tipe = ''; $par = [];
if ($status !== 'semua') { $where[] = 'p.status = ?'; $tipe .= 's'; $par[] = $status; }
if ($cari !== '') {
    $where[] = '(u.nama_lengkap LIKE ? OR b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    $tipe .= 'sss'; array_push($par, "%$cari%", "%$cari%", "%$cari%");
}
$sqlWhere = implode(' AND ', $where);

$total = (int)skalar($koneksi,
    "SELECT COUNT(*) FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     WHERE $sqlWhere", $tipe, $par);

$offset = ($hal - 1) * $perHal;
$daftar = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.jumlah, p.status, p.tgl_pinjam, p.tgl_kembali_rencana, p.catatan,
            u.nama_lengkap AS peminjam, b.nama_barang, b.kode_barang, b.stok, p.id_barang,
            un.kode_aset,
            (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = p.id_barang) AS jml_unit,
            pt.nama_lengkap AS petugas,
            DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS lewat
     FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     LEFT JOIN users pt ON p.id_petugas = pt.id_user
     LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
     WHERE $sqlWhere
     ORDER BY FIELD(p.status, 'menunggu', 'disetujui', 'dikembalikan', 'ditolak'), p.tgl_pengajuan DESC, p.id_peminjaman DESC
     LIMIT $perHal OFFSET $offset", $tipe, $par);

$peminjamList = ambil_semua($koneksi, "SELECT id_user, nama_lengkap FROM users WHERE role = 'peminjam' AND status = 'aktif' ORDER BY nama_lengkap");
$barangList   = ambil_semua($koneksi, "SELECT id_barang, kode_barang, nama_barang, stok FROM barang WHERE stok > 0 ORDER BY nama_barang");

$judul      = 'Peminjaman';
$menu_aktif = 'peminjaman';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Setujui atau tolak pengajuan. Barang yang dilacak per unit wajib dipilih unitnya saat menyetujui.</p>
    <div class="aksi-bar">
        <button type="button" class="btn" id="btn-catat" data-modal="modal-ajukan"><?= ikon('tambah', 18) ?> Catat peminjaman</button>
    </div>
</div>

<nav class="tab-status" aria-label="Filter status">
    <?php foreach ($daftarStatus as $s): ?>
        <a href="<?= BASE_URL ?>/admin/peminjaman.php?<?= e(http_build_query(['status' => $s, 'cari' => $cari])) ?>" class="<?= $status === $s ? 'aktif' : '' ?>">
            <?= $s === 'semua' ? 'Semua' : e(label_status($s)) ?> <b><?= $hitung[$s] ?></b>
        </a>
    <?php endforeach; ?>
</nav>

<form method="get" class="toolbar">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="cari"><?= ikon('cari', 18) ?><input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari peminjam, barang, atau kode"></div>
    <button type="submit" class="btn btn-light">Cari</button>
</form>

<section class="kartu rapat">
    <?php if (!$daftar): ?>
        <div class="kosong"><strong>Tidak ada peminjaman</strong>Tidak ada data yang cocok.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead><tr><th>No</th><th>Peminjam</th><th>Barang</th><th class="num">Jumlah</th><th>Periode</th><th>Status</th><th>Petugas</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $p):
                    $telat = $p['status'] === 'disetujui' && (int)$p['lewat'] > 0;
                    $kurang = (int)$p['stok'] < (int)$p['jumlah'];
                ?>
                    <tr>
                        <td data-label="No">#<?= (int)$p['id_peminjaman'] ?></td>
                        <td data-label="Peminjam"><strong><?= e($p['peminjam']) ?></strong></td>
                        <td data-label="Barang">
                            <?= e($p['nama_barang']) ?>
                            <span class="sub"><?= e($p['kode_aset'] ?? $p['kode_barang']) ?></span>
                        </td>
                        <td data-label="Jumlah" class="num"><?= (int)$p['jumlah'] ?></td>
                        <td data-label="Periode"><?= e(tanggal($p['tgl_pinjam'])) ?> s/d <?= e(tanggal($p['tgl_kembali_rencana'])) ?></td>
                        <td data-label="Status">
                            <?= badge_status($p['status']) ?>
                            <?php if ($telat): ?><span class="chip-telat">Terlambat <?= (int)$p['lewat'] ?> hari</span><?php endif; ?>
                            <?php if ($p['status'] === 'ditolak' && $p['catatan']): ?><span class="sub"><?= e($p['catatan']) ?></span><?php endif; ?>
                        </td>
                        <td data-label="Petugas"><?= e($p['petugas'] ?? '-') ?></td>
                        <td class="aksi">
                            <?php if ($p['status'] === 'menunggu'): ?>
                                <button type="button" class="btn btn-ok btn-sm"
                                        data-modal="modal-setujui"
                                        data-isi="<?= data_isi([
                                            'id_peminjaman' => (int)$p['id_peminjaman'],
                                            'info' => '#' . $p['id_peminjaman'] . ' — ' . $p['peminjam'] . ' — ' . $p['nama_barang'],
                                            'jml_unit' => (int)$p['jml_unit'],
                                            'id_barang' => (int)$p['id_barang'],
                                        ]) ?>"
                                        <?= $kurang && (int)$p['jml_unit'] === 0 ? 'disabled' : '' ?>>
                                    <?= ikon('cek', 16) ?> Setujui
                                </button>
                                <button type="button" class="btn btn-garis-danger btn-sm" data-modal="modal-tolak"
                                        data-isi="<?= data_isi(['id_peminjaman' => (int)$p['id_peminjaman'], 'info' => '#' . $p['id_peminjaman'] . ' — ' . $p['peminjam']]) ?>">
                                    <?= ikon('tutup', 16) ?> Tolak
                                </button>
                            <?php elseif ($p['status'] === 'disetujui'): ?>
                                <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/admin/pengembalian.php"><?= ikon('pengembalian', 16) ?> Proses kembali</a>
                                <a class="btn btn-light btn-sm" target="_blank" href="<?= BASE_URL ?>/admin/nota.php?id=<?= (int)$p['id_peminjaman'] ?>"><?= ikon('cetak', 16) ?> Nota</a>
                            <?php elseif ($p['status'] === 'dikembalikan'): ?>
                                <a class="btn btn-light btn-sm" target="_blank" href="<?= BASE_URL ?>/admin/nota.php?id=<?= (int)$p['id_peminjaman'] ?>"><?= ikon('cetak', 16) ?> Nota</a>
                            <?php else: ?><span class="sub">-</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($daftar) ?> dari <?= $total ?> peminjaman</div>
        <?= paging_html($total, $perHal, $hal, ['status' => $status, 'cari' => $cari]) ?>
    <?php endif; ?>
</section>

<dialog id="modal-ajukan" class="modal">
    <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php">
        <div class="modal-head"><h3>Catat peminjaman</h3><button type="button" class="btn btn-light btn-ikon" data-tutup><?= ikon('tutup', 18) ?></button></div>
        <div class="modal-body">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="ajukan">
            <div class="form-grid">
                <div class="field span-2"><label>Peminjam</label>
                    <select name="id_user" required><option value="">Pilih</option>
                    <?php foreach ($peminjamList as $u): ?><option value="<?= (int)$u['id_user'] ?>"><?= e($u['nama_lengkap']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Barang</label>
                    <select name="id_barang" required><option value="">Pilih</option>
                    <?php foreach ($barangList as $b): ?><option value="<?= (int)$b['id_barang'] ?>"><?= e($b['nama_barang']) ?> (stok <?= (int)$b['stok'] ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Jumlah</label><input type="number" name="jumlah" min="1" value="1" required></div>
                <div class="field span-2"><label>Kode unit (opsional)</label><input type="text" name="kode_unit" maxlength="20" placeholder="PC-0007" style="text-transform:uppercase"><span class="bantu">Isi bila barang dilacak per unit. Jumlah jadi 1.</span></div>
                <div class="field"><label>Tanggal pinjam</label><input type="date" name="tgl_pinjam" value="<?= date('Y-m-d') ?>" required></div>
                <div class="field"><label>Rencana kembali</label><input type="date" name="tgl_kembali_rencana" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required></div>
            </div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-light" data-tutup>Batal</button><button type="submit" class="btn">Simpan</button></div>
    </form>
</dialog>

<dialog id="modal-setujui" class="modal kecil">
    <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php">
        <div class="modal-head"><h3>Setujui peminjaman</h3><button type="button" class="btn btn-light btn-ikon" data-tutup><?= ikon('tutup', 18) ?></button></div>
        <div class="modal-body">
            <?= csrf_field() . field_qs() ?>
            <input type="hidden" name="aksi" value="setujui">
            <input type="hidden" name="id_peminjaman" value="0">
            <div class="ringkasan"><div><span>Peminjaman</span><b data-teks="info"></b></div></div>
            <div class="field" id="setujui-unit-wrap">
                <label>Kode unit</label>
                <input type="text" name="kode_unit" maxlength="20" placeholder="Pindai/ketik PC-0007" style="text-transform:uppercase">
                <span class="bantu">Barang ini dilacak per unit. Kode unit wajib diisi.</span>
            </div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-light" data-tutup>Batal</button><button type="submit" class="btn btn-ok">Setujui</button></div>
    </form>
</dialog>

<dialog id="modal-tolak" class="modal kecil">
    <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php">
        <div class="modal-head"><h3>Tolak pengajuan</h3><button type="button" class="btn btn-light btn-ikon" data-tutup><?= ikon('tutup', 18) ?></button></div>
        <div class="modal-body">
            <?= csrf_field() . field_qs() ?>
            <input type="hidden" name="aksi" value="tolak">
            <input type="hidden" name="id_peminjaman" value="0">
            <div class="ringkasan"><div><span>Pengajuan</span><b data-teks="info"></b></div></div>
            <div class="field"><label>Alasan</label><input type="text" name="catatan" maxlength="255" required></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-light" data-tutup>Batal</button><button type="submit" class="btn btn-danger">Tolak</button></div>
    </form>
</dialog>

<script>
window.addEventListener('load', function () {
    if (new URLSearchParams(location.search).get('tambah') === '1') {
        document.getElementById('btn-catat').click();
    }
    // Sembunyikan field unit bila barang tidak punya unit
    document.querySelectorAll('[data-modal="modal-setujui"]').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = {};
            try { d = JSON.parse(b.dataset.isi); } catch (e) {}
            var wrap = document.getElementById('setujui-unit-wrap');
            var input = wrap.querySelector('input[name="kode_unit"]');
            if (d.jml_unit > 0) { wrap.style.display = ''; input.required = true; }
            else { wrap.style.display = 'none'; input.required = false; input.value = ''; }
        });
    });
});
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>