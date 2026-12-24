<?php
declare(strict_types=1);

function h_doc_invoice(string $token): void
{
    $r = preg_match('/^[a-f0-9]{48}$/', $token) ? row('SELECT * FROM invoices WHERE token = ?', [$token]) : null;
    if (!$r) { http_response_code(404); exit('Dokumen tidak ditemukan.'); }
    $s = json_decode_arr($r['snapshot_json']);
    $paid = (bool)row('SELECT id FROM payments WHERE invoice_id = ?', [$r['id']]);
    pdf_output('invoice', ['s' => $s, 'paid' => $paid, 'cancelled' => $r['status'] === 'batal'], 'Invoice-' . str_replace('/', '-', $r['invoice_no']) . '.pdf');
}

function h_doc_receipt(string $token): void
{
    $r = preg_match('/^[a-f0-9]{48}$/', $token) ? row('SELECT * FROM payments WHERE receipt_token = ?', [$token]) : null;
    if (!$r) { http_response_code(404); exit('Dokumen tidak ditemukan.'); }
    pdf_output('receipt', ['s' => json_decode_arr($r['receipt_snapshot_json'])], 'Kwitansi-' . str_replace('/', '-', $r['receipt_no']) . '.pdf');
}

function h_doc_loa(string $token): void
{
    $r = preg_match('/^[a-f0-9]{48}$/', $token) ? row('SELECT * FROM loas WHERE token = ?', [$token]) : null;
    if (!$r) { http_response_code(404); exit('Dokumen tidak ditemukan.'); }
    $s = json_decode_arr($r['snapshot_json']);
    $s['qr'] = qr_data_uri((string)($s['verify_url'] ?? app_url('/verifikasi/' . $r['verify_code'])));
    pdf_output('loa', ['s' => $s, 'revoked' => $r['status'] === 'dicabut'], 'LOA-' . str_replace('/', '-', $r['loa_no']) . '.pdf');
}

function h_verify_form(): void
{
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['kode'] ?? '')));
    if ($code !== '') redirect('/verifikasi/' . $code);
    render('verify', ['state' => 'form', 'loa' => null, 'code' => ''], 'layout_plain');
}

function h_verify(string $raw): void
{
    header('X-Robots-Tag: noindex, nofollow');
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw));
    $bucket = 'verify:' . client_ip();
    if (rate_limited($bucket, 30, 600)) { http_response_code(429); render('verify', ['state' => 'limit', 'loa' => null, 'code' => $code], 'layout_plain'); return; }
    rate_hit($bucket);
    $l = strlen($code) === 16 ? row('SELECT * FROM loas WHERE verify_code = ?', [$code]) : null;
    if (!$l) { http_response_code(404); render('verify', ['state' => 'notfound', 'loa' => null, 'code' => $code], 'layout_plain'); return; }
    $s = json_decode_arr($l['snapshot_json']);
    // Hanya data publik minimal: tanpa email, telepon, atau data tagihan.
    $pub = [
        'loa_no' => $l['loa_no'], 'status' => $l['status'], 'revoked_at' => $l['revoked_at'],
        'title' => $s['manuscript']['title'] ?? '', 'authors' => $s['manuscript']['authors'] ?? [],
        'journal' => $s['journal']['name'] ?? '', 'issued_at' => $s['issued_at'] ?? null, 'accepted_at' => $s['accepted_at'] ?? null,
    ];
    render('verify', ['state' => 'found', 'loa' => $pub, 'code' => $code], 'layout_plain');
}

// Webhook Resend (Svix). Memperbarui status email di email_log.
function h_webhook_resend(): void
{
    $body = file_get_contents('php://input') ?: '';
    $secret = (string)cfg('resend.webhook_secret', '');
    if ($secret === '') { http_response_code(503); exit('webhook belum dikonfigurasi'); }
    $id = $_SERVER['HTTP_SVIX_ID'] ?? ''; $ts = $_SERVER['HTTP_SVIX_TIMESTAMP'] ?? ''; $sigHeader = $_SERVER['HTTP_SVIX_SIGNATURE'] ?? '';
    if ($id === '' || !ctype_digit($ts) || abs(time() - (int)$ts) > 600) { http_response_code(400); exit('bad request'); }
    $key = base64_decode(preg_replace('/^whsec_/', '', $secret), true);
    $expected = base64_encode(hash_hmac('sha256', "$id.$ts.$body", (string)$key, true));
    $ok = false;
    foreach (explode(' ', $sigHeader) as $part) {
        $sig = explode(',', $part, 2)[1] ?? '';
        if ($sig !== '' && hash_equals($expected, $sig)) $ok = true;
    }
    if (!$ok) { http_response_code(401); exit('invalid signature'); }

    $ev = json_decode($body, true) ?: [];
    $map = ['email.sent' => 'dikirim', 'email.delivered' => 'terkirim', 'email.delivery_delayed' => 'tertunda', 'email.bounced' => 'bounce',
            'email.complained' => 'spam', 'email.opened' => 'dibuka', 'email.failed' => 'gagal'];
    $type = $ev['type'] ?? ''; $emailId = $ev['data']['email_id'] ?? '';
    if ($emailId !== '' && isset($map[$type])) {
        // Jangan menurunkan status "dibuka" menjadi "terkirim" bila event datang tidak berurutan.
        $cur = (string)val('SELECT status FROM email_log WHERE resend_id = ?', [$emailId]);
        if (!($cur === 'dibuka' && $map[$type] === 'terkirim')) q('UPDATE email_log SET status = ? WHERE resend_id = ?', [$map[$type], $emailId]);
    }
    http_response_code(200); echo 'ok';
}
