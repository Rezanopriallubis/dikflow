<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
foreach (['auth', 'dashboard', 'actions', 'public'] as $h) require BASE_PATH . '/src/handlers/' . $h . '.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
session_boot();

$method = $_SERVER['REQUEST_METHOD'];
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = '/' . trim($path, '/');
if ($path === '/index.php') $path = '/';

$routes = [
    ['GET',  '#^/$#',                         'h_dashboard'],
    ['GET',  '#^/login$#',                    'h_login_form'],
    ['POST', '#^/login$#',                    'h_login_post'],
    ['POST', '#^/logout$#',                   'h_logout'],
    ['GET',  '#^/setup$#',                    'h_setup'],
    ['POST', '#^/setup$#',                    'h_setup'],
    ['POST', '#^/sync$#',                     'h_sync'],
    ['GET',  '#^/ojs-check$#',                'h_ojs_check'],
    ['GET',  '#^/m/(\d+)/modal$#',            'h_modal'],
    ['POST', '#^/m/(\d+)/korespondensi$#',    'act_corr'],
    ['POST', '#^/m/(\d+)/invoice$#',          'act_invoice_issue'],
    ['POST', '#^/m/(\d+)/invoice/kirim$#',    'act_invoice_resend'],
    ['POST', '#^/m/(\d+)/pembayaran$#',       'act_payment'],
    ['POST', '#^/m/(\d+)/pembayaran/ubah$#',  'act_payment_edit'],
    ['POST', '#^/m/(\d+)/kwitansi/kirim$#',   'act_receipt_resend'],
    ['POST', '#^/m/(\d+)/loa/kirim$#',        'act_loa_send'],
    ['POST', '#^/m/(\d+)/loa/cabut$#',        'act_loa_revoke'],
    ['GET',  '#^/inv/([a-f0-9]{48})$#',       'h_doc_invoice'],
    ['GET',  '#^/kwt/([a-f0-9]{48})$#',       'h_doc_receipt'],
    ['GET',  '#^/loa/([a-f0-9]{48})$#',       'h_doc_loa'],
    ['GET',  '#^/verifikasi$#',               'h_verify_form'],
    ['GET',  '#^/verifikasi/([A-Za-z0-9-]+)$#', 'h_verify'],
    ['POST', '#^/webhook/resend$#',           'h_webhook_resend'],
];

try {
    foreach ($routes as [$m, $re, $fn]) {
        if ($m === $method && preg_match($re, $path, $mt)) {
            array_shift($mt);
            $args = array_map(fn($v) => ctype_digit($v) ? (int)$v : $v, $mt);
            $fn(...$args);
            exit;
        }
    }
    http_response_code(404);
    render('404', [], 'layout_plain');
} catch (Throwable $e) {
    error_log('[dikflow] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo 'Terjadi kesalahan pada server. Periksa log error di cPanel.';
}
