<table class="head"><tr>
  <td style="width:70%">
    <?php if (!empty($logo)): ?><img src="<?= $logo ?>" style="height:46px;margin-bottom:4px"><br><?php endif; ?>
    <span class="org"><?= e($s['org']['name'] ?? '') ?></span><br>
    <span class="muted"><?= nl2br(e($s['org']['address'] ?? '')) ?><br><?= e($s['org']['website'] ?? '') ?> · <?= e($s['org']['email'] ?? '') ?></span>
  </td>
  <td class="right"><h1><?= e($docTitle) ?></h1><?= $docMeta ?></td>
</tr></table>
<div class="line"></div>
