<?php
// admin/backup_restore.php - HANYA ADMIN
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
cekRole('admin');

// Path mysqldump XAMPP. Ubah bila lokasi XAMPP berbeda.
const MYSQLDUMP_PATH = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'db_peminjaman_barang';

$dirBackup = __DIR__ . '/../backups';
if (!is_dir($dirBackup)) { @mkdir($dirBackup, 0775, true); }

function log_backup(int $uid, string $aksi, string $ket): void
{
    global $koneksi;
    jalankan($koneksi, 'INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES (?, ?, ?)', 'iss', [$uid, $aksi, mb_substr($ket, 0, 5000)]);
}

function nama_file_backup(): string
{
    return 'db_peminjaman_barang_' . date('Ymd_Hi') . '.sql';
}

/**
 * Ekspor murni PHP: struktur, data, view, function, procedure, trigger.
 * Menghasilkan SQL dengan DELIMITER untuk trigger/procedure/function.
 */
function ekspor_php(mysqli $db, string $dbName): string
{
    $out  = "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $out .= "SET time_zone = \"+00:00\";\n";
    $out .= "SET NAMES utf8mb4;\n";
    $out .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    $out .= "CREATE DATABASE IF NOT EXISTS `$dbName` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;\n";
    $out .= "USE `$dbName`;\n\n";

    // Tabel
    $tabel = [];
    $res = $db->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
    while ($r = $res->fetch_row()) { $tabel[] = $r[0]; }
    $res->free();
    foreach ($tabel as $t) {
        $cr = $db->query("SHOW CREATE TABLE `$t`")->fetch_row();
        $out .= "DROP TABLE IF EXISTS `$t`;\n" . $cr[1] . ";\n\n";
        $rows = $db->query("SELECT * FROM `$t`");
        $kolom = $rows->fetch_fields();
        if ($rows->num_rows > 0) {
            $out .= "INSERT INTO `$t` (";
            $nama = array_map(fn($f) => "`{$f->name}`", $kolom);
            $out .= implode(', ', $nama) . ") VALUES\n";
            $bagian = [];
            while ($row = $rows->fetch_assoc()) {
                $vals = array_map(function ($v) use ($db) {
                    if ($v === null) { return 'NULL'; }
                    return "'" . $db->real_escape_string((string)$v) . "'";
                }, $row);
                $bagian[] = '(' . implode(',', $vals) . ')';
            }
            $out .= implode(",\n", $bagian) . ";\n\n";
        }
        $rows->free();
    }

    // View
    $res = $db->query('SHOW FULL TABLES WHERE Table_type = "VIEW"');
    while ($r = $res->fetch_row()) {
        $v = $r[0];
        $out .= "DROP VIEW IF EXISTS `$v`;\n";
        $out .= "SET @s = 'CREATE VIEW `$v` AS ';\n";
        $cr = $db->query("SHOW CREATE VIEW `$v`")->fetch_row();
        $body = $cr[1];
        // Ambil bagian SELECT
        if (preg_match('/\s+AS\s+(.+)$/is', $body, $m)) { $body = $m[1]; }
        $out .= "SET @s = CONCAT(@s, " . "'" . $db->real_escape_string($body) . "');\n";
        $out .= "PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;\n\n";
    }
    $res->free();

    // Function + Procedure
    foreach (['FUNCTION', 'PROCEDURE'] as $jenis) {
        $res = $db->query("SHOW $jenis STATUS WHERE Db = " . "'" . $db->real_escape_string($dbName) . "'");
        while ($r = $res->fetch_assoc()) {
            $nama = $r['Name'];
            $cr = $db->query("SHOW CREATE $jenis `$nama`")->fetch_row();
            $body = $cr[2];
            $out .= "DROP $jenis IF EXISTS `$nama`;\n";
            $out .= "DELIMITER ;;\n$body;;\nDELIMITER ;\n\n";
        }
        $res->free();
    }

    // Trigger
    $res = $db->query('SHOW TRIGGERS');
    while ($r = $res->fetch_assoc()) {
        $cr = $db->query("SHOW CREATE TRIGGER `{$r['Trigger']}`")->fetch_assoc();
        $out .= "DROP TRIGGER IF EXISTS `{$r['Trigger']}`;\n";
        $out .= "DELIMITER ;;\n" . $cr['SQL Original Statement'] . ";;\nDELIMITER ;\n\n";
    }
    $res->free();

    $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $out;
}

/**
 * Parse SQL dengan dukungan DELIMITER (untuk trigger/procedure/function).
 */
