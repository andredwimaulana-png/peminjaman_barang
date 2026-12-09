<?php
// admin/laporan.php - laporan peminjaman untuk admin dan petugas
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'petugas'], true)) {
    flash_set('danger', 'Silakan login terlebih dahulu.');
    redirect('/auth/login.php');
}
// ---------- Validasi filter ----------
$q      = trim((string)($_GET['q'] ?? ''));
$dari   = trim((string)($_GET['dari'] ?? ''));
$sampai = trim((string)($_GET['sampai'] ?? ''));

$tabMasuk = (string)($_GET['tab'] ?? 'pinjam');
$tabValid = ['pinjam', 'menunggu', 'kembali'];
$tab      = in_array($tabMasuk, $tabValid, true) ? $tabMasuk : 'pinjam';

$hal = ['pinjam' => 1, 'menunggu' => 1, 'kembali' => 1];
foreach ($tabValid as $k) {
    $hal[$k] = max(1, (int)($_GET['hal_' . $k] ?? 1));
}
$perHal = 15;

if ($dari !== '' && !tgl_valid($dari))     { $dari = ''; }
if ($sampai !== '' && !tgl_valid($sampai)) { $sampai = ''; }
if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

// ---------- Query string untuk tab & paginasi ----------
$filterQs = function (array $tambahan = []) use ($q, $dari, $sampai, $hal): string {
    return http_build_query(array_merge([
        'q' => $q, 'dari' => $dari, 'sampai' => $sampai,
        'hal_pinjam' => $hal['pinjam'],
        'hal_menunggu' => $hal['menunggu'],
        'hal_kembali' => $hal['kembali'],
    ], $tambahan));
};

// ---------- Filter dasar (dipakai semua tab) ----------
$whereDasar = ['1=1'];
$tipeDasar  = '';
$parDasar   = [];

if ($q !== '') {
    $whereDasar[] = 'u.nama_lengkap LIKE ?';
    $tipeDasar .= 's';
    $parDasar[] = '%' . $q . '%';
}
if ($dari !== '') {
    $whereDasar[] = 'p.tgl_pinjam >= ?';
    $tipeDasar .= 's';
    $parDasar[] = $dari;
}
if ($sampai !== '') {
    $whereDasar[] = 'p.tgl_pinjam <= ?';
    $tipeDasar .= 's';
    $parDasar[] = $sampai;
}
$sqlDasar = implode(' AND ', $whereDasar);

// ---------- Hitung per tab ----------
$hitung = ['pinjam' => 0, 'menunggu' => 0, 'kembali' => 0];
foreach ([
    'pinjam'   => 'disetujui',
    'menunggu' => 'menunggu',
    'kembali'  => 'dikembalikan',
] as $kunci => $status) {
    $hitung[$kunci] = (int)skalar($koneksi,
        "SELECT COUNT(*) FROM peminjaman p
         INNER JOIN users u ON p.id_user = u.id_user
         WHERE $sqlDasar AND p.status = ?",
        $tipeDasar . 's',
        array_merge($parDasar, [$status]));
}

// ---------- Ambil data sesuai tab ----------
$data   = [];
$total  = $hitung[$tab];
$offset = ($hal[$tab] - 1) * $perHal;

if ($tab === 'pinjam') {
    $data = ambil_semua($koneksi,
        "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                u.nama_lengkap AS peminjam, b.nama_barang, b.kode_barang, un.kode_aset,
                DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS lewat
         FROM peminjaman p
         INNER JOIN users u ON p.id_user = u.id_user
         INNER JOIN barang b ON p.id_barang = b.id_barang
         LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
         WHERE $sqlDasar AND p.status = 'disetujui'
         ORDER BY lewat DESC, p.tgl_kembali_rencana ASC
         LIMIT $perHal OFFSET $offset",
        $tipeDasar, $parDasar);
} elseif ($tab === 'menunggu') {
    $data = ambil_semua($koneksi,
        "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.tgl_pengajuan, p.status,
                u.nama_lengkap AS peminjam, b.nama_barang, b.kode_barang, un.kode_aset
         FROM peminjaman p
         INNER JOIN users u ON p.id_user = u.id_user
         INNER JOIN barang b ON p.id_barang = b.id_barang
         LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
         WHERE $sqlDasar AND p.status = 'menunggu'
         ORDER BY p.tgl_pengajuan ASC
         LIMIT $perHal OFFSET $offset",
        $tipeDasar, $parDasar);
} else { // kembali
    $data = ambil_semua($koneksi,
        "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                u.nama_lengkap AS peminjam, b.nama_barang, b.kode_barang, un.kode_aset,
                g.tgl_kembali, g.hari_terlambat, g.denda
         FROM peminjaman p
         INNER JOIN users u ON p.id_user = u.id_user
         INNER JOIN barang b ON p.id_barang = b.id_barang
         LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
         INNER JOIN pengembalian g ON g.id_peminjaman = p.id_peminjaman
         WHERE $sqlDasar AND p.status = 'dikembalikan'
         ORDER BY g.tgl_kembali DESC, p.id_peminjaman DESC
         LIMIT $perHal OFFSET $offset",
        $tipeDasar, $parDasar);
}

$judul      = 'Laporan peminjaman';
$menu_aktif = 'laporan';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head no-print">
    <p>Rekap peminjaman untuk admin dan petugas. Filter berlaku di ketiga tab dan tetap tersimpan saat berpindah tab maupun halaman.</p>
    <div class="aksi-bar">
        <button type="button" class="btn" onclick="window.print()"><?= ikon('cetak', 18) ?> Cetak laporan</button>
    </div>
