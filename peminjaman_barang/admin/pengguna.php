<?php
// admin/pengguna.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('admin');

$diriId     = (int)$_SESSION['user_id'];
$roleList   = ['admin', 'petugas', 'peminjam'];
$statusList = ['aktif', 'nonaktif'];

// ---------- Proses POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/pengguna.php');
    }
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'simpan') {
            $id       = (int)($_POST['id_user'] ?? 0);
            $nama     = trim($_POST['nama_lengkap'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $role     = $_POST['role'] ?? 'peminjam';
            $status   = $_POST['status'] ?? 'aktif';
            $telp     = trim($_POST['no_telp'] ?? '');
            $telp     = $telp === '' ? null : $telp;

            if ($nama === '' || mb_strlen($nama) > 100) {
                throw new InvalidArgumentException('Nama lengkap wajib diisi dan maksimal 100 karakter.');
            }
            if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
                throw new InvalidArgumentException('Username 3 sampai 50 karakter, hanya huruf, angka, titik, dan garis bawah.');
            }
            if (!in_array($role, $roleList, true) || !in_array($status, $statusList, true)) {
                throw new InvalidArgumentException('Peran atau status tidak valid.');
            }
            if ($telp !== null && !preg_match('/^[0-9+\-\s]{6,15}$/', $telp)) {
                throw new InvalidArgumentException('Nomor telepon hanya boleh berisi angka, spasi, plus, atau strip (6 sampai 15 karakter).');
            }
            if ($id === $diriId) {
                // Admin tidak boleh menurunkan atau menonaktifkan akunnya sendiri
                $role = 'admin';
                $status = 'aktif';
            }

            if ($id > 0) {
                if ($password !== '') {
                    if (strlen($password) < 6) {
                        throw new InvalidArgumentException('Kata sandi baru minimal 6 karakter.');
                    }
                    jalankan($koneksi,
                        'UPDATE users SET nama_lengkap = ?, username = ?, password = ?, role = ?, status = ?, no_telp = ? WHERE id_user = ?',
                        'ssssssi', [$nama, $username, hash_password_app($password), $role, $status, $telp, $id]);
                } else {
                    jalankan($koneksi,
                        'UPDATE users SET nama_lengkap = ?, username = ?, role = ?, status = ?, no_telp = ? WHERE id_user = ?',
                        'sssssi', [$nama, $username, $role, $status, $telp, $id]);
                }
                flash_set('success', 'Data pengguna berhasil diperbarui.');
            } else {
                if (strlen($password) < 6) {
                    throw new InvalidArgumentException('Kata sandi wajib diisi, minimal 6 karakter.');
                }
                jalankan($koneksi,
                    'INSERT INTO users (nama_lengkap, username, password, role, status, no_telp) VALUES (?, ?, ?, ?, ?, ?)',
                    'ssssss', [$nama, $username, hash_password_app($password), $role, $status, $telp]);
                flash_set('success', 'Pengguna "' . $nama . '" berhasil ditambahkan.');
            }

        } elseif ($aksi === 'status') {
            $id = (int)($_POST['id_user'] ?? 0);
            if ($id === $diriId) {
                throw new InvalidArgumentException('Akun yang sedang kamu pakai tidak bisa dinonaktifkan.');
            }
            jalankan($koneksi, "UPDATE users SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id_user = ?", 'i', [$id]);
            flash_set('success', 'Status pengguna berhasil diubah.');

        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id_user'] ?? 0);
            if ($id === $diriId) {
                throw new InvalidArgumentException('Akun yang sedang kamu pakai tidak bisa dihapus.');
            }
            jalankan($koneksi, 'DELETE FROM users WHERE id_user = ?', 'i', [$id]);
            flash_set('success', 'Pengguna berhasil dihapus.');
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        switch ((int)$ex->getCode()) {
            case 1062:
                flash_set('danger', 'Username sudah dipakai pengguna lain. Pilih username yang berbeda.');
                break;
            case 1451:
                flash_set('danger', 'Pengguna tidak bisa dihapus karena sudah punya riwayat peminjaman. Nonaktifkan akunnya saja.');
                break;
            default:
                flash_set('danger', 'Data belum tersimpan karena terjadi kesalahan pada database.');
        }
    }
    redirect('/admin/pengguna.php' . qs_kembali());
}

