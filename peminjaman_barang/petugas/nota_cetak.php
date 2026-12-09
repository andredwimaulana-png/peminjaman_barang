<?php
// petugas/nota_cetak.php?id=12&format=a5|struk - nota peminjaman / pengembalian (ada barcode nomor nota dan kode barang)
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_cetak.php';
cekRole('petugas');

$id     = (int)($_GET['id'] ?? 0);
$format = ($_GET['format'] ?? 'a5') === 'struk' ? 'struk' : 'a5';

$n = ambil_satu($koneksi,
    "SELECT p.id_peminjaman, p.jumlah, p.status, p.tgl_pengajuan, p.tgl_pinjam, p.tgl_kembali_rencana, p.catatan,
            u.nama_lengkap AS peminjam, u.username, u.no_telp,
            b.nama_barang, b.kode_barang, k.nama_kategori,
            un.kode_aset,
            pt.nama_lengkap AS petugas,
            g.tgl_kembali, g.hari_terlambat, g.denda, g.kondisi_kembali, pg.nama_lengkap AS petugas_kembali
     FROM peminjaman p
     INNER JOIN users u ON p.id_user = u.id_user
     INNER JOIN barang b ON p.id_barang = b.id_barang
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
     LEFT JOIN users pt ON p.id_petugas = pt.id_user
     LEFT JOIN pengembalian g ON g.id_peminjaman = p.id_peminjaman
     LEFT JOIN users pg ON g.id_petugas = pg.id_user
     WHERE p.id_peminjaman = ?", 'i', [$id]);

if (!$n) {
    flash_set('danger', 'Nota tidak ditemukan.');
    redirect('/petugas/nota.php');
}
if (!in_array($n['status'], ['disetujui', 'dikembalikan'], true)) {
    flash_set('warning', 'Nota hanya bisa dicetak untuk peminjaman yang sudah disetujui atau dikembalikan.');
    redirect('/petugas/nota.php');
}

$kembali = $n['status'] === 'dikembalikan';
$noNota  = nomor_nota((int)$n['id_peminjaman'], $n['tgl_pengajuan']);
$denda   = (float)($n['denda'] ?? 0);
$judulNota = $kembali ? 'NOTA PENGEMBALIAN' : 'NOTA PEMINJAMAN';
$kodeItem = $n['kode_aset'] ?? $n['kode_barang'];
$tautan = BASE_URL . '/petugas/nota_cetak.php?id=' . $id . '&format=';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($noNota) ?> - Nota</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/cetak.css?v=1">
    <style>@page { <?= $format === 'struk' ? 'size: 80mm auto; margin: 3mm;' : 'size: A5 portrait; margin: 10mm;' ?> }</style>
</head>
<body class="nota-body">

<div class="nota-toolbar no-print">
    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/petugas/nota.php">Kembali</a>
    <span class="judul"><?= e($noNota) ?></span>
    <span class="pilih-format" role="group" aria-label="Format kertas">
        <a href="<?= e($tautan) ?>a5" class="<?= $format === 'a5' ? 'aktif' : '' ?>">Kertas A5</a>
        <a href="<?= e($tautan) ?>struk" class="<?= $format === 'struk' ? 'aktif' : '' ?>">Struk 80 mm</a>
    </span>
    <button type="button" class="btn btn-sm" onclick="window.print()"><?= ikon('cetak', 16) ?> Cetak nota</button>
</div>

<article class="nota <?= $format ?>">
    <header class="nota-kop">
        <h1>SMK PGRI 2 PONOROGO</h1>
        <p>Laboratorium Rekayasa Perangkat Lunak</p>
        <p>Jl. Soekarno Hatta, Ponorogo, Telp. 0352 461821</p>
    </header>

    <div class="nota-judul">
        <h2><?= e($judulNota) ?></h2>
        <div class="no"><?= e($noNota) ?></div>
        <span class="nota-status <?= $kembali ? 'kembali' : 'pinjam' ?>"><?= $kembali ? 'SUDAH DIKEMBALIKAN' : 'SEDANG DIPINJAM' ?></span>
    </div>

    <dl class="rincian">
        <dt>Peminjam</dt><dd><?= e($n['peminjam']) ?> (<?= e($n['username']) ?>)</dd>
        <?php if ($n['no_telp']): ?><dt>No. telepon</dt><dd><?= e($n['no_telp']) ?></dd><?php endif; ?>
        <dt>Tanggal pinjam</dt><dd><?= e(tanggal($n['tgl_pinjam'])) ?></dd>
        <dt>Rencana kembali</dt><dd><?= e(tanggal($n['tgl_kembali_rencana'])) ?></dd>
        <dt>Disetujui oleh</dt><dd><?= e($n['petugas'] ?? '-') ?></dd>
    </dl>

    <table class="item">
        <thead><tr><th>Barang</th><th>Kode</th><th class="num">Jml</th></tr></thead>
        <tbody>
            <tr>
                <td><?= e($n['nama_barang']) ?><br><small><?= e($n['nama_kategori']) ?></small></td>
                <td><?= e($n['kode_aset'] ?? $n['kode_barang']) ?></td>
                <td class="num"><?= (int)$n['jumlah'] ?></td>
            </tr>
        </tbody>
    </table>

    <?php if ($kembali): ?>
        <section class="blok">
            <h3>Pengembalian</h3>
            <dl class="rincian" style="margin:0">
                <dt>Tanggal kembali</dt><dd><?= e(tanggal($n['tgl_kembali'])) ?></dd>
                <dt>Kondisi</dt><dd><?= e(ucfirst($n['kondisi_kembali'])) ?></dd>
                <dt>Diterima oleh</dt><dd><?= e($n['petugas_kembali'] ?? '-') ?></dd>
                <dt>Keterlambatan</dt><dd><?= (int)$n['hari_terlambat'] > 0 ? (int)$n['hari_terlambat'] . ' hari' : 'Tepat waktu' ?></dd>
            </dl>
            <?php if ($denda > 0): ?>
                <div class="total-denda">
                    <span>Denda (<?= (int)$n['hari_terlambat'] ?> hari x <?= (int)$n['jumlah'] ?> unit x <?= e(rupiah(DENDA_PER_HARI)) ?>)</span>
                    <span><?= e(rupiah($denda)) ?></span>
                </div>
            <?php else: ?>
                <div class="total-denda"><span>Denda</span><span>Rp0</span></div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <ol class="ketentuan">
            <li>Barang wajib dikembalikan paling lambat pada tanggal rencana kembali.</li>
            <li>Keterlambatan dikenai denda <?= e(rupiah(DENDA_PER_HARI)) ?> per hari per unit.</li>
            <li>Kerusakan atau kehilangan menjadi tanggung jawab peminjam.</li>
        </ol>
    <?php endif; ?>

    <div class="ttd">
        <div><div class="garis"></div>Peminjam<br><small><?= e($n['peminjam']) ?></small></div>
        <div><div class="garis"></div>Petugas<br><small><?= e($kembali ? ($n['petugas_kembali'] ?? '-') : ($n['petugas'] ?? '-')) ?></small></div>
    </div>

    <div class="nota-barcode">
        <?= barcode128_svg($noNota, 40, 'barcode', 0.3, 10) ?>
        <div class="teks">No. nota <?= e($noNota) ?></div>
    </div>
    <div class="nota-barcode">
        <?= barcode128_svg($kodeItem, 40, 'barcode', 0.33, 10) ?>
        <div class="teks">Kode barang <?= e($kodeItem) ?></div>
    </div>
    <p class="cetak-info">Dicetak <?= e(date('d/m/Y H:i')) ?> oleh <?= e($_SESSION['nama'] ?? 'Admin') ?></p>
</article>

</body>
</html>