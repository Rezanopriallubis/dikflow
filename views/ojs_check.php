<h1>Cek koneksi & kode keputusan OJS</h1>
<?php if ($error): ?>
  <div class="alert err">Gagal membaca OJS: <?= e($error) ?></div>
  <p class="muted">Periksa bagian <code>ojs_db</code> di config.php dan hak SELECT user MySQL OJS.</p>
<?php else: ?>
  <p>Kode keputusan yang dihitung “diterima” di config: <strong><?= e(implode(', ', $codes)) ?></strong></p>
  <h3>Jumlah keputusan per kode</h3>
  <table class="small"><thead><tr><th>Kode (decision)</th><th>Jumlah</th></tr></thead><tbody>
  <?php foreach ($sum['counts'] as $r): ?><tr><td><?= (int)$r['decision'] ?></td><td><?= (int)$r['jumlah'] ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <h3>15 keputusan terakhir</h3>
  <table class="small"><thead><tr><th>ID</th><th>Naskah</th><th>Stage</th><th>Kode</th><th>Tanggal</th><th>Dihitung?</th></tr></thead><tbody>
  <?php foreach ($sum['latest'] as $r): ?>
    <tr><td><?= (int)$r['edit_decision_id'] ?></td><td><?= (int)$r['submission_id'] ?></td><td><?= (int)$r['stage_id'] ?></td><td><?= (int)$r['decision'] ?></td>
        <td><?= e($r['date_decided']) ?></td><td><?= in_array((int)$r['decision'], array_map('intval', $codes), true) ? 'ya' : '-' ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="muted sm">Pastikan kode untuk “Accept” di jurnal Anda ada di daftar config <code>ojs.accept_decisions</code>. Bandingkan dengan naskah yang Anda tahu sudah diterima.</p>
<?php endif; ?>
