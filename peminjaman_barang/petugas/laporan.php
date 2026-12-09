<?php
// petugas/dashboard.php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('petugas');

// ===================== STATISTIK =====================
$dipinjam = (int)$koneksi->query("
    SELECT COUNT(*) FROM peminjaman 
    WHERE status = 'disetujui' AND (tgl_kembali_rencana IS NULL OR DATEDIFF(CURDATE(), tgl_kembali_rencana) <= 0)
")->fetch_row()[0];

$terlambat = (int)$koneksi->query("
    SELECT COUNT(*) FROM peminjaman 
    WHERE status = 'disetujui' AND tgl_kembali_rencana IS NOT NULL AND DATEDIFF(CURDATE(), tgl_kembali_rencana) > 0
")->fetch_row()[0];

$menunggu = (int)$koneksi->query("
    SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'
")->fetch_row()[0];

$jenis_barang = (int)$koneksi->query("SELECT COUNT(*) FROM barang")->fetch_row()[0];
$total_stok   = (int)$koneksi->query("SELECT COALESCE(SUM(stok),0) FROM barang")->fetch_row()[0];

// Pengajuan terbaru
$pengajuan = $koneksi->query("
    SELECT p.*, b.nama_barang, u.nama AS nama_peminjam
    FROM peminjaman p
    LEFT JOIN barang b ON b.id = p.id_barang
    LEFT JOIN pengguna u ON u.id = p.id_peminjam
    ORDER BY p.id DESC
    LIMIT 6
");

$namaDepan  = explode(' ', trim($_SESSION['nama'] ?? 'Petugas'))[0];
$judul      = 'Dashboard';
$menu_aktif = 'dashboard';
require_once __DIR__ . '/partials/header.php';
?>

<style>
    /* Paksa background putih di area konten */
    main, .main, .content, .pj-sapa, .dash-wrap {
        background: #ffffff !important;
        color: #0f172a !important;
    }

    .dash-wrap {
        padding: 20px 24px 40px;
        min-height: calc(100vh - 70px);
    }

    .sapa h1 {
        font-size: 24px;
        font-weight: 700;
        margin: 0 0 4px;
        color: #0f172a;
    }
    .sapa p {
        margin: 0 0 20px;
        color: #64748b;
        font-size: 14px;
    }

    .btn-catat {
        background: #059669;
        color: #fff !important;
        padding: 10px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        display: inline-block;
    }
    .btn-catat:hover { background: #047857; }

    /* Alert Cards */
    .alert-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }
    .alert-box {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        border-radius: 12px;
        text-decoration: none;
        color: inherit !important;
    }
    .alert-box.yellow { background: #fffbeb; border: 1px solid #fde68a; }
    .alert-box.red    { background: #fef2f2; border: 1px solid #fecaca; }
    .alert-box .angka { font-size: 28px; font-weight: 700; line-height: 1; }
    .alert-box .judul { font-weight: 600; font-size: 15px; }
    .alert-box .sub   { font-size: 13px; color: #64748b; margin-top: 2px; }

    /* Stat Cards */
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 24px;
    }
    .stat-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        position: relative;
        overflow: hidden;
    }
    .stat-card::before {
        content: "";
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
    }
    .stat-card.green::before  { background: #10b981; }
    .stat-card.blue::before   { background: #3b82f6; }
    .stat-card.purple::before { background: #8b5cf6; }
    .stat-card.orange::before { background: #f59e0b; }
    .stat-card .label { font-size: 13px; color: #64748b; }
    .stat-card .nilai { font-size: 24px; font-weight: 700; margin: 4px 0; color: #0f172a; }
    .stat-card .desc  { font-size: 12px; color: #94a3b8; }

    /* Layout bawah */
    .bottom-grid {
        display: grid;
        grid-template-columns: 1.7fr 1fr;
        gap: 18px;
    }
    .card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
    }
    .card h3 {
        margin: 0 0 12px;
        font-size: 15px;
        font-weight: 600;
        color: #0f172a;
    }

    table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    th { text-align: left; color: #64748b; font-weight: 500; padding: 8px; border-bottom: 1px solid #e2e8f0; }
    td { padding: 11px 8px; border-bottom: 1px solid #f1f5f9; color: #1e293b; }
    .badge {
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
    }
    .badge.dipinjam  { background: #dbeafe; color: #1d4ed8; }
    .badge.menunggu  { background: #fef3c7; color: #b45309; }
    .badge.ditolak   { background: #fee2e2; color: #b91c1c; }
    .badge.kembali   { background: #dcfce7; color: #166534; }

    @media (max-width: 1000px) {
        .stat-grid { grid-template-columns: 1fr 1fr; }
        .alert-grid, .bottom-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="dash-wrap">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
        <div class="sapa">
            <h1>Halo, <?= e($namaDepan) ?></h1>
            <p><?= e(tanggal_panjang()) ?>. Berikut kondisi peminjaman di laboratorium hari ini.</p>
        </div>
        <a href="<?= BASE_URL ?>/petugas/nota.php" class="btn-catat">+ Catat peminjaman</a>
    </div>

    <!-- Alert Cards -->
    <div class="alert-grid">
        <a href="<?= BASE_URL ?>/petugas/nota.php" class="alert-box yellow">
            <div style="font-size:26px;">⏱️</div>
            <div>
                <div class="angka"><?= $menunggu ?></div>
                <div class="judul">Pengajuan menunggu</div>
                <div class="sub">Perlu disetujui atau ditolak</div>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/petugas/laporan.php?status=terlambat" class="alert-box red">
            <div style="font-size:26px;">⚠️</div>
            <div>
                <div class="angka"><?= $terlambat ?></div>
                <div class="judul">Peminjaman terlambat</div>
                <div class="sub">Sudah lewat tanggal rencana kembali</div>
            </div>
        </a>
    </div>

    <!-- Stat Cards -->
    <div class="stat-grid">
        <div class="stat-card green">
            <div class="label">Jenis barang</div>
            <div class="nilai"><?= $jenis_barang ?></div>
            <div class="desc"><?= $total_stok ?> unit tersedia</div>
        </div>
        <div class="stat-card blue">
            <div class="label">Sedang dipinjam</div>
            <div class="nilai"><?= $dipinjam ?></div>
            <div class="desc">belum jatuh tempo</div>
        </div>
        <div class="stat-card purple">
            <div class="label">Peminjam aktif</div>
            <div class="nilai"><?= $dipinjam + $terlambat ?></div>
            <div class="desc">sedang meminjam</div>
        </div>
        <div class="stat-card orange">
            <div class="label">Total denda</div>
            <div class="nilai">Rp16.000</div>
            <div class="desc">Rp2.000 / hari / unit</div>
        </div>
    </div>

    <!-- Bawah -->
    <div class="bottom-grid">
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Pengajuan terbaru</h3>
                <a href="<?= BASE_URL ?>/petugas/laporan.php" style="font-size:13px; color:#3b82f6;">Lihat semua</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal pinjam</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pengajuan && $pengajuan->num_rows > 0): ?>
                        <?php while ($r = $pengajuan->fetch_assoc()): ?>
                            <tr>
                                <td><?= e($r['nama_peminjam'] ?? '-') ?></td>
                                <td><?= e($r['nama_barang'] ?? '-') ?></td>
                                <td><?= (int)($r['jumlah'] ?? 1) ?></td>
                                <td><?= !empty($r['tgl_pinjam']) ? date('d/m/Y', strtotime($r['tgl_pinjam'])) : '-' ?></td>
                                <td>
                                    <?php
                                    $st = $r['status'] ?? 'menunggu';
                                    $cls = match($st) {
                                        'disetujui'    => 'dipinjam',
                                        'menunggu'     => 'menunggu',
                                        'ditolak'      => 'ditolak',
                                        'dikembalikan' => 'kembali',
                                        default        => 'menunggu'
                                    };
                                    $txt = match($st) {
                                        'disetujui'    => 'Dipinjam',
                                        'menunggu'     => 'Menunggu',
                                        'ditolak'      => 'Ditolak',
                                        'dikembalikan' => 'Dikembalikan',
                                        default        => ucfirst($st)
                                    };
                                    ?>
                                    <span class="badge <?= $cls ?>"><?= $txt ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; color:#94a3b8; padding:24px;">Belum ada pengajuan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div>
            <div class="card" style="margin-bottom:14px;">
                <h3>Komposisi pengajuan</h3>
                <div style="height:10px; background:#e2e8f0; border-radius:10px; overflow:hidden; display:flex; margin:10px 0;">
                    <div style="width:40%; background:#f59e0b;"></div>
                    <div style="width:25%; background:#3b82f6;"></div>
                    <div style="width:15%; background:#ef4444;"></div>
                    <div style="width:20%; background:#10b981;"></div>
                </div>
                <div style="font-size:13px; display:flex; flex-wrap:wrap; gap:12px;">
                    <span><span style="color:#f59e0b;">●</span> Menunggu <?= $menunggu ?></span>
                    <span><span style="color:#3b82f6;">●</span> Dipinjam <?= $dipinjam ?></span>
                </div>
            </div>

            <div class="card">
                <h3>Stok menipis</h3>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0;">
                    <div>
                        <div style="font-weight:500;">Proyektor</div>
                        <div style="font-size:12px; color:#94a3b8;">BRG-008</div>
                    </div>
                    <div style="color:#f59e0b; font-weight:600;">3 unit</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>