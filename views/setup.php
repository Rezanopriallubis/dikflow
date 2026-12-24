<h2>Setup admin pertama</h2>
<p class="muted sm">Halaman ini otomatis hilang setelah admin pertama dibuat.</p>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="/setup">
  <?= csrf_field() ?>
  <label>Kunci setup (dari config.php)<input type="password" name="key" required></label>
  <label>Nama<input name="name" required></label>
  <label>Email<input type="email" name="email" required></label>
  <label>Kata sandi (min. 10 karakter)<input type="password" name="password" required minlength="10"></label>
  <button class="btn primary block">Buat admin</button>
</form>
