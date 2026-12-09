<?php
// config/helper_peminjam.php - fungsi bersama untuk sisi peminjam (scan, katalog, keranjang, riwayat)

const MAKS_PINJAM = 3; // batas total barang yang boleh dipinjam bersamaan

/** Total barang (jumlah unit) yang sedang menunggu atau dipinjam oleh peminjam. */
function total_barang_aktif(mysqli $db, int $uid): int
{
    return (int)skalar($db, "SELECT COALESCE(SUM(jumlah), 0) FROM peminjaman WHERE id_user = ? AND status IN ('menunggu', 'disetujui')", 'i', [$uid]);
}

/** Total barang di keranjang (disimpan di session: id_barang => jumlah). */
function total_keranjang(): int
{
    $k = $_SESSION['keranjang'] ?? [];
    return is_array($k) ? array_sum(array_map('intval', $k)) : 0;
}

/**
 * Info satu barang beserta jumlah yang benar-benar bisa dipinjam sekarang.
 * Barang yang punya unit (PC-0001 dst) dihitung dari unit yang bebas, barang lain dari stok.
 */
function info_barang(mysqli $db, int $idBarang): ?array
{
    $b = ambil_satu($db,
        "SELECT b.id_barang, b.nama_barang, b.kode_barang, b.stok, b.kondisi, k.nama_kategori,
                (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang) AS jumlah_unit,
                (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang AND x.status = 'tersedia'
                    AND NOT EXISTS (SELECT 1 FROM peminjaman p WHERE p.id_unit = x.id_unit AND p.status IN ('menunggu', 'disetujui'))) AS unit_bebas
         FROM barang b
         INNER JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE b.id_barang = ?", 'i', [$idBarang]);
    if (!$b) {
        return null;
    }
    return hitung_tersedia($b);
}

/** Menambahkan kolom pakai_unit dan tersedia pada baris barang (hasil query info_barang atau katalog). */
function hitung_tersedia(array $b): array
{
    $b['pakai_unit'] = (int)$b['jumlah_unit'] > 0;
    if ($b['pakai_unit']) {
        $b['tersedia'] = (int)$b['unit_bebas'];
    } else {
        $b['tersedia'] = $b['kondisi'] === 'rusak berat' ? 0 : max(0, (int)$b['stok']);
    }
    return $b;
}

/** Unit bebas yang akan dipinjamkan, diurutkan dari kode terkecil. */
function unit_bebas_list(mysqli $db, int $idBarang, int $n): array
{
    $n = max(1, $n);
    return ambil_semua($db,
        "SELECT x.id_unit, x.kode_aset FROM unit_barang x
         WHERE x.id_barang = ? AND x.status = 'tersedia'
           AND NOT EXISTS (SELECT 1 FROM peminjaman p WHERE p.id_unit = x.id_unit AND p.status IN ('menunggu', 'disetujui'))
         ORDER BY x.kode_aset LIMIT $n", 'i', [$idBarang]);
}

/** Mengajukan satu peminjaman lewat sp_ajukan_peminjaman, lalu mengikat unit fisiknya (bila ada). */
function ajukan_pinjam(mysqli $db, int $uid, int $idBarang, int $jumlah, ?int $idUnit, string $tp, string $tk): void
{
    panggil_sp($db, "CALL sp_ajukan_peminjaman($uid, $idBarang, $jumlah, " . kutip($db, $tp) . ', ' . kutip($db, $tk) . ')');
    if ($idUnit !== null) {
        $baru = (int)skalar($db,
            "SELECT COALESCE(MAX(id_peminjaman), 0) FROM peminjaman WHERE id_user = ? AND id_barang = ? AND id_unit IS NULL AND status = 'menunggu'",
            'ii', [$uid, $idBarang]);
        if ($baru > 0) {
            jalankan($db, 'UPDATE peminjaman SET id_unit = ? WHERE id_peminjaman = ?', 'ii', [$idUnit, $baru]);
        }
    }
}

/** Kartu satu peminjaman (dipakai di beranda dan riwayat). */
function kartu_pinjam(array $r): void
{
    $telat = $r['status'] === 'disetujui' && (int)$r['lewat'] > 0;
    $sisa  = -(int)$r['lewat'];
    ?>
    <article class="pinjam-item" style="--warna:<?= warna_kategori($r['nama_kategori']) ?>">
        <div class="kepala">
            <div>
                <h3><?= e($r['nama_barang']) ?></h3>
                <?php if ($r['kode_aset']): ?><span class="kode"><?= e($r['kode_aset']) ?></span><?php endif; ?>
            </div>
            <?= badge_status($r['status']) ?>
        </div>
        <dl>
            <dt>Jumlah</dt><dd><?= (int)$r['jumlah'] ?> unit</dd>
            <dt>Tanggal pinjam</dt><dd><?= e(tanggal($r['tgl_pinjam'])) ?></dd>
            <dt>Harus kembali</dt><dd><?= e(tanggal($r['tgl_kembali_rencana'])) ?></dd>
            <?php if ($r['status'] === 'dikembalikan'): ?>
                <dt>Dikembalikan</dt><dd><?= e(tanggal($r['tgl_kembali'])) ?></dd>
                <?php if ((float)$r['denda'] > 0): ?><dt>Denda</dt><dd><?= e(rupiah($r['denda'])) ?> (<?= (int)$r['hari_terlambat'] ?> hari)</dd><?php endif; ?>
            <?php endif; ?>
        </dl>
        <?php if ($r['status'] === 'menunggu'): ?>
            <div class="catatan dekat">Menunggu persetujuan petugas. Ambil barang setelah disetujui.</div>
        <?php elseif ($telat): ?>
            <div class="catatan telat">Terlambat <?= (int)$r['lewat'] ?> hari. Perkiraan denda <?= e(rupiah((int)$r['lewat'] * (int)$r['jumlah'] * DENDA_PER_HARI)) ?>. Segera kembalikan ke petugas.</div>
        <?php elseif ($r['status'] === 'disetujui' && $sisa <= 1): ?>
            <div class="catatan dekat"><?= $sisa === 0 ? 'Jatuh tempo hari ini.' : 'Jatuh tempo besok.' ?> Kembalikan tepat waktu agar tidak kena denda.</div>
        <?php elseif ($r['status'] === 'ditolak'): ?>
            <div class="catatan tolak">Alasan ditolak: <?= e($r['catatan'] ?: 'Tidak ada keterangan.') ?></div>
        <?php endif; ?>
    </article>
    <?php
}

/** Query dasar daftar peminjaman milik satu peminjam (dipakai beranda dan riwayat). */
function sql_peminjaman_user(): string
{
    return "SELECT p.id_peminjaman, p.status, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.catatan,
                   b.nama_barang, k.nama_kategori, un.kode_aset,
                   g.tgl_kembali, g.hari_terlambat, g.denda,
                   DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS lewat
            FROM peminjaman p
            INNER JOIN barang b ON p.id_barang = b.id_barang
            INNER JOIN kategori k ON b.id_kategori = k.id_kategori
            LEFT JOIN unit_barang un ON p.id_unit = un.id_unit
            LEFT JOIN pengembalian g ON g.id_peminjaman = p.id_peminjaman";
}
