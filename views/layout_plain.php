<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e(cfg('org.name')) ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body class="plain">
<div class="card narrow">
  <?php foreach (flash_pull() as $f): ?><div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
  <?= $content ?>
</div>
<p class="muted center sm"><?= e(cfg('org.name')) ?></p>
<script src="/assets/app.js"></script>
</body>
</html>
