<?php
require_once __DIR__ . '/../../config/fungsi.php';
require_once __DIR__ . '/../../config/helper_admin.php';
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'petugas'], true)) {
    flash_set('danger', 'Silakan login terlebih dahulu.');
    redirect('/auth/login.php');
}

$judul      = $judul ?? 'Admin';
$menu_aktif = $menu_aktif ?? '';
$role       = $_SESSION['role'] ?? 'admin';

$menunggu = (int)skalar($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'");

$menu = [
    'Utama' => [
        'dashboard'    => ['Dashboard', '/admin/dashboard.php'],
    ],
    'Inventaris' => [
        'barang'       => ['Data barang', '/admin/barang.php'],
        'kategori'     => ['Kategori', '/admin/kategori.php'],
        'unit'         => ['Unit dan barcode', '/admin/unit.php'],
        'cetak'        => ['Cetak label', '/admin/cetak_barcode.php'],
    ],
    'Transaksi' => [
        'peminjaman'   => ['Peminjaman', '/admin/peminjaman.php'],
        'pengembalian' => ['Pengembalian dan denda', '/admin/pengembalian.php'],
        'laporan'      => ['Laporan', '/admin/laporan.php'],
    ],
    'Sistem' => [
        'pengguna'     => ['Pengguna', '/admin/pengguna.php'],
        'log'          => ['Log aktivitas', '/admin/log.php'],
    ],
];
if ($role === 'admin') {
    $menu['Sistem']['backup'] = ['Backup dan restore', '/admin/backup_restore.php'];
}
if ($role === 'petugas') {
    $menu['Transaksi']['scan'] = ['Pindai barcode', '/petugas/scan.php'];
}

$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$labelRole = $role === 'admin' ? 'Admin' : 'Petugas';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c2b3b">
    <title><?= e($judul) ?> - Admin Peminjaman Barang</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/cetak.css?v=1">
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo"><span>RPL</span></div>
            <div class="brand-teks">Peminjaman Barang<small>SMK PGRI 2 Ponorogo</small></div>
        </div>
        <nav aria-label="Menu utama">
            <?php foreach ($menu as $grup => $item): ?>
                <div class="nav-grup">
                    <div class="nav-judul"><?= e($grup) ?></div>
                    <?php foreach ($item as $kunci => [$label, $url]): ?>
                        <a href="<?= BASE_URL . $url ?>" class="<?= $menu_aktif === $kunci ? 'aktif' : '' ?>"
                           <?= $menu_aktif === $kunci ? 'aria-current="page"' : '' ?>>
                            <?= ikon($kunci) ?>
                            <span><?= e($label) ?></span>
                            <?php if ($kunci === 'peminjaman' && $menunggu > 0): ?>
                                <span class="nav-hitung" title="Pengajuan menunggu"><?= $menunggu ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-kaki">Semester Ganjil 2026/2027</div>
    </aside>
    <div class="overlay" data-toggle-sidebar></div>

    <div class="konten">
        <header class="topbar">
            <button type="button" class="btn btn-light btn-ikon btn-menu" data-toggle-sidebar aria-label="Buka menu" aria-controls="sidebar">
                <?= ikon('menu') ?>
            </button>
            <h2><?= e($judul) ?></h2>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= e(inisial($nama_user)) ?></span>
                <span class="user"><?= e($nama_user) ?><small><?= e($labelRole) ?></small></span>
            </div>
            <form method="post" action="<?= BASE_URL ?>/auth/logout.php" class="form-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-light btn-sm"><?= ikon('keluar', 16) ?> Keluar</button>
            </form>
        </header>
        <main>
            <?= flash_tampil() ?>