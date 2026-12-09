<?php
// Ubah BASE_URL jika nama folder proyek berbeda
define('BASE_URL', '/peminjaman_barang');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_peminjaman_barang';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal. Pastikan MySQL XAMPP menyala dan database db_peminjaman_barang sudah dibuat.');
}