function parse_sql_delimiter(string $sql): array
{
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $len = strlen($sql);
    $i = 0;
    $inString = false; $quoteChar = '';

    while ($i < $len) {
        $ch = $sql[$i];

        if ($inString) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) { $buffer .= $sql[++$i]; }
            elseif ($ch === $quoteChar) { $inString = false; }
            $i++;
            continue;
        }

        if ($ch === "'" || $ch === '"' || $ch === '`') { $inString = true; $quoteChar = $ch; $buffer .= $ch; $i++; continue; }

        // Komentar
        if ($ch === '-' && substr($sql, $i, 3) === '-- ') {
            $eol = strpos($sql, "\n", $i);
            if ($eol === false) { break; }
            $i = $eol + 1; continue;
        }
        if ($ch === '#') {
            $eol = strpos($sql, "\n", $i);
            if ($eol === false) { break; }
            $i = $eol + 1; continue;
        }
        if ($ch === '/' && substr($sql, $i, 2) === '/*') {
            $end = strpos($sql, '*/', $i + 2);
            if ($end === false) { break; }
            $i = $end + 2; continue;
        }

        // Cek DELIMITER
        if (strtoupper(substr($sql, $i, 10)) === 'DELIMITER ') {
            $eol = strpos($sql, "\n", $i);
            if ($eol === false) { $eol = $len; }
            $delimiter = trim(substr($sql, $i + 10, $eol - $i - 10));
            $i = $eol + 1;
            continue;
        }

        if (substr($sql, $i, strlen($delimiter)) === $delimiter) {
            $stmt = trim($buffer);
            if ($stmt !== '') { $statements[] = $stmt; }
            $buffer = '';
            $i += strlen($delimiter);
            continue;
        }

        $buffer .= $ch;
        $i++;
    }
    $stmt = trim($buffer);
    if ($stmt !== '') { $statements[] = $stmt; }
    return $statements;
}

// ---------- POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/admin/backup_restore.php');
    }
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'backup') {
        $nama = nama_file_backup();
        $isi  = null;
        // Coba mysqldump
        if (is_file(MYSQLDUMP_PATH)) {
            $cmd = escapeshellarg(MYSQLDUMP_PATH)
                 . ' --host=' . escapeshellarg($dbHost)
                 . ' --user=' . escapeshellarg($dbUser)
                 . ($dbPass !== '' ? ' --password=' . escapeshellarg($dbPass) : '')
                 . ' --routines --triggers --events --single-transaction --default-character-set=utf8mb4 '
                 . escapeshellarg($dbName);
            $proses = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (is_resource($proses)) {
                $isi = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $kode = proc_close($proses);
                if ($kode !== 0) { $isi = null; }
            }
        }
        if ($isi === null || $isi === '') {
            $isi = ekspor_php($koneksi, $dbName);
        }
        file_put_contents($dirBackup . '/' . $nama, $isi);
        log_backup((int)$_SESSION['user_id'], 'BACKUP DATABASE', 'File: ' . $nama . ' (' . strlen($isi) . ' byte)');
        flash_set('success', 'Backup berhasil dibuat: ' . $nama . '. File disimpan di folder /backups dan siap diunduh.');
        redirect('/admin/backup_restore.php');

    } elseif ($aksi === 'unduh') {
        $nama = basename((string)($_POST['file'] ?? ''));
        $path = $dirBackup . '/' . $nama;
        if (!preg_match('/^db_peminjaman_barang_\d{8}_\d{4}\.sql$/', $nama) || !is_file($path)) {
            flash_set('danger', 'File backup tidak ditemukan.');
            redirect('/admin/backup_restore.php');
        }
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $nama . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        log_backup((int)$_SESSION['user_id'], 'UNDUH BACKUP', 'File: ' . $nama);
        exit;

    } elseif ($aksi === 'restore') {
        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            flash_set('danger', 'Unggah file backup dulu.');
            redirect('/admin/backup_restore.php');
        }
        $f = $_FILES['file'];
        if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'sql') {
            flash_set('danger', 'File harus berekstensi .sql');
            redirect('/admin/backup_restore.php');
        }
        if ($f['size'] > 32 * 1024 * 1024) {
            flash_set('danger', 'Ukuran file melebihi 32 MB.');
            redirect('/admin/backup_restore.php');
        }
        // Backup otomatis dulu
        $namaAuto = 'db_peminjaman_barang_' . date('Ymd_Hi') . '_sebelum_restore.sql';
        file_put_contents($dirBackup . '/' . $namaAuto, ekspor_php($koneksi, $dbName));
        log_backup((int)$_SESSION['user_id'], 'BACKUP OTOMATIS', 'Sebelum restore: ' . $namaAuto);

        $sql = file_get_contents($f['tmp_name']);
        $statements = parse_sql_delimiter($sql);
        $berhasil = 0; $gagal = [];
        foreach ($statements as $stmt) {
            if (preg_match('/^\s*(CREATE DATABASE|USE )/i', $stmt)) {
                try { $koneksi->query($stmt); $berhasil++; } catch (Throwable $e) { /* abaikan */ }
                continue;
            }
            try {
                $koneksi->query($stmt);
                $berhasil++;
            } catch (Throwable $e) {
                $gagal[] = mb_substr($e->getMessage(), 0, 200);
            }
        }
        $ringkas = 'Restore: ' . $berhasil . ' pernyataan berhasil, ' . count($gagal) . ' gagal.';
        log_backup((int)$_SESSION['user_id'], 'RESTORE DATABASE', $ringkas . ' File: ' . $f['name']);
        if ($gagal) {
            flash_set('warning', $ringkas . ' Contoh error: ' . $gagal[0]);
        } else {
            flash_set('success', $ringkas . ' Backup otomatis disimpan: ' . $namaAuto);
        }
        redirect('/admin/backup_restore.php');
    }
}

