<?php
declare(strict_types=1);

function logo_data_uri(): string
{
    $f = (string)cfg('org.logo_file', '');
    if ($f === '' || !is_file($f)) return '';
    $mime = strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';
    return 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($f));
}

/** QR code sebagai PNG data URI (butuh ekstensi GD, tersedia di hampir semua cPanel). Tidak menyimpan file. */
function qr_data_uri(string $text): string
{
    require_once BASE_PATH . '/lib/qrcode.php';
    foreach (['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2] as $k => $v) if (!defined('QR_ERROR_CORRECT_LEVEL_' . $k)) define('QR_ERROR_CORRECT_LEVEL_' . $k, $v);
    if (!function_exists('imagecreatetruecolor')) return '';
    $qr = QRCode::getMinimumQRCode($text, QR_ERROR_CORRECT_LEVEL_M);
    $n = $qr->getModuleCount();
    $px = 8; $margin = 2;
    $size = ($n + 2 * $margin) * $px;
    $im = imagecreatetruecolor($size, $size);
    $white = imagecolorallocate($im, 255, 255, 255);
    $black = imagecolorallocate($im, 0, 0, 0);
    imagefill($im, 0, 0, $white);
    for ($r = 0; $r < $n; $r++) for ($c = 0; $c < $n; $c++) {
        if ($qr->isDark($r, $c)) imagefilledrectangle($im, ($c + $margin) * $px, ($r + $margin) * $px, ($c + $margin + 1) * $px - 1, ($r + $margin + 1) * $px - 1, $black);
    }
    ob_start();
    imagepng($im);
    $png = ob_get_clean();
    imagedestroy($im);
    return 'data:image/png;base64,' . base64_encode((string)$png);
}

/** Render view PDF dari snapshot, lalu tampilkan langsung di browser (tidak disimpan). */
function pdf_output(string $view, array $data, string $filename): void
{
    $data['logo'] = logo_data_uri();
    ob_start();
    extract($data, EXTR_SKIP);
    require BASE_PATH . '/views/pdf/' . $view . '.php';
    $html = ob_get_clean();

    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, no-store');

    $autoload = BASE_PATH . '/lib/dompdf/autoload.inc.php';
    if (!is_file($autoload)) { // cadangan: tampil sebagai HTML siap cetak
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        return;
    }
    require_once $autoload;
    $opt = new \Dompdf\Options();
    $opt->set('isRemoteEnabled', false);
    $opt->set('chroot', BASE_PATH);
    $opt->set('defaultFont', 'DejaVu Sans');
    $opt->set('tempDir', sys_get_temp_dir());
    $opt->set('fontCache', sys_get_temp_dir());
    $dompdf = new \Dompdf\Dompdf($opt);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => false]);
}
