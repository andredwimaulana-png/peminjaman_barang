<?php
// config/helper_admin.php
// Fungsi bantu khusus panel admin. Dimuat setelah fungsi.php.
require_once __DIR__ . '/fungsi.php';

const STOK_MENIPIS = 3;      // batas stok dianggap menipis
const DENDA_PER_HARI = 2000; // hanya untuk informasi tampilan, hitungan asli di fn_hitung_denda

// ---------- Query singkat (prepared statement) ----------
function ambil_semua(mysqli $db, string $sql, string $tipe = '', array $par = []): array
{
    $st = $db->prepare($sql);
    if ($tipe !== '') {
        $st->bind_param($tipe, ...$par);
    }
    $st->execute();
    $hasil = $st->get_result();
    $baris = $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $baris;
}

function ambil_satu(mysqli $db, string $sql, string $tipe = '', array $par = []): ?array
{
    $baris = ambil_semua($db, $sql, $tipe, $par);
    return $baris[0] ?? null;
}

function skalar(mysqli $db, string $sql, string $tipe = '', array $par = [])
{
    $r = ambil_satu($db, $sql, $tipe, $par);
    return $r ? reset($r) : 0;
}

function jalankan(mysqli $db, string $sql, string $tipe = '', array $par = []): int
{
    $st = $db->prepare($sql);
    if ($tipe !== '') {
        $st->bind_param($tipe, ...$par);
    }
    $st->execute();
    $n = $st->affected_rows;
    $st->close();
    return $n;
}

// Memanggil stored procedure dan membuang semua result set yang dikembalikan
function panggil_sp(mysqli $db, string $sql): void
{
    $hasil = $db->query($sql);
    if ($hasil instanceof mysqli_result) {
        $hasil->free();
    }
    while ($db->more_results()) {
        $db->next_result();
        if ($r = $db->store_result()) {
            $r->free();
        }
    }
}

function kutip(mysqli $db, string $s): string
{
    return "'" . $db->real_escape_string($s) . "'";
}

// ---------- Validasi ----------
function tgl_valid(string $s): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

function hash_password_app(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

// ---------- Query string untuk kembali ke halaman yang sama ----------
function field_qs(): string
{
    return '<input type="hidden" name="qs" value="' . e($_SERVER['QUERY_STRING'] ?? '') . '">';
}

function qs_kembali(): string
{
    $qs = preg_replace('/[^A-Za-z0-9_=&%+.\-]/', '', (string)($_POST['qs'] ?? ''));
    return $qs === '' ? '' : '?' . $qs;
}

// ---------- Tampilan ----------
function inisial(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama));
    $a = mb_substr($kata[0] ?? '?', 0, 1);
    $b = isset($kata[1]) ? mb_substr($kata[1], 0, 1) : '';
    return mb_strtoupper($a . $b);
}

