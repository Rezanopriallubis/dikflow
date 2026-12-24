<?php
declare(strict_types=1);

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('dikflow');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function admin(): ?array { return $_SESSION['admin'] ?? null; }

function require_login(): array
{
    $a = admin();
    if (!$a) { redirect('/login'); }
    return $a;
}

function require_role_admin(): array
{
    $a = require_login();
    if (($a['role'] ?? '') !== 'admin') { http_response_code(403); exit('Akun Anda hanya boleh melihat (viewer).'); }
    return $a;
}

function attempt_login(string $email, string $password): bool
{
    $bucket = 'login:' . client_ip();
    if (rate_limited($bucket, 8, 900)) return false;
    $u = row('SELECT * FROM admins WHERE email = ?', [strtolower($email)]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        rate_hit($bucket);
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['admin'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
    return true;
}
