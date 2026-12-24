<?php
declare(strict_types=1);

function h_login_form(): void
{
    if (admin()) redirect('/');
    render('login', ['error' => null], 'layout_plain');
}

function h_login_post(): void
{
    csrf_verify();
    if (attempt_login(strtolower(post('email')), (string)($_POST['password'] ?? ''))) redirect('/');
    render('login', ['error' => 'Email atau kata sandi salah, atau terlalu banyak percobaan. Coba lagi nanti.'], 'layout_plain');
}

function h_logout(): void
{
    csrf_verify();
    $_SESSION = [];
    session_destroy();
    redirect('/login');
}

// Pembuatan admin pertama: hanya aktif bila belum ada admin dan kunci setup benar.
function h_setup(): void
{
    if ((int)val('SELECT COUNT(*) FROM admins') > 0) { http_response_code(404); exit('Not found'); }
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $key = (string)($_POST['key'] ?? '');
        $email = strtolower(post('email'));
        $pass = (string)($_POST['password'] ?? '');
        if (!hash_equals((string)cfg('setup_key'), $key)) $err = 'Kunci setup salah.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Email tidak valid.';
        elseif (strlen($pass) < 10) $err = 'Kata sandi minimal 10 karakter.';
        elseif (post('name') === '') $err = 'Nama wajib diisi.';
        else {
            q('INSERT INTO admins (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)',
                [post('name'), $email, password_hash($pass, PASSWORD_DEFAULT), 'admin', now()]);
            flash('ok', 'Admin dibuat. Silakan masuk.');
            redirect('/login');
        }
    }
    render('setup', ['error' => $err], 'layout_plain');
}
