<h2>Masuk ke Dikflow</h2>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="/login">
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" required autofocus autocomplete="username"></label>
  <label>Kata sandi<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn primary block">Masuk</button>
</form>
