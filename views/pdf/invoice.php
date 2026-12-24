<?php
$docTitle = 'INVOICE';
$docMeta = '<b>' . e($s['invoice_no']) . '</b><br>Tanggal: ' . e(tgl_id($s['issued_at'])) . '<br>Jatuh tempo: ' . e(tgl_id($s['due_date']));
?><!doctype html><html><head><meta charset="utf-8"><title>Invoice <?= e($s['invoice_no']) ?></title><?php require __DIR__ . '/_style.php'; ?></head><body>
<?php if ($paid): ?><div class="stamp green">LUNAS</div><?php elseif ($cancelled): ?><div class="stamp">BATAL</div><?php endif; ?>
<?php require __DIR__ . '/_head.php'; ?>

<p><b>Ditagihkan kepada:</b><br><?= e($s['manuscript']['corr_name']) ?><br><?= e($s['manuscript']['corr_email']) ?></p>
<div class="box">
  <b>Artikel:</b> <?= e($s['manuscript']['title']) ?><br>
  <b>Penulis:</b> <?= e(implode(', ', $s['manuscript']['authors'] ?? [])) ?><br>
  <b>Jurnal:</b> <?= e($s['journal']['name'] ?? '') ?><?= !empty($s['journal']['issn']) ? ' (ISSN: ' . e($s['journal']['issn']) . ')' : '' ?>
</div>

<table class="items">
  <tr><th style="width:6%">No</th><th>Uraian</th><th style="width:25%" class="right">Jumlah</th></tr>
  <?php foreach ($s['items'] as $i => $it): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($it['desc']) ?></td><td class="right"><?= e(rupiah($it['amount'])) ?></td></tr>
  <?php endforeach; ?>
  <tr><td colspan="2" class="right"><b>TOTAL</b></td><td class="right"><b><?= e(rupiah($s['amount'])) ?></b></td></tr>
</table>

<?php if (!empty($s['notes'])): ?><p><b>Catatan:</b> <?= e($s['notes']) ?></p><?php endif; ?>
<p><b>Cara pembayaran:</b><br><?= nl2br(e($s['bank_info'] ?? '')) ?></p>
<p class="small">Setelah membayar, balas email invoice beserta bukti transfer ke <?= e($s['org']['email'] ?? '') ?>. Dokumen ini dibuat secara elektronik dan sah tanpa tanda tangan.</p>
</body></html>
