<?php
// auth/logout.php - keluar dari akun (semua role)
require __DIR__ . '/../config/fungsi.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], (bool)$c['secure'], (bool)$c['httponly']);
}
session_destroy();

session_start();
flash_set('success', 'Kamu sudah keluar. Sampai jumpa lagi.');
redirect('/auth/login.php');