function tanggal_panjang(?string $tgl = null): string
{
    $hari  = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = $tgl ? strtotime($tgl) : time();
    return $hari[(int)date('N', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function waktu_log(?string $waktu): string
{
    return $waktu ? date('d/m/Y H:i', strtotime($waktu)) : '-';
}

// Warna label per kategori, mengikuti strip warna pada label aset
function warna_kategori(string $nama): string
{
    $peta = [
        'komputer'   => '#2a62c9',
        'jaringan'   => '#2c8a4b',
        'elektronika' => '#e07b16',
        'presentasi' => '#7a4fc4',
    ];
    $k = strtolower(trim($nama));
    if (isset($peta[$k])) {
        return $peta[$k];
    }
    $cadangan = ['#0f7f7a', '#c2412d', '#a8328f', '#6b7d12', '#3d6a8c'];
    return $cadangan[abs(crc32($k)) % count($cadangan)];
}

function strip_kategori(string $nama): string
{
    return '<span class="strip" style="--warna:' . warna_kategori($nama) . '" aria-hidden="true"></span>';
}

function label_status(string $s): string
{
    $peta = [
        'menunggu'     => 'Menunggu',
        'disetujui'    => 'Dipinjam',
        'ditolak'      => 'Ditolak',
        'dikembalikan' => 'Dikembalikan',
    ];
    return $peta[$s] ?? $s;
}

function badge_status(string $s): string
{
    return '<span class="badge b-' . e($s) . '">' . e(label_status($s)) . '</span>';
}

function badge_kondisi(string $k): string
{
    $kelas = ['baik' => 'b-baik', 'rusak ringan' => 'b-ringan', 'rusak berat' => 'b-berat'];
    return '<span class="badge ' . ($kelas[$k] ?? '') . '">' . e(ucfirst($k)) . '</span>';
}

function badge_stok(int $stok): string
{
    if ($stok <= 0) {
        return '<span class="stok stok-habis">Habis</span>';
    }
    if ($stok <= STOK_MENIPIS) {
        return '<span class="stok stok-tipis">' . $stok . ' unit</span>';
    }
    return '<span class="stok">' . $stok . ' unit</span>';
}

function data_isi(array $baris): string
{
    return e(json_encode($baris, JSON_UNESCAPED_UNICODE));
}

// Paginasi
function paging_html(int $total, int $per, int $hal, array $params = []): string
{
    $jumlah = max(1, (int)ceil($total / $per));
    if ($jumlah <= 1) {
        return '';
    }
    $dasar = basename($_SERVER['PHP_SELF']);
    $link = function (int $h, string $label, string $kelas = '') use ($dasar, $params) {
        $q = http_build_query(array_merge($params, ['hal' => $h]));
        return '<a class="' . $kelas . '" href="' . e($dasar . '?' . $q) . '">' . $label . '</a>';
    };
    $out = '<nav class="paging" aria-label="Halaman">';
    $out .= $hal > 1 ? $link($hal - 1, 'Sebelumnya') : '<span class="mati">Sebelumnya</span>';
    $mulai = max(1, $hal - 2);
    $akhir = min($jumlah, $hal + 2);
    if ($mulai > 1) {
        $out .= $link(1, '1');
        if ($mulai > 2) {
            $out .= '<span class="titik">…</span>';
        }
    }
    for ($i = $mulai; $i <= $akhir; $i++) {
        $out .= $i === $hal ? '<span class="aktif" aria-current="page">' . $i . '</span>' : $link($i, (string)$i);
    }
    if ($akhir < $jumlah) {
        if ($akhir < $jumlah - 1) {
            $out .= '<span class="titik">…</span>';
        }
        $out .= $link($jumlah, (string)$jumlah);
    }
    $out .= $hal < $jumlah ? $link($hal + 1, 'Berikutnya') : '<span class="mati">Berikutnya</span>';
    return $out . '</nav>';
}

function ikon(string $nama, int $ukuran = 20): string
{
    $p = [
        'dashboard'    => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'barang'       => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'kategori'     => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.2"/>',
        'peminjaman'   => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/>',
        'pengembalian' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/>',
        'pengguna'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2 .7 3.5 2.5 3.5 5.5"/>',
        'log'          => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7"/>',
        'tambah'       => '<path d="M12 5v14M5 12h14"/>',
        'ubah'         => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'hapus'        => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'cari'         => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
        'menu'         => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'tutup'        => '<path d="M6 6l12 12M18 6L6 18"/>',
        'cek'          => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'keluar'       => '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
        'jam'          => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'peringatan'   => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
        'uang'         => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.8"/>',
        'info'         => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
        'blokir'       => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        'barcode'      => '<path d="M4 5v14M7 5v14M11 5v14M14 5v14M17 5v14M20 5v14"/>',
        'cetak'        => '<path d="M7 9V3h10v6"/><path d="M7 17H4v-7h16v7h-3"/><path d="M7 14h10v7H7z"/>',
        'unit'         => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'scan'         => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>',
        'beranda'      => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
    ];
    return '<svg class="ikon" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nama] ?? '') . '</svg>';
if (!function_exists('cekRoleAny')) {
    /**
     * Seperti cekRole(), tapi menerima lebih dari satu role.
     * @param string[] $roles
     */
    function cekRoleAny(array $roles)
    {
        $roleSekarang = $_SESSION['role'] ?? '';
        if (empty($_SESSION['user_id']) || !in_array($roleSekarang, $roles, true)) {
            flash_set('danger', 'Silakan login terlebih dahulu.');
            redirect('/auth/login.php');
        }
    }
}
}