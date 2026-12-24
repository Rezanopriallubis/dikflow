<?php
$mid = (int)$m['id'];
$emailOk = (bool)filter_var($m['corr_email'], FILTER_VALIDATE_EMAIL);
$isAdmin = (admin()['role'] ?? '') === 'admin';
$inS = $inv ? json_decode_arr($inv['snapshot_json']) : [];
?>
<div class="modal-head">
  <div>
    <h3><?= e($m['title']) ?></h3>
    <div class="muted sm"><?= e($m['journal_name']) ?> · OJS #<?= (int)$m['ojs_submission_id'] ?> · diterima <?= e(tgl_id($m['accepted_at'])) ?>
      · <span class="badge s-<?= e($m['status']) ?>"><?= e(status_label($m['status'])) ?></span></div>
    <div class="muted sm">Penulis: <?= e(implode(', ', ms_authors($m))) ?></div>
  </div>
  <button type="button" class="btn ghost sm" data-close>Tutup ✕</button>
</div>

<?php if (!$isAdmin): ?><div class="alert err">Akun viewer: hanya boleh melihat.</div><?php endif; ?>

<section>
  <h4>1. Korespondensi</h4>
  <form method="post" action="/m/<?= $mid ?>/korespondensi" class="grid2">
    <?= csrf_field() ?>
    <label>Nama<input name="corr_name" value="<?= e($m['corr_name']) ?>" required></label>
    <label>Email tujuan<input type="email" name="corr_email" value="<?= e($m['corr_email']) ?>" required></label>
    <div class="full"><button class="btn sm" <?= $isAdmin ? '' : 'disabled' ?>>Simpan korespondensi</button>
      <span class="muted sm">Hanya mengubah data di Dikflow, bukan di OJS.</span></div>
  </form>
</section>

<section>
  <h4>2. Invoice</h4>
  <?php if (!$inv): ?>
    <form method="post" action="/m/<?= $mid ?>/invoice" class="grid2" data-confirm="Terbitkan invoice dan kirim ke <?= e($m['corr_email']) ?>?">
      <?= csrf_field() ?>
      <label>Nominal (Rp)<input name="amount" inputmode="numeric" value="<?= e((int)cfg('billing.default_fee', 0) ?: '') ?>" required></label>
      <label>Jatuh tempo (hari)<input name="due_days" type="number" min="1" max="90" value="<?= (int)cfg('billing.due_days', 7) ?>"></label>
      <label class="full">Uraian<input name="item_desc" value="Biaya publikasi artikel"></label>
      <label class="full">Catatan di invoice (opsional)<input name="notes"></label>
      <div class="full"><button class="btn primary" <?= ($isAdmin && $emailOk) ? '' : 'disabled' ?>>Terbitkan &amp; kirim invoice</button>
        <?php if (!$emailOk): ?><span class="bad sm">Email korespondensi belum valid.</span><?php endif; ?></div>
    </form>
  <?php else: ?>
    <p><strong><?= e($inv['invoice_no']) ?></strong> · <?= e(rupiah($inv['amount'])) ?> · terbit <?= e(tgl_id($inv['issued_at'])) ?> · jatuh tempo <?= e(tgl_id($inS['due_date'] ?? null)) ?></p>
    <div class="actions">
      <a class="btn sm" target="_blank" href="/inv/<?= e($inv['token']) ?>">Buka PDF invoice</a>
      <form method="post" action="/m/<?= $mid ?>/invoice/kirim" class="inline" data-confirm="Kirim ulang invoice ke <?= e($m['corr_email']) ?>?"><?= csrf_field() ?>
        <button class="btn sm" <?= $isAdmin ? '' : 'disabled' ?>>Kirim ulang invoice</button></form>
      <?php if (!$pay): ?>
      <form method="post" action="/m/<?= $mid ?>/invoice/kirim" class="inline" data-confirm="Kirim pengingat pembayaran?"><?= csrf_field() ?>
        <input type="hidden" name="mode" value="reminder"><button class="btn sm" <?= $isAdmin ? '' : 'disabled' ?>>Kirim pengingat</button></form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<section>
  <h4>3. Validasi pembayaran</h4>
  <?php if (!$inv): ?>
    <p class="muted">Terbitkan invoice terlebih dahulu.</p>
  <?php elseif (!$pay): ?>
    <form method="post" action="/m/<?= $mid ?>/pembayaran" class="grid2" data-confirm="Simpan validasi pembayaran dan tandai LUNAS?">
      <?= csrf_field() ?>
      <label>Tanggal bayar<input type="date" name="paid_at" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
      <label>Metode bayar<input name="method" list="metode" placeholder="Transfer bank / e-wallet / ..." required>
        <datalist id="metode"><option>Transfer bank</option><option>E-wallet</option><option>QRIS</option><option>Tunai</option></datalist></label>
      <label>Nama pembayar<input name="payer_name" value="<?= e($m['corr_name']) ?>" required></label>
      <label>Nominal dibayar (Rp)<input name="amount_paid" inputmode="numeric" value="<?= (int)$inv['amount'] ?>" required></label>
      <label class="full">URL bukti (Google Drive, akses Terbatas)<input type="url" name="proof_url" placeholder="https://drive.google.com/..."></label>
      <label class="full">Catatan internal<input name="note"></label>
      <label class="full check"><input type="checkbox" name="confirm_partial" value="1"> Nominal kurang dari tagihan, tetap tandai lunas</label>
      <label class="full check"><input type="checkbox" name="send_receipt" value="1" checked> Kirim kwitansi lunas ke email korespondensi</label>
      <div class="full"><button class="btn primary" <?= $isAdmin ? '' : 'disabled' ?>>Validasi &amp; tandai lunas</button></div>
    </form>
  <?php else: ?>
    <dl class="kv">
      <dt>Kwitansi</dt><dd><?= e($pay['receipt_no']) ?> · <a target="_blank" href="/kwt/<?= e($pay['receipt_token']) ?>">buka PDF</a></dd>
      <dt>Dibayar</dt><dd><?= e(rupiah($pay['amount_paid'])) ?> · <?= e(tgl_id($pay['paid_at'])) ?> · <?= e($pay['method']) ?> · a.n. <?= e($pay['payer_name']) ?></dd>
      <dt>Divalidasi</dt><dd><?= e(tgl_id($pay['validated_at'])) ?></dd>
    </dl>
    <form method="post" action="/m/<?= $mid ?>/pembayaran/ubah" class="grid2">
      <?= csrf_field() ?>
      <label class="full">URL bukti <?php if ($pay['proof_url']): ?>(<a target="_blank" rel="noopener noreferrer" href="<?= e($pay['proof_url']) ?>">buka</a>)<?php endif; ?>
        <input type="url" name="proof_url" value="<?= e($pay['proof_url']) ?>"></label>
      <label class="full">Catatan<input name="note" value="<?= e($pay['note']) ?>"></label>
      <div class="full"><button class="btn sm" <?= $isAdmin ? '' : 'disabled' ?>>Simpan URL &amp; catatan</button></div>
    </form>
    <form method="post" action="/m/<?= $mid ?>/kwitansi/kirim" class="inline" data-confirm="Kirim kwitansi ke <?= e($m['corr_email']) ?>?"><?= csrf_field() ?>
      <button class="btn sm" <?= $isAdmin ? '' : 'disabled' ?>>Kirim (ulang) kwitansi</button></form>
  <?php endif; ?>
