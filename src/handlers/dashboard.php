<?php
declare(strict_types=1);

function h_dashboard(): void
{
    require_login();
    $syncMsg = null;
    if (sync_is_stale()) { $r = sync_run('dashboard'); if (!$r['ok']) $syncMsg = $r['message']; }

    $status = $_GET['status'] ?? '';
    $qstr = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = 25;

    $where = ['1=1']; $par = [];
    if (in_array($status, ['diterima', 'invoice_terkirim', 'lunas', 'loa_terkirim', 'dibatalkan'], true)) { $where[] = 'm.status = ?'; $par[] = $status; }
    if ($qstr !== '') {
        $where[] = '(m.title LIKE ? OR m.corr_name LIKE ? OR m.corr_email LIKE ? OR i.invoice_no LIKE ? OR l.loa_no LIKE ?)';
        $like = '%' . $qstr . '%';
        array_push($par, $like, $like, $like, $like, $like);
    }
    $w = implode(' AND ', $where);
    $from = 'FROM manuscripts m JOIN journals j ON j.id = m.journal_id
             LEFT JOIN invoices i ON i.manuscript_id = m.id
             LEFT JOIN payments p ON p.invoice_id = i.id
             LEFT JOIN loas l ON l.manuscript_id = m.id';
    $total = (int)val("SELECT COUNT(*) $from WHERE $w", $par);
    $items = rows("SELECT m.*, j.name AS journal_name, i.invoice_no, i.amount, p.paid_at, l.loa_no, l.status AS loa_status
                   $from WHERE $w ORDER BY m.accepted_at DESC, m.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);

    $counts = [];
    foreach (rows('SELECT status, COUNT(*) c FROM manuscripts GROUP BY status') as $r) $counts[$r['status']] = (int)$r['c'];

    render('dashboard', [
        'items' => $items, 'total' => $total, 'page' => $page, 'per' => $per, 'status' => $status, 'q' => $qstr,
        'counts' => $counts, 'sync' => row('SELECT * FROM sync_state WHERE id = 1'), 'syncMsg' => $syncMsg,
    ]);
}

function h_sync(): void
{
    require_role_admin(); csrf_verify();
    $r = sync_run('manual');
    flash($r['ok'] ? 'ok' : 'err', $r['message']);
    redirect('/');
}

function h_modal(int $id): void
{
    require_login();
    $m = ms_get($id);
    if (!$m) { http_response_code(404); exit('Naskah tidak ditemukan'); }
    $inv = row('SELECT * FROM invoices WHERE manuscript_id = ?', [$id]);
    $pay = $inv ? row('SELECT * FROM payments WHERE invoice_id = ?', [$inv['id']]) : null;
    $loa = row('SELECT * FROM loas WHERE manuscript_id = ?', [$id]);
    $mails = rows('SELECT * FROM email_log WHERE manuscript_id = ? ORDER BY id DESC LIMIT 10', [$id]);
    render('modal', compact('m', 'inv', 'pay', 'loa', 'mails'), '');
}

function h_ojs_check(): void
{
    require_role_admin();
    $data = ['error' => null, 'sum' => null, 'codes' => (array)cfg('ojs.accept_decisions', [])];
    try { $data['sum'] = ojs_decision_summary(); } catch (Throwable $e) { $data['error'] = $e->getMessage(); }
    render('ojs_check', $data);
}
