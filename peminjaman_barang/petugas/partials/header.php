<?php
// petugas/partials/header.php - kerangka halaman petugas
$judul      = $judul ?? 'Petugas';
$menu_aktif = $menu_aktif ?? '';
$namaUser   = $_SESSION['nama'] ?? 'Petugas';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ea580c">
    <title><?= e($judul) ?> - Petugas</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/peminjam.css?v=2">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/petugas.css?v=1">
</head>
<body class="pj-body pt-body">
<header class="pj-top no-print">
    <div class="pj-top-isi pt-lebar">
        <div class="merek">
            <span class="logo" aria-hidden="true">P</span>
            <div><strong>Petugas Lab RPL</strong><small><?= e($namaUser) ?></small></div>
        </div>
        <nav class="pt-menu" aria-label="Menu petugas">
            <a href="<?= BASE_URL ?>/petugas/dashboard.php" class="<?= $menu_aktif === 'dashboard' ? 'aktif' : '' ?>">Dashboard</a>
            <a href="<?= BASE_URL ?>/petugas/scan.php" class="<?= $menu_aktif === 'scan' ? 'aktif' : '' ?>">Pindai barcode</a>
            <a href="<?= BASE_URL ?>/admin/peminjaman.php" class="<?= $menu_aktif === 'peminjaman' ? 'aktif' : '' ?>">Peminjaman</a>
            <a href="<?= BASE_URL ?>/admin/laporan.php" class="<?= $menu_aktif === 'laporan' ? 'aktif' : '' ?>">Laporan</a>
        </nav>
        <div class="pt-user">
            <span class="pt-nama"><?= e($namaUser) ?></span>
            <form method="post" action="<?= BASE_URL ?>/auth/logout.php" class="form-keluar">
                <?= csrf_field() ?>
                <button type="submit" class="btn-keluar">Keluar</button>
            </form>
        </div>
    </div>
</header>
<div class="toast-area" aria-live="polite"><?= flash_tampil() ?></div>
<main class="pj-main pt-lebar">