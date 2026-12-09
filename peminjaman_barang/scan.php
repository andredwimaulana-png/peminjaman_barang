<?php
// petugas/scan.php - pindai barcode oleh petugas (bukan admin, bukan peminjam)
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../config/helper_admin.php';
require_once __DIR__ . '/../config/helper_cetak.php';
cekRole('petugas');

$petugasId = (int)$_SESSION['user_id'];

/**
 * Cari unit atau barang berdasarkan kode hasil pindai.
 */
function cari_kode(mysqli $db, string $kode): array
{
    $kode = strtoupper(trim($kode));
    if ($kode === '' || strlen($kode) > 30) {
        return ['ok' => false, 'pesan' => 'Kode tidak valid.'];
    }

    // 1) Unit fisik
    $u = ambil_satu($db,
        "SELECT u.id_unit, u.kode_aset, u.status AS status_unit, b.id_barang, b.nama_barang, b.kondisi,
                k.nama_kategori,
                (SELECT COUNT(*) FROM peminjaman p WHERE p.id_unit = u.id_unit AND p.status IN ('menunggu', 'disetujui')) AS aktif
         FROM unit_barang u
         INNER JOIN barang b ON u.id_barang = b.id_barang
         INNER JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE u.kode_aset = ?", 's', [$kode]);
    if ($u) {
        // Info peminjaman aktif (bila ada)
        $pinjam = ambil_satu($db,
            "SELECT p.id_peminjaman, p.status, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                    us.nama_lengkap AS peminjam, us.id_user AS peminjam_id
             FROM peminjaman p INNER JOIN users us ON p.id_user = us.id_user
             WHERE p.id_unit = ? AND p.status IN ('menunggu', 'disetujui')
             ORDER BY p.id_peminjaman DESC LIMIT 1", 'i', [(int)$u['id_unit']]);
        return [
            'ok' => true, 'tipe' => 'unit',
            'id_unit' => (int)$u['id_unit'], 'id_barang' => (int)$u['id_barang'],
            'kode' => $u['kode_aset'], 'nama' => $u['nama_barang'],
            'kategori' => $u['nama_kategori'], 'warna' => warna_kategori($u['nama_kategori']),
            'kondisi' => $u['kondisi'], 'status_unit' => $u['status_unit'],
            'pinjam' => $pinjam,
        ];
    }

    // 2) Barang (barcode/kode_barang)
    $b = ambil_satu($db,
        "SELECT b.id_barang, b.nama_barang, b.kode_barang, b.stok, b.kondisi, k.nama_kategori,
                (SELECT COUNT(*) FROM unit_barang x WHERE x.id_barang = b.id_barang) AS jumlah_unit
         FROM barang b
         INNER JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE b.barcode = ? OR b.kode_barang = ?", 'ss', [$kode, $kode]);
    if ($b) {
        return [
            'ok' => true, 'tipe' => 'barang',
            'id_unit' => null, 'id_barang' => (int)$b['id_barang'],
            'kode' => $b['kode_barang'], 'nama' => $b['nama_barang'],
            'kategori' => $b['nama_kategori'], 'warna' => warna_kategori($b['nama_kategori']),
            'kondisi' => $b['kondisi'], 'stok' => (int)$b['stok'],
            'jumlah_unit' => (int)$b['jumlah_unit'],
        ];
    }

    return ['ok' => false, 'pesan' => 'Kode ' . $kode . ' tidak ditemukan.'];
}

// ---------- AJAX cari ----------
if (($_GET['ajax'] ?? '') === 'cari') {
    header('Content-Type: application/json; charset=utf-8');
    $kode = (string)($_GET['kode'] ?? '');
    $hasil = cari_kode($koneksi, $kode);

    // Data tambahan untuk aksi
    if ($hasil['ok']) {
        $idBarang = (int)$hasil['id_barang'];
        // Peminjaman menunggu untuk barang ini
        $menunggu = ambil_semua($koneksi,
            "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                    u.nama_lengkap AS peminjam
             FROM peminjaman p INNER JOIN users u ON p.id_user = u.id_user
             WHERE p.id_barang = ? AND p.status = 'menunggu'
             ORDER BY p.tgl_pengajuan ASC", 'i', [$idBarang]);
        $hasil['menunggu_list'] = $menunggu;

        // Unit bebas untuk barang ini (jika barang dilacak per unit)
        $hasil['unit_bebas'] = ambil_semua($koneksi,
            "SELECT x.id_unit, x.kode_aset FROM unit_barang x
             WHERE x.id_barang = ? AND x.status = 'tersedia'
               AND NOT EXISTS (SELECT 1 FROM peminjaman p WHERE p.id_unit = x.id_unit AND p.status IN ('menunggu','disetujui'))
             ORDER BY x.kode_aset LIMIT 200", 'i', [$idBarang]);

        // Peminjam aktif untuk dropdown
        $hasil['peminjam_list'] = ambil_semua($koneksi,
            "SELECT id_user, nama_lengkap FROM users WHERE role = 'peminjam' AND status = 'aktif' ORDER BY nama_lengkap");
    }
    echo json_encode($hasil, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- POST aksi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash_set('danger', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('/petugas/scan.php');
    }
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'kembalikan') {
            $idP = (int)($_POST['id_peminjaman'] ?? 0);
            $tgl = $_POST['tgl_kembali'] ?? '';
            $kon = $_POST['kondisi'] ?? 'baik';
            if (!tgl_valid($tgl)) { throw new InvalidArgumentException('Tanggal kembali tidak valid.'); }
            if (!in_array($kon, ['baik', 'rusak ringan', 'rusak berat'], true)) { throw new InvalidArgumentException('Kondisi tidak valid.'); }
            panggil_sp($koneksi, "CALL sp_proses_pengembalian($idP, $petugasId, " . kutip($koneksi, $tgl) . ', ' . kutip($koneksi, $kon) . ')');
            flash_set('success', 'Pengembalian peminjaman #' . $idP . ' berhasil diproses.');
        } elseif ($aksi === 'catat') {
            // Catat peminjaman langsung + setujui
            $idUser = (int)($_POST['id_user'] ?? 0);
            $idBarang = (int)($_POST['id_barang'] ?? 0);
            $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
            $idUnit = (int)($_POST['id_unit'] ?? 0) ?: null;
            $tp = $_POST['tgl_pinjam'] ?? '';
            $tk = $_POST['tgl_kembali_rencana'] ?? '';
            if ($idUser <= 0 || $idBarang <= 0 || !tgl_valid($tp) || !tgl_valid($tk) || $tk < $tp) {
                throw new InvalidArgumentException('Data peminjaman tidak lengkap atau tanggal tidak valid.');
            }
            if ($idUnit !== null) { $jumlah = 1; }
            panggil_sp($koneksi, "CALL sp_ajukan_peminjaman($idUser, $idBarang, $jumlah, " . kutip($koneksi, $tp) . ', ' . kutip($koneksi, $tk) . ')');
            $baru = (int)skalar($koneksi, "SELECT COALESCE(MAX(id_peminjaman), 0) FROM peminjaman WHERE id_user = ? AND id_barang = ? AND id_unit IS NULL AND status = 'menunggu'", 'ii', [$idUser, $idBarang]);
            if ($baru > 0 && $idUnit !== null) {
                jalankan($koneksi, 'UPDATE peminjaman SET id_unit = ? WHERE id_peminjaman = ?', 'ii', [$idUnit, $baru]);
            }
            if ($baru > 0) {
                panggil_sp($koneksi, "CALL sp_setujui_peminjaman($baru, $petugasId)");
                flash_set('success', 'Peminjaman #' . $baru . ' dicatat dan langsung disetujui.');
            } else {
                flash_set('warning', 'Pengajuan tercatat tetapi id peminjaman baru tidak terdeteksi. Periksa halaman peminjaman.');
            }
        } elseif ($aksi === 'tempel_unit') {
            // Tempelkan unit hasil scan ke pengajuan menunggu, lalu setujui
            $idP = (int)($_POST['id_peminjaman'] ?? 0);
            $idUnit = (int)($_POST['id_unit'] ?? 0);
            if ($idP <= 0 || $idUnit <= 0) { throw new InvalidArgumentException('Data tidak lengkap.'); }
            $row = ambil_satu($koneksi, "SELECT status, id_barang FROM peminjaman WHERE id_peminjaman = ?", 'i', [$idP]);
            if (!$row || $row['status'] !== 'menunggu') { throw new InvalidArgumentException('Pengajuan tidak valid atau sudah diproses.'); }
            $unit = ambil_satu($koneksi, "SELECT id_barang, status FROM unit_barang WHERE id_unit = ?", 'i', [$idUnit]);
            if (!$unit || (int)$unit['id_barang'] !== (int)$row['id_barang']) { throw new InvalidArgumentException('Unit bukan milik barang ini.'); }
            if ($unit['status'] !== 'tersedia') { throw new InvalidArgumentException('Unit tidak tersedia.'); }
            jalankan($koneksi, 'UPDATE peminjaman SET id_unit = ? WHERE id_peminjaman = ?', 'ii', [$idUnit, $idP]);
            panggil_sp($koneksi, "CALL sp_setujui_peminjaman($idP, $petugasId)");
            flash_set('success', 'Pengajuan #' . $idP . ' disetujui dan unit ditempelkan.');
        }
    } catch (InvalidArgumentException $ex) {
        flash_set('danger', $ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        if ((int)$ex->getCode() === 1644) { flash_set('danger', $ex->getMessage()); }
        else { flash_set('danger', 'Proses gagal: ' . mb_substr($ex->getMessage(), 0, 160)); }
    }
    redirect('/petugas/scan.php');
}

$judul      = 'Pindai barcode';
$menu_aktif = 'scan';
require_once __DIR__ . '/../admin/partials/header.php';
?>

<div class="halaman-head">
    <p>Pindai label barcode pada unit atau barang. Hasil pindaian menentukan aksi: pengembalian, pencatatan peminjaman baru, atau penempelan unit ke pengajuan siswa.</p>
</div>

<div id="scan-app" data-cek="<?= BASE_URL ?>/petugas/scan.php" data-kode-awal="">
    <section class="kartu">
        <div id="stage" class="scan-stage">
            <video id="video" playsinline muted></video>
        </div>
        <div class="scan-aksi">
            <button type="button" id="btn-kamera" class="btn">Nyalakan kamera</button>
            <label class="btn btn-light" style="cursor:pointer">
                Foto barcode
                <input type="file" id="input-foto" accept="image/*" capture="environment" hidden>
            </label>
            <form id="form-manual" class="manual" autocomplete="off" style="display:flex;gap:8px;flex:1;min-width:200px">
                <input type="text" id="input-kode" maxlength="30" placeholder="Ketik kode, contoh: PC-0007" aria-label="Kode">
                <button type="submit" class="btn btn-light">Cari</button>
            </form>
        </div>
        <div class="scan-status" id="scan-status" role="status" aria-live="polite">Menunggu pindaian...</div>
    </section>

    <section class="kartu" id="hasil" hidden>
        <div class="hasil-kepala">
            <span class="strip" aria-hidden="true"></span>
            <div>
                <h3 data-f="nama"></h3>
                <span class="kode" data-f="kode"></span>
                <div style="color:var(--muted);font-size:14px;margin-top:4px" data-f="kategori"></div>
            </div>
        </div>
        <div class="hasil-pesan err" id="hasil-pesan" hidden></div>
        <div id="area-aksi"></div>
    </section>
</div>

<script src="<?= BASE_URL ?>/assets/js/scan.js?v=4"></script>
<script>
// Skrip tambahan: setelah scan.js menampilkan hasil, kita render aksi berbeda
// sesuai kondisi unit / barang / pengajuan menunggu.
(function () {
    var app = document.getElementById('scan-app');
    if (!app) { return; }
    var hasil = document.getElementById('hasil');
    var areaAksi = document.getElementById('area-aksi');
    var statusEl = document.getElementById('scan-status');

    // Override: intercept respons fetch oleh scan.js tidak mudah, jadi kita panggil ulang.
    // scan.js memanggil app.dataset.cek + '?aksi=cek&kode=...' — kita ubah menjadi ajax=cari.
    app.dataset.cek = app.dataset.cek + '?ajax=cari';

    var _fetch = window.fetch;
    window.fetch = function (url, opts) {
        if (typeof url === 'string' && url.indexOf('?ajax=cari') === -1 && url.indexOf('?aksi=cek') !== -1) {
            url = url.replace('?aksi=cek&kode=', '?ajax=cari&kode=');
        }
        return _fetch.apply(this, arguments);
    };

    // Tangkap saat hasil ditampilkan: scan.js mengisi #hasil; kita render area-aksi.
    var lastKey = '';
    setInterval(function () {
        if (hasil.hidden) { return; }
        var kode = hasil.querySelector('[data-f="kode"]').textContent;
        if (!kode || kode === lastKey) { return; }
        lastKey = kode;
        renderAksi(kode);
    }, 300);

    function renderAksi(kode) {
        areaAksi.innerHTML = '<p style="color:var(--muted)">Memuat aksi...</p>';
        _fetch(app.dataset.cek + '&kode=' + encodeURIComponent(kode), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) { areaAksi.innerHTML = ''; return; }
                var html = '';

                if (d.tipe === 'unit' && d.pinjam && d.pinjam.status === 'disetujui') {
                    // Aksi 1: pengembalian
                    html += '<div class="ringkasan"><div><span>Peminjam</span><b>' + esc(d.pinjam.peminjam) + '</b></div>'
                         + '<div><span>Pinjam</span><b>' + d.pinjam.tgl_pinjam + '</b></div>'
                         + '<div><span>Rencana kembali</span><b>' + d.pinjam.tgl_kembali_rencana + '</b></div></div>';
                    html += '<form method="post" action="" class="form-grid">'
                         + '<?= csrf_field() ?>'
                         + '<input type="hidden" name="aksi" value="kembalikan">'
                         + '<input type="hidden" name="id_peminjaman" value="' + d.pinjam.id_peminjaman + '">'
                         + '<div class="field"><label>Tanggal kembali</label><input type="date" name="tgl_kembali" value="<?= date('Y-m-d') ?>" required></div>'
                         + '<div class="field"><label>Kondisi</label><select name="kondisi">'
                         + '<option value="baik">Baik</option><option value="rusak ringan">Rusak ringan</option><option value="rusak berat">Rusak berat</option>'
                         + '</select></div>'
                         + '<div class="field span-2"><button type="submit" class="btn">Proses pengembalian</button></div>'
                         + '</form>';
                } else if (d.tipe === 'unit' && (!d.pinjam || d.pinjam.status === 'menunggu')) {
                    // Aksi 2/3: tempelkan ke pengajuan menunggu, atau catat baru
                    if (d.menunggu_list && d.menunggu_list.length && d.pinjam && d.pinjam.status === 'menunggu') {
                        html += '<p>Pengajuan menunggu untuk unit ini:</p><ul>';
                        d.menunggu_list.forEach(function (m) {
                            html += '<li>#' + m.id_peminjaman + ' — ' + esc(m.peminjam) + ' (' + m.jumlah + ' unit)</li>';
                        });
                        html += '</ul>';
                        html += '<form method="post" action=""><?= csrf_field() ?>'
                             + '<input type="hidden" name="aksi" value="tempel_unit">'
                             + '<input type="hidden" name="id_unit" value="' + d.id_unit + '">'
                             + '<div class="field"><label>Pilih pengajuan</label><select name="id_peminjaman" required>'
                             + d.menunggu_list.map(function (m) { return '<option value="' + m.id_peminjaman + '">#' + m.id_peminjaman + ' — ' + esc(m.peminjam) + '</option>'; }).join('')
                             + '</select></div>'
                             + '<button type="submit" class="btn">Tempelkan unit dan setujui</button></form>';
                    } else {
                        html += '<p>Unit tersedia. Catat peminjaman baru untuk unit ini:</p>';
                        html += formCatat(d, true);
                    }
                } else if (d.tipe === 'barang') {
                    if (d.jumlah_unit > 0) {
                        html += '<div class="hasil-pesan err">Barang ini dilacak per unit. Pindai kode unitnya (misalnya PC-0007) untuk memproses.</div>';
                    } else {
                        html += '<p>Barang tersedia (stok ' + d.stok + '). Catat peminjaman baru:</p>';
                        html += formCatat(d, false);
                    }
                }
                areaAksi.innerHTML = html;
            })
            .catch(function () {
                areaAksi.innerHTML = '<div class="hasil-pesan err">Tidak bisa memuat aksi.</div>';
            });
    }

    function formCatat(d, unit) {
        var peminjam = d.peminjam_list.map(function (u) { return '<option value="' + u.id_user + '">' + esc(u.nama_lengkap) + '</option>'; }).join('');
        var h = '<form method="post" action="" class="form-grid"><?= csrf_field() ?>'
              + '<input type="hidden" name="aksi" value="catat">'
              + '<input type="hidden" name="id_barang" value="' + d.id_barang + '">'
              + (unit ? '<input type="hidden" name="id_unit" value="' + d.id_unit + '">' : '')
              + '<div class="field span-2"><label>Peminjam</label><select name="id_user" required><option value="">Pilih peminjam</option>' + peminjam + '</select></div>';
        if (!unit) {
            h += '<div class="field"><label>Jumlah</label><input type="number" name="jumlah" min="1" max="' + d.stok + '" value="1" required></div>';
        }
        h += '<div class="field"><label>Tanggal pinjam</label><input type="date" name="tgl_pinjam" value="<?= date('Y-m-d') ?>" required></div>'
           + '<div class="field"><label>Rencana kembali</label><input type="date" name="tgl_kembali_rencana" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required></div>'
           + '<div class="field span-2"><button type="submit" class="btn">Catat dan setujui peminjaman</button></div></form>';
        return h;
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../admin/partials/footer.php'; ?>