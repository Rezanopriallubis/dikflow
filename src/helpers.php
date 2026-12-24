<?php
declare(strict_types=1);

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['cfg'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function app_url(string $path = ''): string { return rtrim((string)cfg('app_url'), '/') . '/' . ltrim($path, '/'); }
function now(): string { return date('Y-m-d H:i:s'); }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
function is_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'); }

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : app_url($path)));
    exit;
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flash_pull(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void
{
    $ok = isset($_POST['_csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['_csrf']);
    if (!$ok) { http_response_code(419); exit('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.'); }
}

function post(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }

function render(string $view, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require BASE_PATH . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout === '') { echo $content; return; }
    require BASE_PATH . '/views/' . $layout . '.php';
}

function random_token(int $bytes = 24): string { return bin2hex(random_bytes($bytes)); }

function random_code(int $len = 16): string
{
    $alpha = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I/L agar tidak membingungkan
    $out = '';
    for ($i = 0; $i < $len; $i++) $out .= $alpha[random_int(0, strlen($alpha) - 1)];
    return $out;
}

function code_pretty(string $c): string { return implode('-', str_split($c, 4)); }

function next_number(string $prefix): string
{
    $key = $prefix . '-' . date('Y-m');
    q('INSERT INTO counters (name, value) VALUES (?, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE value = LAST_INSERT_ID(value + 1)', [$key]);
    $n = (int)val('SELECT LAST_INSERT_ID()');
    return sprintf('%s/%s/%04d', $prefix, date('Y/m'), $n);
}

function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function tgl_id(?string $date): string
{
    if (!$date) return '-';
    static $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bln[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function terbilang(int $n): string
{
    $s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    if ($n < 12) return $s[$n];
    if ($n < 20) return terbilang($n - 10) . ' belas';
    if ($n < 100) return terbilang(intdiv($n, 10)) . ' puluh' . ($n % 10 ? ' ' . terbilang($n % 10) : '');
    if ($n < 200) return 'seratus' . ($n - 100 ? ' ' . terbilang($n - 100) : '');
    if ($n < 1000) return terbilang(intdiv($n, 100)) . ' ratus' . ($n % 100 ? ' ' . terbilang($n % 100) : '');
    if ($n < 2000) return 'seribu' . ($n - 1000 ? ' ' . terbilang($n - 1000) : '');
    if ($n < 1000000) return terbilang(intdiv($n, 1000)) . ' ribu' . ($n % 1000 ? ' ' . terbilang($n % 1000) : '');
    if ($n < 1000000000) return terbilang(intdiv($n, 1000000)) . ' juta' . ($n % 1000000 ? ' ' . terbilang($n % 1000000) : '');
    return terbilang(intdiv($n, 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . terbilang($n % 1000000000) : '');
}

function status_label(string $s): string
{
    return [
        'diterima' => 'Diterima', 'invoice_terkirim' => 'Menunggu pembayaran', 'lunas' => 'Lunas',
        'loa_terkirim' => 'LOA terkirim', 'dibatalkan' => 'Dibatalkan',
    ][$s] ?? $s;
}

function valid_drive_url(string $u): bool
{
    if ($u === '') return true;
    $p = parse_url($u);
    if (!$p || ($p['scheme'] ?? '') !== 'https') return false;
    $host = strtolower($p['host'] ?? '');
    return in_array($host, ['drive.google.com', 'docs.google.com'], true);
}

function audit(string $action, string $entity, int $id, array $detail = []): void
{
    q('INSERT INTO audit_log (admin_id, action, entity, entity_id, detail_json, created_at) VALUES (?,?,?,?,?,?)',
        [$_SESSION['admin']['id'] ?? null, $action, $entity, $id, json_encode($detail, JSON_UNESCAPED_UNICODE), now()]);
}

function rate_limited(string $bucket, int $max, int $windowSeconds): bool
{
    q('DELETE FROM rate_limit WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $c = (int)val('SELECT COUNT(*) FROM rate_limit WHERE bucket = ? AND created_at > ?', [$bucket, date('Y-m-d H:i:s', time() - $windowSeconds)]);
    return $c >= $max;
}
function rate_hit(string $bucket): void { q('INSERT INTO rate_limit (bucket, created_at) VALUES (?,?)', [$bucket, now()]); }

function json_decode_arr(?string $j): array { $d = json_decode((string)$j, true); return is_array($d) ? $d : []; }
