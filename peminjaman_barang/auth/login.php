<?php
require __DIR__ . '/../config/fungsi.php';

$tujuanRole = ['admin' => '/admin/dashboard.php', 'petugas' => '/petugas/dashboard.php', 'peminjam' => '/peminjam/dashboard.php'];
if (!empty($_SESSION['user_id']) && isset($tujuanRole[$_SESSION['role'] ?? ''])) {
    redirect($tujuanRole[$_SESSION['role']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Sesi tidak valid, silakan coba lagi.');
        redirect('/auth/login.php');
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        flash_set('danger', 'Username dan password wajib diisi.');
        redirect('/auth/login.php');
    }

    $stmt = $koneksi->prepare(
        'SELECT id_user, nama_lengkap, password, role, status FROM users WHERE username = ? LIMIT 1'
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Password di database memakai SHA2(...,256), jadi dicocokkan dengan hash sha256
    $cocok = $user && hash_equals($user['password'], hash('sha256', $password));

    if (!$cocok) {
        flash_set('danger', 'Username atau password salah.');
        redirect('/auth/login.php');
    }
    if ($user['status'] !== 'aktif') {
        flash_set('danger', 'Akun nonaktif. Hubungi admin.');
        redirect('/auth/login.php');
    }
    if (!isset($tujuanRole[$user['role']])) {
        flash_set('danger', 'Role akun ini belum punya halaman. Hubungi admin.');
        redirect('/auth/login.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id_user'];
    $_SESSION['nama']    = $user['nama_lengkap'];
    $_SESSION['role']    = $user['role'];

    redirect($tujuanRole[$user['role']]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Peminjaman Barang</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <h1>Peminjaman Barang</h1>
        <p class="sub">Laboratorium RPL - Login</p>

        <?= flash_tampil() ?>

        <form method="post" action="">
            <?= csrf_field() ?>
            <label for="username">Username</label>
            <input type="text" id="username" name="username" autofocus required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>
    </div>
</body>
</html>