<?php
// config/helper_cetak.php
// Pembuat barcode Code 128 (set B) berbentuk SVG, tanpa library luar.
// Hasilnya terbaca scanner USB dan pembaca barcode kamera.

function code128_pola(): array
{
    return [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232',
        '2331112', // 106 = stop
    ];
}

/**
 * Menghasilkan SVG barcode Code 128B.
 * Lebar mengikuti CSS (preserveAspectRatio none), jadi atur ukuran lewat CSS.
 */
function barcode128_svg(string $teks, int $tinggi = 40, string $kelas = 'barcode', ?float $modulMm = null, float $tinggiMm = 10.0): string
{
    $pola  = code128_pola();
    $nilai = [104]; // start code B
    $cek   = 104;
    $urut  = 1;
    foreach (str_split($teks) as $ch) {
        $o = ord($ch);
        if ($o < 32 || $o > 126) {
            $o = 63; // karakter di luar ASCII diganti "?"
        }
        $v = $o - 32;
        $nilai[] = $v;
        $cek += $v * $urut;
        $urut++;
    }
    $nilai[] = $cek % 103;
    $nilai[] = 106;

    $x = 10; // zona tenang kiri
    $d = '';
    foreach ($nilai as $v) {
        $bar = true;
        foreach (str_split($pola[$v]) as $w) {
            $w = (int)$w;
            if ($bar) {
                $d .= 'M' . $x . ' 0h' . $w . 'v' . $tinggi . 'h-' . $w . 'z';
            }
            $x += $w;
            $bar = !$bar;
        }
    }
    $lebar = $x + 10; // zona tenang kanan
    // Ukuran fisik: bila $modulMm diisi, lebar satu modul dikunci (mm) lewat style inline
    // supaya garis tidak mengecil mengikuti CSS label. Scanner butuh minimal sekitar 0,33 mm.
    $gaya = '';
    if ($modulMm !== null && $modulMm > 0) {
        $gaya = ' style="width:' . round($lebar * $modulMm, 2) . 'mm;height:' . $tinggiMm . 'mm;max-width:none"';
    }

    return '<svg class="' . htmlspecialchars($kelas, ENT_QUOTES, 'UTF-8') . '" xmlns="http://www.w3.org/2000/svg"'
        . $gaya . ' viewBox="0 0 ' . $lebar . ' ' . $tinggi . '" preserveAspectRatio="none" role="img"'
        . ' aria-label="Barcode ' . htmlspecialchars($teks, ENT_QUOTES, 'UTF-8') . '">'
        . '<path d="' . $d . '" fill="#000" shape-rendering="crispEdges"/></svg>';
}

// Nomor nota, contoh: NP-20261209-0012
function nomor_nota(int $id, ?string $tgl = null): string
{
    $t = $tgl ? strtotime($tgl) : time();
    return 'NP-' . date('Ymd', $t) . '-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

// Status unit barang untuk tampilan
function badge_unit(string $s): string
{
    $kelas = ['tersedia' => 'b-baik', 'dipinjam' => 'b-disetujui', 'rusak' => 'b-ringan', 'hilang' => 'b-berat'];
    return '<span class="badge ' . ($kelas[$s] ?? '') . '">' . htmlspecialchars(ucfirst($s), ENT_QUOTES, 'UTF-8') . '</span>';
}