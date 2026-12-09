<?php
// File ini sudah diganti. Peminjam tidak lagi memakai pemindaian barcode.
require_once __DIR__ . '/../config/fungsi.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
flash_set('warning', 'Fitur pindai barcode untuk peminjam sudah diganti. Silakan pilih barang lewat menu Pinjam.');
redirect('/peminjam/pinjam.php');