</div>

<form method="get" class="toolbar no-print">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="q" placeholder="Cari nama peminjam" value="<?= e($q) ?>" aria-label="Cari nama peminjam">
    </div>
    <label class="field-inline">Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
    <label class="field-inline">Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
    <button type="submit" class="btn btn-light">Terapkan</button>
    <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/laporan.php?tab=<?= e($tab) ?>" class="btn btn-light">Atur ulang</a>
    <?php endif; ?>
</form>

<nav class="tab-status no-print" aria-label="Tab laporan">
    <a href="?<?= e($filterQs(['tab' => 'pinjam', 'hal_pinjam' => 1])) ?>" class="<?= $tab === 'pinjam' ? 'aktif' : '' ?>">
        Sedang dipinjam <b><?= $hitung['pinjam'] ?></b>
    </a>
    <a href="?<?= e($filterQs(['tab' => 'menunggu', 'hal_menunggu' => 1])) ?>" class="<?= $tab === 'menunggu' ? 'aktif' : '' ?>">
        Menunggu <b><?= $hitung['menunggu'] ?></b>
    </a>
    <a href="?<?= e($filterQs(['tab' => 'kembali', 'hal_kembali' => 1])) ?>" class="<?= $tab === 'kembali' ? 'aktif' : '' ?>">
        Sudah dikembalikan <b><?= $hitung['kembali'] ?></b>
    </a>
</nav>

<section class="kartu rapat">
    <div class="cetak-judul" style="display:none">
        <h1>Laporan Peminjaman Barang</h1>
        <p>SMK PGRI 2 Ponorogo — Lab RPL — dicetak <?= e(date('d/m/Y H:i')) ?></p>
        <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
            <p>Filter: <?= $q !== '' ? 'nama mengandung "' . e($q) . '"' : '' ?> <?= $dari !== '' ? 'dari ' . e($dari) : '' ?> <?= $sampai !== '' ? 'sampai ' . e($sampai) : '' ?></p>
        <?php endif; ?>
    </div>
    <?php if (!$data): ?>
        <div class="kosong">
            <strong>Tidak ada data</strong>
            <?= ($q !== '' || $dari !== '' || $sampai !== '') ? 'Tidak ada baris yang cocok dengan filter ini.' : 'Belum ada peminjaman pada tab ini.' ?>
        </div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead>
                <tr>
                    <th>Peminjam</th>
                    <th>Barang</th>
                    <th class="num">Jumlah</th>
                    <?php if ($tab === 'menunggu'): ?>
                        <th>Diajukan</th>
                        <th>Rencana pinjam</th>
                        <th>Rencana kembali</th>
                    <?php elseif ($tab === 'kembali'): ?>
                        <th>Pinjam</th>
                        <th>Dikembalikan</th>
                        <th class="num">Terlambat</th>
                        <th class="num">Denda</th>
                    <?php else: ?>
                        <th>Pinjam</th>
                        <th>Rencana kembali</th>
                        <th>Keterangan</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($data as $r): ?>
                    <tr>
                        <td data-label="Peminjam"><strong><?= e($r['peminjam']) ?></strong></td>
                        <td data-label="Barang">
                            <?= e($r['nama_barang']) ?>
                            <span class="sub"><?= e($r['kode_aset'] ?? $r['kode_barang']) ?></span>
                        </td>
                        <td data-label="Jumlah" class="num"><?= (int)$r['jumlah'] ?></td>
                        <?php if ($tab === 'menunggu'): ?>
                            <td data-label="Diajukan"><?= e(waktu_log($r['tgl_pengajuan'] ?? null)) ?></td>
                            <td data-label="Rencana pinjam"><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                            <td data-label="Rencana kembali"><?= e(tanggal($r['tgl_kembali_rencana'])) ?></td>
                        <?php elseif ($tab === 'kembali'): ?>
                            <td data-label="Pinjam"><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                            <td data-label="Dikembalikan"><?= e(tanggal($r['tgl_kembali'] ?? null)) ?></td>
                            <td data-label="Terlambat" class="num"><?= ((int)($r['hari_terlambat'] ?? 0) > 0) ? (int)$r['hari_terlambat'] . ' hari' : '-' ?></td>
                            <td data-label="Denda" class="num"><?= ((float)($r['denda'] ?? 0) > 0) ? e(rupiah($r['denda'])) : '-' ?></td>
                        <?php else: ?>
                            <td data-label="Pinjam"><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                            <td data-label="Rencana kembali"><?= e(tanggal($r['tgl_kembali_rencana'])) ?></td>
                            <td data-label="Keterangan">
                                <?php if ((int)($r['lewat'] ?? 0) > 0): ?>
                                    <span class="chip-telat">Terlambat <?= (int)$r['lewat'] ?> hari</span>
                                <?php else: ?>
                                    <span class="sub">Tepat waktu</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($data) ?> dari <?= $hitung[$tab] ?> baris</div>
        <?= paging_html($hitung[$tab], $perHal, $hal[$tab], [
            'q' => $q, 'dari' => $dari, 'sampai' => $sampai, 'tab' => $tab,
            'hal_pinjam' => $tab === 'pinjam' ? $hal[$tab] : $hal['pinjam'],
            'hal_menunggu' => $tab === 'menunggu' ? $hal[$tab] : $hal['menunggu'],
            'hal_kembali' => $tab === 'kembali' ? $hal[$tab] : $hal['kembali'],
        ]) ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>