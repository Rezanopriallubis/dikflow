<h2>Verifikasi Letter of Acceptance</h2>
<?php if ($state === 'form'): ?>
  <p class="muted">Masukkan kode verifikasi yang tercantum pada LOA, atau pindai kode QR pada dokumen.</p>
  <form method="get" action="/verifikasi">
    <label>Kode verifikasi<input name="kode" placeholder="XXXX-XXXX-XXXX-XXXX" required autofocus></label>
    <button class="btn primary block">Periksa</button>
  </form>
<?php elseif ($state === 'limit'): ?>
  <div class="alert err">Terlalu banyak percobaan. Coba lagi dalam beberapa menit.</div>
<?php elseif ($state === 'notfound'): ?>
  <div class="alert err"><strong>Tidak ditemukan.</strong> Kode <?= e($code) ?> tidak cocok dengan LOA mana pun. Periksa kembali penulisan kode.</div>
  <p><a href="/verifikasi">Coba lagi</a></p>
<?php else: ?>
  <?php if ($loa['status'] === 'sah'): ?>
    <div class="alert ok"><strong>✔ LOA SAH.</strong> Dokumen ini diterbitkan oleh <?= e(cfg('org.name')) ?>.</div>
  <?php else: ?>
    <div class="alert err"><strong>✖ LOA DICABUT</strong><?= $loa['revoked_at'] ? ' pada ' . e(tgl_id($loa['revoked_at'])) : '' ?>. Dokumen ini tidak berlaku.</div>
  <?php endif; ?>
  <dl class="kv">
    <dt>Nomor LOA</dt><dd><?= e($loa['loa_no']) ?></dd>
    <dt>Judul artikel</dt><dd><?= e($loa['title']) ?></dd>
    <dt>Penulis</dt><dd><?= e(implode(', ', $loa['authors'])) ?></dd>
    <dt>Jurnal</dt><dd><?= e($loa['journal']) ?></dd>
    <dt>Tanggal diterima</dt><dd><?= e(tgl_id($loa['accepted_at'])) ?></dd>
    <dt>Tanggal LOA</dt><dd><?= e(tgl_id($loa['issued_at'])) ?></dd>
  </dl>
<?php endif; ?>
