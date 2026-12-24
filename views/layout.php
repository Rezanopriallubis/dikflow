<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Dikflow</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="top">
  <div class="wrap row">
    <a class="brand" href="/">Dikflow <small><?= e(cfg('org.name')) ?></small></a>
    <nav>
      <a href="/">Naskah</a>
      <a href="/ojs-check">Cek OJS</a>
      <a href="/verifikasi" target="_blank">Halaman verifikasi</a>
    </nav>
    <form method="post" action="/logout" class="inline"><?= csrf_field() ?>
      <span class="muted"><?= e(admin()['name'] ?? '') ?></span>
      <button class="btn ghost sm">Keluar</button>
    </form>
  </div>
</header>
<main class="wrap">
  <?php foreach (flash_pull() as $f): ?>
    <div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<dialog id="dlg"><div id="dlg-body"></div></dialog>
<script src="/assets/app.js"></script>
</body>
</html>
