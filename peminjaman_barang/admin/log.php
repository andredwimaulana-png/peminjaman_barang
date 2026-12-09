<?php
// admin/log.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('admin');

$cari   = trim($_GET['cari'] ?? '');
$fUser  = (int)($_GET['user'] ?? 0);
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$hal    = max(1, (int)($_GET['hal'] ?? 1));
$perHal = 20;

if ($dari !== '' && !tgl_valid($dari)) { $dari = ''; }
if ($sampai !== '' && !tgl_valid($sampai)) { $sampai = ''; }

$where = ['1=1']; $tipe = ''; $par = [];
if ($cari !== '') {
    $where[] = '(l.aktivitas LIKE ? OR l.keterangan LIKE ?)';
    $tipe .= 'ss'; array_push($par, "%$cari%", "%$cari%");
}
if ($fUser > 0) {
    $where[] = 'l.id_user = ?'; $tipe .= 'i'; $par[] = $fUser;
}
if ($dari !== '') {
    $where[] = 'DATE(l.waktu) >= ?'; $tipe .= 's'; $par[] = $dari;
}
if ($sampai !== '') {
    $where[] = 'DATE(l.waktu) <= ?'; $tipe .= 's'; $par[] = $sampai;
}
$sqlWhere = implode(' AND ', $where);

$total  = (int)skalar($koneksi, "SELECT COUNT(*) FROM log_aktivitas l WHERE $sqlWhere", $tipe, $par);
$offset = ($hal - 1) * $perHal;
$daftar = ambil_semua($koneksi,
    "SELECT l.id_log, l.aktivitas, l.keterangan, l.waktu, u.nama_lengkap, u.role
     FROM log_aktivitas l
     LEFT JOIN users u ON l.id_user = u.id_user
     WHERE $sqlWhere
     ORDER BY l.waktu DESC, l.id_log DESC
     LIMIT $perHal OFFSET $offset", $tipe, $par);

$userList = ambil_semua($koneksi, 'SELECT id_user, nama_lengkap FROM users ORDER BY nama_lengkap');

function kelas_log(string $aktivitas): string
{
    $a = strtoupper($aktivitas);
    if (strpos($a, 'PENGAJUAN') !== false) { return 'log-pengajuan'; }
    if (strpos($a, 'DISETUJUI') !== false) { return 'log-disetujui'; }
    if (strpos($a, 'DITOLAK') !== false) { return 'log-ditolak'; }
    if (strpos($a, 'DIKEMBALIKAN') !== false) { return 'log-dikembalikan'; }
    return '';
}

$filterAktif = ($cari !== '' || $fUser > 0 || $dari !== '' || $sampai !== '');
$judul      = 'Log aktivitas';
$menu_aktif = 'log';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Riwayat pengajuan dan perubahan status peminjaman. Log dicatat otomatis oleh trigger database, jadi tidak bisa diubah dari sini.</p>
</div>

<form method="get" class="toolbar">
    <div class="cari">
        <?= ikon('cari', 18) ?>
        <input type="search" name="cari" placeholder="Cari aktivitas atau keterangan" value="<?= e($cari) ?>" aria-label="Cari log">
    </div>
    <select name="user" aria-label="Filter pengguna">
        <option value="0">Semua pengguna</option>
        <?php foreach ($userList as $u): ?>
            <option value="<?= (int)$u['id_user'] ?>" <?= $fUser === (int)$u['id_user'] ? 'selected' : '' ?>><?= e($u['nama_lengkap']) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="dari" value="<?= e($dari) ?>" style="width:auto" aria-label="Dari tanggal" title="Dari tanggal">
    <input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:auto" aria-label="Sampai tanggal" title="Sampai tanggal">
    <button type="submit" class="btn btn-light">Terapkan</button>
    <?php if ($filterAktif): ?>
        <a href="<?= BASE_URL ?>/admin/log.php" class="btn btn-light">Atur ulang</a>
    <?php endif; ?>
</form>

<section class="kartu rapat">
    <?php if (!$daftar): ?>
        <div class="kosong">
            <strong>Tidak ada log</strong>
            <?= $filterAktif ? 'Tidak ada aktivitas yang cocok dengan filter ini.' : 'Log akan muncul setelah ada pengajuan atau perubahan status peminjaman.' ?>
        </div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $l): ?>
                    <tr>
                        <td data-label="Waktu" style="white-space:nowrap"><?= e(waktu_log($l['waktu'])) ?></td>
                        <td data-label="Pengguna">
                            <?php if ($l['nama_lengkap']): ?>
                                <?= e($l['nama_lengkap']) ?><span class="sub"><?= e(ucfirst($l['role'])) ?></span>
                            <?php else: ?>
                                <span class="sub">Sistem</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Aktivitas"><span class="log-aktivitas <?= kelas_log($l['aktivitas']) ?>"><?= e($l['aktivitas']) ?></span></td>
                        <td data-label="Keterangan"><?= e($l['keterangan'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="total-info">Menampilkan <?= count($daftar) ?> dari <?= $total ?> catatan</div>
        <?= paging_html($total, $perHal, $hal, ['cari' => $cari, 'user' => $fUser, 'dari' => $dari, 'sampai' => $sampai]) ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>