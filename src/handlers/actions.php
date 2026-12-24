<?php
declare(strict_types=1);

function ms_get(int $id): ?array
{
    return row('SELECT m.*, j.name AS journal_name, j.issn AS journal_issn, j.loa_prefix FROM manuscripts m JOIN journals j ON j.id = m.journal_id WHERE m.id = ?', [$id]);
}

function ms_authors(array $m): array
{
    return array_values(array_filter(array_map(fn($a) => trim((string)($a['name'] ?? '')), json_decode_arr($m['authors_json']))));
}

function money_int(string $s): int { return (int)preg_replace('/\D/', '', $s); }

function org_snapshot(): array
{
    return ['name' => cfg('org.name'), 'address' => cfg('org.address'), 'website' => cfg('org.website'), 'email' => cfg('org.email'),
            'signer_name' => cfg('org.signer_name'), 'signer_title' => cfg('org.signer_title')];
}

function ms_snapshot(array $m): array
{
    return ['title' => $m['title'], 'authors' => ms_authors($m), 'corr_name' => $m['corr_name'], 'corr_email' => $m['corr_email'], 'accepted_at' => $m['accepted_at']];
}

function back_to_dash(): void { redirect('/' . (!empty($_POST['_back']) ? '?' . ltrim((string)$_POST['_back'], '?') : '')); }

// ---------- Email builders ----------

function mail_invoice(int $mid, bool $reminder = false): array
{
    $m = ms_get($mid); $inv = row('SELECT * FROM invoices WHERE manuscript_id = ?', [$mid]);
    if (!$m || !$inv) return ['ok' => false, 'error' => 'Invoice belum ada.'];
    $s = json_decode_arr($inv['snapshot_json']);
    $url = app_url('/inv/' . $inv['token']);
    $name = e($m['corr_name'] ?: 'Penulis');
    if ($reminder) {
        $paras = ["Yth. $name,", 'Kami mengingatkan bahwa invoice <strong>' . e($inv['invoice_no']) . '</strong> untuk artikel Anda di ' . e($m['journal_name']) . ' belum kami terima pembayarannya.',
                  'Jumlah tagihan: <strong>' . rupiah($inv['amount']) . '</strong>. Jatuh tempo: ' . e(tgl_id($s['due_date'] ?? null)) . '.',
                  'Abaikan email ini bila Anda sudah membayar. Mohon konfirmasi pembayaran dengan membalas email ini beserta bukti transfer.'];
        $subject = 'Pengingat pembayaran invoice ' . $inv['invoice_no'];
        $type = 'pengingat';
    } else {
        $paras = ["Yth. $name,", 'Selamat, artikel Anda <em>' . e($m['title']) . '</em> telah dinyatakan diterima untuk diterbitkan di ' . e($m['journal_name']) . '.',
                  'Berikut invoice biaya publikasi sebesar <strong>' . rupiah($inv['amount']) . '</strong> dengan nomor <strong>' . e($inv['invoice_no']) . '</strong>. Jatuh tempo: ' . e(tgl_id($s['due_date'] ?? null)) . '.',
                  'Setelah pembayaran, balas email ini beserta bukti transfer. Surat Keterangan Diterima (LOA) akan dikirim setelah pembayaran kami validasi.'];
        $subject = 'Invoice ' . $inv['invoice_no'] . ' - ' . $m['journal_name'];
        $type = 'invoice';
    }
    [$html, $text] = email_layout($reminder ? 'Pengingat Pembayaran' : 'Invoice Biaya Publikasi', $paras, 'Lihat Invoice (PDF)', $url);
    return send_mail($type, $mid, $m['corr_email'], $subject, $html, $text);
}

function mail_receipt(int $mid): array
{
    $m = ms_get($mid); $inv = row('SELECT * FROM invoices WHERE manuscript_id = ?', [$mid]);
    $pay = $inv ? row('SELECT * FROM payments WHERE invoice_id = ?', [$inv['id']]) : null;
    if (!$m || !$pay) return ['ok' => false, 'error' => 'Pembayaran belum divalidasi.'];
    $url = app_url('/kwt/' . $pay['receipt_token']);
    $paras = ['Yth. ' . e($m['corr_name'] ?: 'Penulis') . ',',
              'Terima kasih. Pembayaran Anda sebesar <strong>' . rupiah($pay['amount_paid']) . '</strong> untuk invoice ' . e($inv['invoice_no']) . ' telah kami terima dan divalidasi.',
              'Kwitansi lunas nomor <strong>' . e($pay['receipt_no']) . '</strong> dapat dibuka pada tombol di bawah. LOA akan kami kirim secara terpisah.'];
    [$html, $text] = email_layout('Kwitansi Pembayaran Lunas', $paras, 'Lihat Kwitansi (PDF)', $url);
    return send_mail('kwitansi', $mid, $m['corr_email'], 'Kwitansi lunas ' . $pay['receipt_no'], $html, $text);
}

