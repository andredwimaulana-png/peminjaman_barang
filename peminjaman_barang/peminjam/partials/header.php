<?php
// peminjam/partials/header.php - kerangka halaman peminjam (mobile-first)
$judul      = $judul ?? 'Peminjam';
$menu_aktif = $menu_aktif ?? '';
$namaUser   = $_SESSION['nama'] ?? 'Peminjam';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ea580c">
    <title><?= e($judul) ?> - Peminjaman Barang</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/peminjam.css?v=2">
</head>
<body class="pj-body">
<header class="pj-top">
    <div class="pj-top-isi">
        <div class="merek">
            <span class="logo" aria-hidden="true">P</span>
            <div><strong>Peminjaman Barang</strong><small>Lab RPL - SMK PGRI 2 Ponorogo</small></div>
        </div>
        <span class="pengguna" title="<?= e($namaUser) ?>"><?= e(mb_strtoupper(mb_substr($namaUser, 0, 1))) ?></span>
    </div>
</header>
<div class="toast-area" aria-live="polite"><?= flash_tampil() ?></div>
<main class="pj-main">