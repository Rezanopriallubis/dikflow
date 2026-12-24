<?php
$tabs = ['' => 'Semua', 'diterima' => 'Diterima', 'invoice_terkirim' => 'Menunggu pembayaran', 'lunas' => 'Lunas', 'loa_terkirim' => 'LOA terkirim'];
$back = $_SERVER['QUERY_STRING'] ?? '';
$pages = max(1, (int)ceil($total / $per));
$qs = fn(array $o) => '?' . http_build_query(array_filter(array_merge(['status' => $status, 'q' => $q], $o), fn($v) => $v !== '' && $v !== null));
?>
<div class="row between wrapflex">
  <h1>Naskah diterima</h1>
  <form method="post" action="/sync" class="inline"><?= csrf_field() ?>
    <span class="muted sm">Terakhir sinkron: <?= $sync['last_synced_at'] ? e(tgl_id($sync['last_synced_at']) . ' ' . date('H:i', strtotime($sync['last_synced_at']))) : 'belum pernah' ?>
      <?= $sync['last_message'] ? '· ' . e($sync['last_message']) : '' ?></span>
    <button class="btn sm">Sinkronkan sekarang</button>
  </form>
</div>
<?php if ($syncMsg): ?><div class="alert err">Sinkron otomatis gagal: <?= e($syncMsg) ?></div><?php endif; ?>

<div class="tabs">
  <?php foreach ($tabs as $k => $label): ?>
    <a class="<?= $status === $k ? 'on' : '' ?>" href="<?= e($qs(['status' => $k, 'page' => null])) ?>"><?= e($label) ?>
      <span class="count"><?= $k === '' ? array_sum($counts) : (int)($counts[$k] ?? 0) ?></span></a>
  <?php endforeach; ?>
</div>

<form method="get" class="search">
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <input name="q" value="<?= e($q) ?>" placeholder="Cari judul, nama, email, nomor invoice/LOA">
  <button class="btn sm">Cari</button>
</form>

<div class="tablewrap">
<table>
  <thead><tr><th>Naskah</th><th>Korespondensi</th><th>Status</th><th>Invoice</th><th>LOA</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($items as $it):
      $unlocked = in_array($it['status'], ['lunas', 'loa_terkirim'], true) && $it['loa_status'] !== 'dicabut'; ?>
    <tr>
      <td class="title"><strong><?= e($it['title']) ?></strong><br><span class="muted sm"><?= e($it['journal_name']) ?> · diterima <?= e(tgl_id($it['accepted_at'])) ?></span></td>
      <td><?= e($it['corr_name']) ?><br><span class="muted sm <?= filter_var($it['corr_email'], FILTER_VALIDATE_EMAIL) ? '' : 'bad' ?>"><?= e($it['corr_email'] ?: 'email kosong') ?></span></td>
      <td><span class="badge s-<?= e($it['status']) ?>"><?= e(status_label($it['status'])) ?></span></td>
      <td><?= $it['invoice_no'] ? e($it['invoice_no']) . '<br><span class="muted sm">' . e(rupiah($it['amount'])) . ($it['paid_at'] ? ' · bayar ' . e(tgl_id($it['paid_at'])) : '') . '</span>' : '<span class="muted">-</span>' ?></td>
      <td>
        <?php if ($it['loa_status'] === 'dicabut'): ?>
          <span class="badge s-dibatalkan">Dicabut</span>
        <?php elseif ($unlocked): ?>
          <form method="post" action="/m/<?= (int)$it['id'] ?>/loa/kirim" class="inline" data-confirm="Kirim LOA ke <?= e($it['corr_email']) ?>?"><?= csrf_field() ?>
            <button class="btn <?= $it['status'] === 'loa_terkirim' ? '' : 'primary' ?> sm"><?= $it['status'] === 'loa_terkirim' ? 'Kirim ulang LOA' : 'Kirim LOA' ?></button>
          </form>
        <?php else: ?>
          <button class="btn sm" disabled title="Terbuka setelah pembayaran divalidasi">🔒 LOA</button>
        <?php endif; ?>
      </td>
      <td><button class="btn sm" data-modal="/m/<?= (int)$it['id'] ?>/modal">Aksi</button></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="6" class="muted center">Belum ada naskah. Klik “Sinkronkan sekarang”.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>

<?php if ($pages > 1): ?>
<div class="pager">
  <?php if ($page > 1): ?><a class="btn sm" href="<?= e($qs(['page' => $page - 1])) ?>">‹ Sebelumnya</a><?php endif; ?>
  <span class="muted">Halaman <?= $page ?> dari <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn sm" href="<?= e($qs(['page' => $page + 1])) ?>">Berikutnya ›</a><?php endif; ?>
</div>
<?php endif; ?>