function mail_loa(int $mid): array
{
    $m = ms_get($mid); $loa = row('SELECT * FROM loas WHERE manuscript_id = ?', [$mid]);
    if (!$m || !$loa) return ['ok' => false, 'error' => 'LOA belum dibuat.'];
    $paras = ['Yth. ' . e($m['corr_name'] ?: 'Penulis') . ',',
              'Terlampir Surat Keterangan Diterima (Letter of Acceptance) untuk artikel <em>' . e($m['title']) . '</em> di ' . e($m['journal_name']) . '.',
              'Nomor LOA: <strong>' . e($loa['loa_no']) . '</strong>. Keaslian LOA dapat diperiksa melalui kode QR pada dokumen atau di ' . e(app_url('/verifikasi')) . ' dengan kode <strong>' . e(code_pretty($loa['verify_code'])) . '</strong>.'];
    [$html, $text] = email_layout('Letter of Acceptance (LOA)', $paras, 'Lihat LOA (PDF)', app_url('/loa/' . $loa['token']));
    return send_mail('loa', $mid, $m['corr_email'], 'LOA ' . $loa['loa_no'] . ' - ' . $m['journal_name'], $html, $text);
}

// ---------- Aksi ----------

function act_corr(int $id): void
{
    $a = require_role_admin(); csrf_verify();
    $m = ms_get($id) ?: exit('Tidak ditemukan');
    $name = post('corr_name'); $email = strtolower(post('corr_email'));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('err', 'Nama dan email korespondensi harus valid.'); back_to_dash(); }
    q('UPDATE manuscripts SET corr_name = ?, corr_email = ? WHERE id = ?', [$name, $email, $id]);
    audit('ubah_korespondensi', 'manuscript', $id, ['dari' => [$m['corr_name'], $m['corr_email']], 'ke' => [$name, $email]]);
    flash('ok', 'Data korespondensi di Dikflow diperbarui (OJS tidak diubah).');
    back_to_dash();
}

function act_invoice_issue(int $id): void
{
    $a = require_role_admin(); csrf_verify();
    $m = ms_get($id) ?: exit('Tidak ditemukan');
    if (row('SELECT id FROM invoices WHERE manuscript_id = ?', [$id])) { flash('err', 'Invoice untuk naskah ini sudah ada.'); back_to_dash(); }
    if ($m['status'] === 'dibatalkan') { flash('err', 'Naskah dibatalkan.'); back_to_dash(); }
    $amount = money_int(post('amount'));
    $dueDays = max(1, min(90, (int)post('due_days', '7')));
    if ($amount <= 0) { flash('err', 'Nominal invoice harus lebih dari 0.'); back_to_dash(); }
    if (!filter_var($m['corr_email'], FILTER_VALIDATE_EMAIL)) { flash('err', 'Email korespondensi belum valid. Perbaiki dulu di popup.'); back_to_dash(); }

    $no = next_number('INV');
    $desc = post('item_desc') !== '' ? post('item_desc') : 'Biaya publikasi artikel';
    $snap = [
        'invoice_no' => $no, 'issued_at' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime("+$dueDays days")),
        'amount' => $amount, 'items' => [['desc' => $desc, 'amount' => $amount]], 'notes' => post('notes'),
        'bank_info' => cfg('billing.bank_info'), 'org' => org_snapshot(),
        'journal' => ['name' => $m['journal_name'], 'issn' => $m['journal_issn']], 'manuscript' => ms_snapshot($m),
    ];
    q('INSERT INTO invoices (manuscript_id, invoice_no, token, amount, snapshot_json, issued_at, issued_by, status) VALUES (?,?,?,?,?,?,?,?)',
        [$id, $no, random_token(), $amount, json_encode($snap, JSON_UNESCAPED_UNICODE), now(), $a['id'], 'terbit']);
    audit('terbit_invoice', 'manuscript', $id, ['no' => $no, 'amount' => $amount]);

    $r = mail_invoice($id);
    if ($r['ok']) { q("UPDATE manuscripts SET status = 'invoice_terkirim' WHERE id = ? AND status = 'diterima'", [$id]); flash('ok', "Invoice $no dikirim ke {$m['corr_email']}."); }
    else flash('err', "Invoice $no dibuat, tetapi email gagal: {$r['error']}. Gunakan tombol Kirim ulang.");
    back_to_dash();
}

