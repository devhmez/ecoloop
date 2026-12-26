<?php
// View: Waste Categories (Front Office, lecture seule). Variables: $categories, $flash
$active = 'categories';
require __DIR__ . '/../layout/header.php';
?>
<?php if ($flash): ?><div class="flash" role="status"><?= e($flash) ?></div><?php endif; ?>
<div class="ph"><div><h1>Waste Categories</h1><p class="muted">The types of waste you can report.</p></div>
  <a class="btn btn-primary" href="<?= url('report') ?>"><?= icon('flag', 18) ?> Report waste</a></div>
<div class="grid two gap-top">
  <?php foreach ($categories as $c): ?>
    <div class="card pad stack">
      <div class="row between"><?= cat_badge($c) ?><span class="muted sm"><?= (int)$c['total'] ?> reports</span></div>
      <p><?= e($c['description']) ?></p>
    </div>
  <?php endforeach; ?>
  <?php if (!$categories): ?><p class="muted">No category yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>