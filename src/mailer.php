<?php
declare(strict_types=1);

/** Kirim email lewat API Resend dan catat ke email_log. */
function send_mail(string $type, ?int $manuscriptId, string $to, string $subject, string $html, string $text): array
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Alamat email korespondensi kosong atau tidak valid.'];
    }
    $payload = [
        'from'     => cfg('resend.from'),
        'to'       => [$to],
        'reply_to' => cfg('resend.reply_to'),
        'subject'  => $subject,
        'html'     => $html,
        'text'     => $text,
    ];
    $ch = curl_init((string)cfg('resend.endpoint', 'https://api.resend.com/emails'));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . cfg('resend.api_key'), 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $data = is_string($res) ? json_decode($res, true) : null;
    $ok = $code >= 200 && $code < 300 && !empty($data['id']);
    $error = $ok ? null : substr($err ?: ($data['message'] ?? ('HTTP ' . $code)), 0, 250);

    q('INSERT INTO email_log (manuscript_id, type, to_email, subject, resend_id, status, error, sent_by, sent_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$manuscriptId, $type, $to, mb_substr($subject, 0, 250), $ok ? $data['id'] : null, $ok ? 'dikirim' : 'gagal', $error, $_SESSION['admin']['id'] ?? null, now()]);
    return ['ok' => $ok, 'error' => $error];
}

/** Kerangka email HTML sederhana. $paras: array paragraf (sudah aman/escaped). */
function email_layout(string $heading, array $paras, ?string $btnText = null, ?string $btnUrl = null, array $notes = []): array
{
    $org = e(cfg('org.name'));
    $html = '<div style="font-family:Arial,Helvetica,sans-serif;background:#f4f5f7;padding:24px">'
        . '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:8px;padding:28px;color:#1f2937;line-height:1.55">'
        . '<h2 style="margin:0 0 16px;font-size:20px">' . e($heading) . '</h2>';
    foreach ($paras as $p) $html .= '<p style="margin:0 0 14px">' . $p . '</p>';
    if ($btnText && $btnUrl) {
        $html .= '<p style="margin:22px 0"><a href="' . e($btnUrl) . '" style="background:#1d4ed8;color:#fff;text-decoration:none;padding:11px 20px;border-radius:6px;display:inline-block">' . e($btnText) . '</a></p>'
            . '<p style="margin:0 0 14px;font-size:12px;color:#6b7280">Jika tombol tidak berfungsi, salin tautan ini: <br>' . e($btnUrl) . '</p>';
    }
    foreach ($notes as $n) $html .= '<p style="margin:0 0 10px;font-size:13px;color:#4b5563">' . $n . '</p>';
    $html .= '<hr style="border:none;border-top:1px solid #e5e7eb;margin:20px 0">'
        . '<p style="margin:0;font-size:12px;color:#6b7280">' . $org . '<br>Balas email ini atau hubungi ' . e(cfg('org.email')) . '</p>'
        . '</div></div>';

    $text = $heading . "\n\n";
    foreach ($paras as $p) $text .= trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>'], "\n", $p)))) . "\n\n";
    if ($btnUrl) $text .= ($btnText ?: 'Buka') . ': ' . $btnUrl . "\n\n";
    foreach ($notes as $n) $text .= trim(html_entity_decode(strip_tags($n))) . "\n";
    $text .= "\n" . cfg('org.name') . ' - ' . cfg('org.email');
    return [$html, $text];
}