// ---------- Data ----------
$fRole  = $_GET['role'] ?? 'semua';
if ($fRole !== 'semua' && !in_array($fRole, $roleList, true)) {
    $fRole = 'semua';
}
$cari   = trim($_GET['cari'] ?? '');
$hal    = max(1, (int)($_GET['hal'] ?? 1));
$perHal = 12;

$hitung = ['semua' => 0, 'admin' => 0, 'petugas' => 0, 'peminjam' => 0];
foreach (ambil_semua($koneksi, 'SELECT role, COUNT(*) AS n FROM users GROUP BY role') as $r) {
    $hitung[$r['role']] = (int)$r['n'];
    $hitung['semua'] += (int)$r['n'];
}

$where = ['1=1']; $tipe = ''; $par = [];
if ($fRole !== 'semua') {
    $where[] = 'u.role = ?'; $tipe .= 's'; $par[] = $fRole;
}
if ($cari !== '') {
    $where[] = '(u.nama_lengkap LIKE ? OR u.username LIKE ?)';
    $tipe .= 'ss'; array_push($par, "%$cari%", "%$cari%");
}
$sqlWhere = implode(' AND ', $where);

$total  = (int)skalar($koneksi, "SELECT COUNT(*) FROM users u WHERE $sqlWhere", $tipe, $par);
$offset = ($hal - 1) * $perHal;
$daftar = ambil_semua($koneksi,
    "SELECT u.id_user, u.nama_lengkap, u.username, u.role, u.no_telp, u.status, u.created_at
     FROM users u
     WHERE $sqlWhere
     ORDER BY FIELD(u.role, 'admin', 'petugas', 'peminjam'), u.nama_lengkap
     LIMIT $perHal OFFSET $offset", $tipe, $par);

$judul      = 'Pengguna';
$menu_aktif = 'pengguna';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Kelola akun admin, petugas, dan peminjam. Akun yang punya riwayat peminjaman cukup dinonaktifkan, tidak perlu dihapus.</p>
    <div class="aksi-bar">
        <button type="button" class="btn" data-modal="modal-user" data-judul="Tambah pengguna" data-simpan="Tambah pengguna">
            <?= ikon('tambah', 18) ?> Tambah pengguna
        </button>
    </div>
</div>

<nav class="tab-status" aria-label="Filter peran">
    <?php foreach (['semua' => 'Semua', 'admin' => 'Admin', 'petugas' => 'Petugas', 'peminjam' => 'Peminjam'] as $k => $label): ?>
        <a href="<?= BASE_URL ?>/admin/pengguna.php?<?= e(http_build_query(['role' => $k, 'cari' => $cari])) ?>" class="<?= $fRole === $k ? 'aktif' : '' ?>">
            <?= e($label) ?> <b><?= $hitung[$k] ?></b>
        </a>
    <?php endforeach; ?>
</nav>

<form method="get" class="toolbar">
    <input type="hidden" name="role" value="<?= e($fRole) ?>">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="cari" placeholder="Cari nama atau username" value="<?= e($cari) ?>" aria-label="Cari pengguna">
    </div>
    <button type="submit" class="btn btn-light">Cari</button>
    <?php if ($cari !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/pengguna.php?role=<?= e($fRole) ?>" class="btn btn-light">Atur ulang</a>
    <?php endif; ?>
</form>

<section class="kartu rapat">
    <?php if (!$daftar): ?>
        <div class="kosong"><strong>Pengguna tidak ditemukan</strong>Coba kata kunci atau peran yang lain.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead>
                    <tr><th>Pengguna</th><th>Username</th><th>Peran</th><th>No. telepon</th><th>Status</th><th>Terdaftar</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $u): $diri = (int)$u['id_user'] === $diriId; ?>
                    <tr>
                        <td data-label="Pengguna">
                            <div class="sel-nama">
                                <span class="avatar" aria-hidden="true"><?= e(inisial($u['nama_lengkap'])) ?></span>
                                <strong><?= e($u['nama_lengkap']) ?><?= $diri ? ' (kamu)' : '' ?></strong>
                            </div>
                        </td>
                        <td data-label="Username"><span class="kode"><?= e($u['username']) ?></span></td>
                        <td data-label="Peran"><span class="badge b-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                        <td data-label="No. telepon"><?= e($u['no_telp'] ?? '-') ?></td>
                        <td data-label="Status"><span class="badge b-<?= e($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                        <td data-label="Terdaftar"><?= e(tanggal($u['created_at'])) ?></td>
                        <td class="aksi">
                            <button type="button" class="btn btn-light btn-sm" data-modal="modal-user"
                                    data-judul="Ubah pengguna" data-simpan="Simpan perubahan"
                                    data-isi="<?= data_isi([
                                        'id_user' => (int)$u['id_user'], 'nama_lengkap' => $u['nama_lengkap'],
                                        'username' => $u['username'], 'role' => $u['role'],
                                        'status' => $u['status'], 'no_telp' => $u['no_telp'],
                                    ]) ?>"><?= ikon('ubah', 16) ?> Ubah</button>
                            <?php if (!$diri): ?>
                                <form method="post" action="<?= BASE_URL ?>/admin/pengguna.php"
                                      data-konfirmasi="<?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= e($u['nama_lengkap']) ?>?"
                                      data-konfirmasi-ya="<?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                      data-konfirmasi-kelas="<?= $u['status'] === 'aktif' ? 'btn-danger' : 'btn-ok' ?>">
                                    <?= csrf_field() . field_qs() ?>
                                    <input type="hidden" name="aksi" value="status">
                                    <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                                    <button type="submit" class="btn btn-light btn-sm"><?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>/admin/pengguna.php"
                                      data-konfirmasi="Hapus akun <?= e($u['nama_lengkap']) ?> secara permanen? Akun yang punya riwayat peminjaman tidak bisa dihapus."
                                      data-konfirmasi-ya="Hapus akun">
                                    <?= csrf_field() . field_qs() ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                                    <button type="submit" class="btn btn-garis-danger btn-sm btn-ikon" aria-label="Hapus <?= e($u['nama_lengkap']) ?>"><?= ikon('hapus', 16) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($daftar) ?> dari <?= $total ?> pengguna</div>
        <?= paging_html($total, $perHal, $hal, ['role' => $fRole, 'cari' => $cari]) ?>
    <?php endif; ?>
