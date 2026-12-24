<?php
$docTitle = 'LETTER OF ACCEPTANCE';
$docMeta = '<b>No. ' . e($s['loa_no']) . '</b><br>' . e(tgl_id($s['issued_at']));
?><!doctype html><html><head><meta charset="utf-8"><title>LOA <?= e($s['loa_no']) ?></title><?php require __DIR__ . '/_style.php'; ?>
<style>h1{font-size:15px}</style></head><body>
<?php if ($revoked): ?><div class="stamp">DICABUT</div><?php endif; ?>
<?php require __DIR__ . '/_head.php'; ?>

<h2>Surat Keterangan Diterima</h2>
<p class="center muted">Nomor: <?= e($s['loa_no']) ?></p>

<p>Kepada Yth.<br><b><?= e($s['manuscript']['corr_name']) ?></b><br>di tempat</p>
<p>Dengan hormat,<br>Redaksi <b><?= e($s['journal']['name'] ?? '') ?></b><?= !empty($s['journal']['issn']) ? ' (ISSN: ' . e($s['journal']['issn']) . ')' : '' ?>
  menyatakan bahwa artikel dengan rincian berikut:</p>
<div class="box">
  <b>Judul:</b> <?= e($s['manuscript']['title']) ?><br>
  <b>Penulis:</b> <?= e(implode(', ', $s['manuscript']['authors'] ?? [])) ?><br>
  <b>Tanggal diterima:</b> <?= e(tgl_id($s['accepted_at'])) ?>
</div>
<p>telah <b>DITERIMA (ACCEPTED)</b> setelah melalui proses penelaahan, dan dijadwalkan untuk diterbitkan pada edisi jurnal sesuai jadwal penerbitan. Penulis telah menyelesaikan kewajiban administrasi publikasi.</p>
<p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
<br>
<table><tr>
  <td style="width:40%;vertical-align:top">
    <?php if (!empty($s["qr"])): ?><img src="<?= $s["qr"] ?>" style="width:110px;height:110px"><br><?php endif; ?>
    <span class="small">Periksa keaslian:<br><?= e(app_url('/verifikasi')) ?><br>Kode: <b><?= e(code_pretty($s['verify_code'])) ?></b></span>
  </td>
  <td class="center" style="vertical-align:top">
    Hormat kami,<br><?= e($s['org']['name'] ?? '') ?><br><br><br><br>
    <b><u><?= e($s['org']['signer_name'] ?? '') ?></u></b><br><?= e($s['org']['signer_title'] ?? '') ?>
  </td>
</tr></table>
</body></html>
