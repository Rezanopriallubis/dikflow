<?php
$docTitle = 'KWITANSI';
$docMeta = '<b>' . e($s['receipt_no']) . '</b><br>Tanggal: ' . e(tgl_id($s['issued_at'])) . '<br>Ref. invoice: ' . e($s['invoice_no']);
?><!doctype html><html><head><meta charset="utf-8"><title>Kwitansi <?= e($s['receipt_no']) ?></title><?php require __DIR__ . '/_style.php'; ?></head><body>
<div class="stamp green">LUNAS</div>
<?php require __DIR__ . '/_head.php'; ?>

<table>
  <tr><td style="width:28%">Telah diterima dari</td><td>: <b><?= e($s['payer_name']) ?></b></td></tr>
  <tr><td>Uang sejumlah</td><td>: <b><?= e(rupiah($s['amount_paid'])) ?></b></td></tr>
  <tr><td>Terbilang</td><td>: <i><?= e($s['terbilang']) ?></i></td></tr>
  <tr><td>Untuk pembayaran</td><td>: <?= e(implode('; ', array_map(fn($i) => $i['desc'], $s['items']))) ?> (<?= e($s['journal']['name'] ?? '') ?>)</td></tr>
  <tr><td>Artikel</td><td>: <?= e($s['manuscript']['title']) ?></td></tr>
  <tr><td>Penulis</td><td>: <?= e(implode(', ', $s['manuscript']['authors'] ?? [])) ?></td></tr>
  <tr><td>Tanggal & metode bayar</td><td>: <?= e(tgl_id($s['paid_at'])) ?> · <?= e($s['method']) ?></td></tr>
</table>
<br>
<table><tr><td style="width:55%"></td><td class="center">
  <?= e($s['org']['name'] ?? '') ?><br><br><br><br>
  <b><u><?= e($s['org']['signer_name'] ?? '') ?></u></b><br><?= e($s['org']['signer_title'] ?? '') ?>
</td></tr></table>
<p class="small">Kwitansi ini dibuat secara elektronik atas pembayaran yang telah divalidasi.</p>
</body></html>
