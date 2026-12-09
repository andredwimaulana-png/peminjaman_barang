<?php
require __DIR__ . '/config/fungsi.php';

if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    redirect('/admin/dashboard.php');
}
redirect('/auth/login.php');