</section>

<dialog id="modal-user" class="modal" aria-labelledby="judul-user">
    <form method="post" action="<?= BASE_URL ?>/admin/pengguna.php" autocomplete="off">
        <div class="modal-head">
            <h3 id="judul-user" data-judul-target>Tambah pengguna</h3>
            <button type="button" class="btn btn-light btn-ikon" data-tutup aria-label="Tutup"><?= ikon('tutup', 18) ?></button>
        </div>
        <div class="modal-body">
            <?= csrf_field() . field_qs() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_user" value="0">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="u-nama">Nama lengkap</label>
                    <input type="text" id="u-nama" name="nama_lengkap" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="u-user">Username</label>
                    <input type="text" id="u-user" name="username" maxlength="50" required autocomplete="off">
                </div>
                <div class="field">
                    <label for="u-pass">Kata sandi</label>
                    <input type="password" id="u-pass" name="password" minlength="6" autocomplete="new-password">
                    <span class="bantu">Kosongkan saat mengubah jika tidak ingin mengganti.</span>
                </div>
                <div class="field">
                    <label for="u-role">Peran</label>
                    <select id="u-role" name="role">
                        <option value="peminjam">Peminjam</option>
                        <option value="petugas">Petugas</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="field">
                    <label for="u-status">Status</label>
                    <select id="u-status" name="status">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div class="field span-2">
                    <label for="u-telp">No. telepon</label>
                    <input type="text" id="u-telp" name="no_telp" maxlength="15" placeholder="Opsional, contoh: 081234567890">
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-light" data-tutup>Batal</button>
            <button type="submit" class="btn" data-label-simpan>Tambah pengguna</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/partials/footer.php'; ?>