// ---------- Daftar backup ----------
$daftar = [];
foreach (glob($dirBackup . '/db_peminjaman_barang_*.sql') ?: [] as $p) {
    $daftar[] = ['nama' => basename($p), 'ukuran' => filesize($p), 'waktu' => filemtime($p)];
}
usort($daftar, fn($a, $b) => $b['waktu'] <=> $a['waktu']);

$judul      = 'Backup dan restore';
$menu_aktif = 'backup';
require_once __DIR__ . '/partials/header.php';
?>

<div class="halaman-head">
    <p>Backup menyimpan seluruh struktur tabel, data, view, function, procedure, dan trigger. Restore akan menimpa database saat ini, jadi backup otomatis dibuat lebih dulu.</p>
</div>

<div class="dua-kolom">
    <section class="kartu">
        <div class="kartu-head"><h3>Buat backup baru</h3></div>
        <p style="color:var(--muted);margin-bottom:12px">Menggunakan mysqldump bila tersedia di <code><?= e(MYSQLDUMP_PATH) ?></code>. Bila tidak ada, sistem memakai ekspor murni PHP.</p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="backup">
            <button type="submit" class="btn" data-konfirmasi="Buat file backup database sekarang?" data-konfirmasi-ya="Buat backup" data-konfirmasi-kelas="btn-ok">
                <?= ikon('barcode', 18) ?> Backup sekarang
            </button>
        </form>
    </section>

    <section class="kartu">
        <div class="kartu-head"><h3>Restore dari file .sql</h3></div>
        <p style="color:var(--muted);margin-bottom:12px">Unggah file <code>.sql</code> hasil backup (maksimal 32 MB). Seluruh data saat ini akan ditimpa.</p>
        <form method="post" enctype="multipart/form-data"
              data-konfirmasi="Restore akan MENIMPA seluruh data saat ini. Sistem otomatis membuat backup sebelum restore. Lanjutkan?"
              data-konfirmasi-ya="Ya, restore" data-konfirmasi-kelas="btn-danger">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="restore">
            <div class="field">
                <label for="f-file">File backup (.sql)</label>
                <input type="file" id="f-file" name="file" accept=".sql" required>
            </div>
            <button type="submit" class="btn btn-danger" style="margin-top:8px">Restore sekarang</button>
        </form>
    </section>
</div>

<section class="kartu">
    <div class="kartu-head"><h3>Daftar backup tersimpan</h3></div>
    <?php if (!$daftar): ?>
        <div class="kosong"><strong>Belum ada file backup</strong>Klik "Backup sekarang" untuk membuat file pertama.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-resp">
                <thead><tr><th>Nama file</th><th>Waktu</th><th class="num">Ukuran</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $b): ?>
                    <tr>
                        <td data-label="Nama file"><code><?= e($b['nama']) ?></code></td>
                        <td data-label="Waktu"><?= e(date('d/m/Y H:i', $b['waktu'])) ?></td>
                        <td data-label="Ukuran" class="num"><?= e(number_format($b['ukuran'] / 1024, 1, ',', '.')) ?> KB</td>
                        <td class="aksi">
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="unduh">
                                <input type="hidden" name="file" value="<?= e($b['nama']) ?>">
                                <button type="submit" class="btn btn-light btn-sm"><?= ikon('cetak', 16) ?> Unduh</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>