function act_invoice_resend(int $id): void
{
    require_role_admin(); csrf_verify();
    $reminder = post('mode') === 'reminder';
    $r = mail_invoice($id, $reminder);
    if ($r['ok']) {
        q("UPDATE manuscripts SET status = 'invoice_terkirim' WHERE id = ? AND status = 'diterima'", [$id]);
        flash('ok', $reminder ? 'Pengingat terkirim.' : 'Invoice dikirim ulang.');
    } else flash('err', 'Gagal mengirim: ' . $r['error']);
    audit($reminder ? 'kirim_pengingat' : 'kirim_ulang_invoice', 'manuscript', $id);
    back_to_dash();
}

function act_payment(int $id): void
{
    $a = require_role_admin(); csrf_verify();
    $m = ms_get($id) ?: exit('Tidak ditemukan');
    $inv = row('SELECT * FROM invoices WHERE manuscript_id = ?', [$id]);
    if (!$inv) { flash('err', 'Terbitkan invoice terlebih dahulu.'); back_to_dash(); }
    if (row('SELECT id FROM payments WHERE invoice_id = ?', [$inv['id']])) { flash('err', 'Pembayaran sudah divalidasi.'); back_to_dash(); }

    $paidAt = post('paid_at'); $method = post('method'); $payer = post('payer_name'); $proof = post('proof_url');
    $paid = money_int(post('amount_paid'));
    $d = DateTime::createFromFormat('Y-m-d', $paidAt);
    if (!$d || $d->format('Y-m-d') !== $paidAt || $paidAt > date('Y-m-d')) { flash('err', 'Tanggal bayar tidak valid.'); back_to_dash(); }
    if ($method === '' || $payer === '') { flash('err', 'Metode bayar dan nama pembayar wajib diisi.'); back_to_dash(); }
    if ($paid <= 0) { flash('err', 'Nominal dibayar harus lebih dari 0.'); back_to_dash(); }
    if (!valid_drive_url($proof)) { flash('err', 'URL bukti harus tautan https dari drive.google.com / docs.google.com.'); back_to_dash(); }
    if ($paid < (int)$inv['amount'] && post('confirm_partial') !== '1') {
        flash('err', 'Nominal dibayar kurang dari tagihan. Centang konfirmasi bila tetap ingin menandai lunas.'); back_to_dash();
    }

    $inS = json_decode_arr($inv['snapshot_json']);
    $no = next_number('KWT');
    $snap = [
        'receipt_no' => $no, 'invoice_no' => $inv['invoice_no'], 'paid_at' => $paidAt, 'issued_at' => date('Y-m-d'),
        'method' => $method, 'payer_name' => $payer, 'amount_paid' => $paid, 'amount_invoice' => (int)$inv['amount'],
        'terbilang' => ucfirst(terbilang($paid)) . ' rupiah', 'items' => $inS['items'] ?? [],
        'org' => org_snapshot(), 'journal' => $inS['journal'] ?? [], 'manuscript' => $inS['manuscript'] ?? ms_snapshot($m),
    ];
    $pdo = db(); $pdo->beginTransaction();
    try {
        q('INSERT INTO payments (invoice_id, paid_at, method, payer_name, amount_paid, proof_url, note, receipt_no, receipt_token, receipt_snapshot_json, validated_by, validated_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$inv['id'], $paidAt, $method, $payer, $paid, $proof ?: null, post('note') ?: null, $no, random_token(), json_encode($snap, JSON_UNESCAPED_UNICODE), $a['id'], now()]);
        q("UPDATE invoices SET status = 'lunas' WHERE id = ?", [$inv['id']]);
        q("UPDATE manuscripts SET status = 'lunas' WHERE id = ? AND status IN ('diterima','invoice_terkirim')", [$id]);
        audit('validasi_pembayaran', 'manuscript', $id, ['receipt' => $no, 'paid' => $paid, 'proof' => $proof]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); flash('err', 'Gagal menyimpan: ' . $e->getMessage()); back_to_dash(); }

    if (post('send_receipt') === '1') {
        $r = mail_receipt($id);
        flash($r['ok'] ? 'ok' : 'err', $r['ok'] ? "Pembayaran divalidasi. Kwitansi $no dikirim." : "Pembayaran divalidasi, kwitansi $no gagal dikirim: {$r['error']}");
    } else flash('ok', "Pembayaran divalidasi. Kwitansi $no dibuat (belum dikirim).");
    back_to_dash();
}

function act_payment_edit(int $id): void
{
    require_role_admin(); csrf_verify();
    $inv = row('SELECT * FROM invoices WHERE manuscript_id = ?', [$id]);
    $pay = $inv ? row('SELECT * FROM payments WHERE invoice_id = ?', [$inv['id']]) : null;
    if (!$pay) { flash('err', 'Pembayaran tidak ditemukan.'); back_to_dash(); }
    $proof = post('proof_url');
    if (!valid_drive_url($proof)) { flash('err', 'URL bukti harus tautan https dari drive.google.com / docs.google.com.'); back_to_dash(); }
    q('UPDATE payments SET proof_url = ?, note = ? WHERE id = ?', [$proof ?: null, post('note') ?: null, $pay['id']]);
    audit('ubah_bukti_pembayaran', 'manuscript', $id, ['proof_lama' => $pay['proof_url'], 'note_lama' => $pay['note']]);
    flash('ok', 'URL bukti dan catatan diperbarui.');
    back_to_dash();
}

function act_receipt_resend(int $id): void
{
    require_role_admin(); csrf_verify();
    $r = mail_receipt($id);
    flash($r['ok'] ? 'ok' : 'err', $r['ok'] ? 'Kwitansi dikirim.' : 'Gagal: ' . $r['error']);
    audit('kirim_kwitansi', 'manuscript', $id);
    back_to_dash();
}

function act_loa_send(int $id): void
{
    $a = require_role_admin(); csrf_verify();
    $m = ms_get($id) ?: exit('Tidak ditemukan');
    // Penguncian di server: LOA hanya boleh dikirim bila sudah lunas.
    if (!in_array($m['status'], ['lunas', 'loa_terkirim'], true)) { flash('err', 'LOA terkunci: pembayaran belum divalidasi.'); back_to_dash(); }
    if (!filter_var($m['corr_email'], FILTER_VALIDATE_EMAIL)) { flash('err', 'Email korespondensi belum valid.'); back_to_dash(); }

    $loa = row('SELECT * FROM loas WHERE manuscript_id = ?', [$id]);
    if (!$loa) {
        $no = next_number($m['loa_prefix'] ?: 'LOA');
        $code = random_code(16);
        $snap = [
            'loa_no' => $no, 'issued_at' => date('Y-m-d'), 'accepted_at' => $m['accepted_at'],
            'org' => org_snapshot(), 'journal' => ['name' => $m['journal_name'], 'issn' => $m['journal_issn']],
            'manuscript' => ms_snapshot($m), 'verify_code' => $code, 'verify_url' => app_url('/verifikasi/' . $code),
        ];
        q('INSERT INTO loas (manuscript_id, loa_no, token, verify_code, snapshot_json, issued_at, issued_by, status) VALUES (?,?,?,?,?,?,?,?)',
            [$id, $no, random_token(), $code, json_encode($snap, JSON_UNESCAPED_UNICODE), now(), $a['id'], 'sah']);
        audit('terbit_loa', 'manuscript', $id, ['no' => $no]);
    } elseif ($loa['status'] === 'dicabut') { flash('err', 'LOA ini sudah dicabut.'); back_to_dash(); }

    $r = mail_loa($id);
    if ($r['ok']) { q("UPDATE manuscripts SET status = 'loa_terkirim' WHERE id = ?", [$id]); flash('ok', "LOA dikirim ke {$m['corr_email']}."); }
    else flash('err', 'LOA dibuat, tetapi email gagal: ' . $r['error']);
    audit('kirim_loa', 'manuscript', $id);
    back_to_dash();
}

function act_loa_revoke(int $id): void
{
    require_role_admin(); csrf_verify();
    $reason = post('reason');
    if ($reason === '') { flash('err', 'Alasan pencabutan wajib diisi.'); back_to_dash(); }
    $n = q("UPDATE loas SET status = 'dicabut', revoked_reason = ?, revoked_at = ? WHERE manuscript_id = ? AND status = 'sah'", [mb_substr($reason, 0, 250), now(), $id])->rowCount();
    if ($n) audit('cabut_loa', 'manuscript', $id, ['alasan' => $reason]);
    flash($n ? 'ok' : 'err', $n ? 'LOA dicabut. Halaman verifikasi kini menampilkan status Dicabut.' : 'LOA tidak ditemukan atau sudah dicabut.');
    back_to_dash();
}