</section>

<section>
  <h4>4. LOA</h4>
  <?php $unlocked = in_array($m['status'], ['lunas', 'loa_terkirim'], true); ?>
  <?php if (!$unlocked): ?>
    <p class="muted">🔒 Terbuka setelah pembayaran divalidasi.</p>
  <?php else: ?>
    <?php if ($loa): ?>
      <p><strong><?= e($loa['loa_no']) ?></strong> · <?= $loa['status'] === 'sah' ? 'Sah' : '<span class="bad">Dicabut</span>' ?> · kode verifikasi <code><?= e(code_pretty($loa['verify_code'])) ?></code>
        · <a target="_blank" href="/loa/<?= e($loa['token']) ?>">buka PDF</a> · <a target="_blank" href="/verifikasi/<?= e($loa['verify_code']) ?>">halaman verifikasi</a></p>
    <?php endif; ?>
    <?php if (!$loa || $loa['status'] === 'sah'): ?>
    <form method="post" action="/m/<?= $mid ?>/loa/kirim" class="inline" data-confirm="Kirim LOA ke <?= e($m['corr_email']) ?>?"><?= csrf_field() ?>
      <button class="btn primary" <?= ($isAdmin && $emailOk) ? '' : 'disabled' ?>><?= $m['status'] === 'loa_terkirim' ? 'Kirim ulang LOA' : 'Kirim LOA' ?></button></form>
    <?php endif; ?>
    <?php if ($loa && $loa['status'] === 'sah'): ?>
    <form method="post" action="/m/<?= $mid ?>/loa/cabut" class="inline" data-confirm="Cabut LOA ini? Halaman verifikasi akan menampilkan DICABUT.">
      <?= csrf_field() ?><input name="reason" placeholder="Alasan pencabutan" required>
      <button class="btn danger sm" <?= $isAdmin ? '' : 'disabled' ?>>Cabut LOA</button></form>
    <?php elseif ($loa): ?><p class="muted sm">Alasan: <?= e($loa['revoked_reason']) ?></p><?php endif; ?>
  <?php endif; ?>
</section>

<section>
  <h4>Riwayat email</h4>
  <?php if (!$mails): ?><p class="muted sm">Belum ada email.</p><?php else: ?>
  <table class="small"><tbody>
    <?php foreach ($mails as $x): ?>
      <tr><td><?= e(date('d/m/Y H:i', strtotime($x['sent_at']))) ?></td><td><?= e($x['type']) ?></td><td><?= e($x['to_email']) ?></td>
          <td><span class="badge s-mail-<?= e($x['status']) ?>"><?= e($x['status']) ?></span><?= $x['error'] ? ' <span class="bad sm">' . e($x['error']) . '</span>' : '' ?></td></tr>
    <?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</section>
