<?php
// petugas/dashboard.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';

cekRole('petugas');

$dipinjam = (int)skalar($koneksi,
    "SELECT COUNT(*) FROM peminjaman
     WHERE status = 'disetujui' AND tgl_kembali_rencana >= CURDATE()");

$belum = (int)skalar($koneksi,
    "SELECT COUNT(*) FROM peminjaman
     WHERE status = 'disetujui' AND tgl_kembali_rencana < CURDATE()");

$perStatus = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'dikembalikan' => 0];
foreach (ambil_semua($koneksi, "SELECT status, COUNT(*) AS n FROM peminjaman GROUP BY status") as $r) {
    $perStatus[$r['status']] = (int)$r['n'];
}
$menunggu       = $perStatus['menunggu'];
$totalPengajuan = array_sum($perStatus);

$jenis_barang   = (int)skalar($koneksi, "SELECT COUNT(*) FROM barang");
$total_unit     = (int)skalar($koneksi, "SELECT COALESCE(SUM(stok), 0) FROM barang");
$peminjam_aktif = (int)skalar($koneksi, "SELECT COUNT(*) FROM users WHERE role = 'peminjam' AND status = 'aktif'");
$total_denda    = (float)skalar($koneksi, "SELECT COALESCE(SUM(denda), 0) FROM pengembalian");

$pengajuan = ambil_semua($koneksi,
    "SELECT p.id_peminjaman, p.jumlah, p.status, p.tgl_pinjam,
            b.nama_barang, u.nama_lengkap AS nama_peminjam
     FROM peminjaman p
     LEFT JOIN barang b ON b.id_barang = p.id_barang
     LEFT JOIN users u ON u.id_user = p.id_user
     ORDER BY p.id_peminjaman DESC
     LIMIT 6");

$menipis = ambil_semua($koneksi,
    "SELECT kode_barang, nama_barang, stok FROM barang
     WHERE stok <= ? ORDER BY stok, nama_barang LIMIT 5", 'i', [STOK_MENIPIS]);

$namaDepan  = explode(' ', trim($_SESSION['nama'] ?? 'Petugas'))[0];
$judul      = 'Dashboard';
$menu_aktif = 'dashboard';
require_once __DIR__ . '/partials/header.php';
?>

<style>
    .dash-wrap { background:#ffffff; padding: 20px 24px; min-height: 100vh; }
    .sapa { margin-bottom: 20px; }
    .sapa h1 { font-size: 24px; font-weight: 700; color:#1e293b; margin:0; }
    .sapa p { color:#64748b; margin:4px 0 0; font-size:14px; }
    .alert-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px; }
    .alert-card { border-radius:12px; padding:16px 20px; display:flex; align-items:center; gap:14px; text-decoration:none; color:inherit; }
    .alert-card.yellow { background:#fefce8; border:1px solid #fde68a; }
    .alert-card.red    { background:#fef2f2; border:1px solid #fecaca; }
    .alert-card .num   { font-size:28px; font-weight:700; }
    .alert-card .title { font-weight:600; }
    .alert-card .sub   { font-size:13px; color:#64748b; }
    .stat-row { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
    .stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px; position:relative; overflow:hidden; }
    .stat-card::before { content:""; position:absolute; left:0; top:0; bottom:0; width:4px; }
    .stat-card.green::before  { background:#10b981; }
    .stat-card.blue::before   { background:#3b82f6; }
    .stat-card.purple::before { background:#8b5cf6; }
    .stat-card.orange::before { background:#f59e0b; }
    .stat-card .label { font-size:13px; color:#64748b; }
    .stat-card .value { font-size:26px; font-weight:700; margin:4px 0; }
    .stat-card .desc  { font-size:12px; color:#94a3b8; }
    .main-grid { display:grid; grid-template-columns:2fr 1fr; gap:20px; }
    .card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 20px; }
    .card h3 { margin:0 0 14px; font-size:15px; font-weight:600; }
    .dash-wrap table { width:100%; border-collapse:collapse; font-size:14px; }
    .dash-wrap th { text-align:left; color:#64748b; font-weight:500; padding:10px 8px; border-bottom:1px solid #e2e8f0; }
    .dash-wrap td { padding:12px 8px; border-bottom:1px solid #f1f5f9; }
    .dash-wrap .badge { padding:4px 10px; border-radius:999px; font-size:12px; font-weight:500; }
    .dash-wrap .badge.dipinjam  { background:#dbeafe; color:#1d4ed8; }
    .dash-wrap .badge.menunggu  { background:#fef3c7; color:#b45309; }
    .dash-wrap .badge.ditolak   { background:#fee2e2; color:#b91c1c; }
    .dash-wrap .badge.kembali   { background:#dcfce7; color:#166534; }
    .btn-catat { background:#059669; color:#fff; padding:10px 16px; border-radius:8px; text-decoration:none; font-weight:500; font-size:14px; }
    .btn-catat:hover { background:#047857; }
    @media (max-width: 900px) {
        .main-grid { grid-template-columns:1fr; }
        .stat-row { grid-template-columns:1fr 1fr; }
    }
    @media (max-width: 600px) {
        .alert-row, .stat-row { grid-template-columns:1fr; }
        .dash-wrap { padding:16px; }
    }
</style>

<div class="dash-wrap">
    <div class="sapa">
        <h1>Halo, <?= e($namaDepan) ?></h1>
        <p><?= e(tanggal_panjang()) ?>. Berikut kondisi peminjaman di laboratorium hari ini.</p>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <div></div>
        <a href="<?= BASE_URL ?>/admin/peminjaman.php?tambah=1" class="btn-catat">+ Catat peminjaman</a>
    </div>

    <div class="alert-row">
        <a href="<?= BASE_URL ?>/admin/peminjaman.php?status=menunggu" class="alert-card yellow">
            <div style="font-size:28px;">⏱️</div>
            <div>
                <div class="num"><?= $menunggu ?></div>
                <div class="title">Pengajuan menunggu</div>
                <div class="sub">Perlu disetujui atau ditolak</div>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/admin/laporan.php?tab=pinjam" class="alert-card red">
            <div style="font-size:28px;">⚠️</div>
            <div>
                <div class="num"><?= $belum ?></div>
                <div class="title">Peminjaman terlambat</div>
                <div class="sub">Sudah lewat tanggal rencana kembali</div>
            </div>
        </a>
    </div>

    <div class="stat-row">
        <div class="stat-card green">
            <div class="label">Jenis barang</div>
            <div class="value"><?= $jenis_barang ?></div>
            <div class="desc"><?= $total_unit ?> unit tersedia di rak</div>
        </div>
        <div class="stat-card blue">
            <div class="label">Sedang dipinjam</div>
            <div class="value"><?= $dipinjam + $belum ?></div>
            <div class="desc">dari <?= $totalPengajuan ?> pengajuan keseluruhan</div>
        </div>
        <div class="stat-card purple">
            <div class="label">Peminjam aktif</div>
            <div class="value"><?= $peminjam_aktif ?></div>
            <div class="desc">akun berstatus aktif</div>
        </div>
        <div class="stat-card orange">
            <div class="label">Total denda</div>
            <div class="value"><?= e(rupiah($total_denda)) ?></div>
            <div class="desc"><?= e(rupiah(DENDA_PER_HARI)) ?> per hari per unit</div>
        </div>
    </div>

    <div class="main-grid">
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Pengajuan terbaru</h3>
                <a href="<?= BASE_URL ?>/admin/peminjaman.php" style="font-size:13px; color:#3b82f6;">Lihat semua</a>
            </div>
            <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr><th>Peminjam</th><th>Barang</th><th>Jumlah</th><th>Tanggal pinjam</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if ($pengajuan): ?>
                        <?php foreach ($pengajuan as $row): ?>
                            <tr>
                                <td><?= e($row['nama_peminjam'] ?? '-') ?></td>
                                <td><?= e($row['nama_barang'] ?? '-') ?></td>
                                <td><?= (int)$row['jumlah'] ?></td>
                                <td><?= e(tanggal($row['tgl_pinjam'])) ?></td>
                                <td>
                                    <?php
                                    $status = $row['status'] ?? 'menunggu';
                                    $class = match ($status) {
                                        'disetujui'    => 'dipinjam',
                                        'menunggu'     => 'menunggu',
                                        'ditolak'      => 'ditolak',
                                        'dikembalikan' => 'kembali',
                                        default        => 'menunggu',
                                    };
                                    $label = match ($status) {
                                        'disetujui'    => 'Dipinjam',
                                        'menunggu'     => 'Menunggu',
                                        'ditolak'      => 'Ditolak',
                                        'dikembalikan' => 'Dikembalikan',
                                        default        => ucfirst($status),
                                    };
                                    ?>
                                    <span class="badge <?= $class ?>"><?= e($label) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; color:#94a3b8; padding:20px;">Belum ada pengajuan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div>
            <div class="card" style="margin-bottom:16px;">
                <h3>Komposisi pengajuan</h3>
                <?php
                $warna = ['menunggu' => '#f59e0b', 'disetujui' => '#3b82f6', 'ditolak' => '#ef4444', 'dikembalikan' => '#10b981'];
                $nama  = ['menunggu' => 'Menunggu', 'disetujui' => 'Dipinjam', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan'];
                ?>
                <div style="height:10px; background:#e2e8f0; border-radius:10px; overflow:hidden; display:flex;">
                    <?php if ($totalPengajuan > 0): foreach ($perStatus as $s => $n): if ($n === 0) { continue; } ?>
                        <div style="width:<?= round($n / $totalPengajuan * 100, 2) ?>%; background:<?= $warna[$s] ?>;"></div>
                    <?php endforeach; endif; ?>
                </div>
                <div style="display:flex; gap:16px; margin-top:12px; font-size:13px; flex-wrap:wrap;">
                    <?php foreach ($perStatus as $s => $n): ?>
                        <span><span style="color:<?= $warna[$s] ?>;">●</span> <?= e($nama[$s]) ?> <?= $n ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h3>Stok menipis</h3>
                <?php if (!$menipis): ?>
                    <div style="font-size:13px; color:#94a3b8;">Semua stok di atas <?= STOK_MENIPIS ?> unit.</div>
                <?php else: foreach ($menipis as $m): ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0;">
                        <div>
                            <div style="font-weight:500;"><?= e($m['nama_barang']) ?></div>
                            <div style="font-size:12px; color:#94a3b8;"><?= e($m['kode_barang']) ?></div>
                        </div>
                        <div style="color:<?= (int)$m['stok'] === 0 ? '#ef4444' : '#f59e0b' ?>; font-weight:600;"><?= (int)$m['stok'] ?> unit</div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>