<?php
// View: driver page. Variables: $user, $list, $flash
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My collections · EcoLoop</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap">
  <link rel="stylesheet" href="assets/css/ecoloop.css">
  <link rel="stylesheet" href="assets/css/extra.css">
</head>
<body>
<header class="lnav">
  <div class="wrap lnav-in">
    <a class="logo" href="<?= url('driver') ?>"><?= logo(36) ?></a>
    <div class="lnav-act">
      <span class="muted sm hide-sm">Driver: <?= e($user['name']) ?></span>
      <form class="inline" method="post" action="index.php?r=logout"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button class="btn btn-sm btn-ghost" type="submit">Log out</button></form>
    </div>
  </div>
</header>
<main class="wrap page">
  <?php if ($flash): ?><div class="flash" role="status"><?= e($flash) ?></div><?php endif; ?>
  <div class="ph"><div><h1>My collections</h1><p class="muted">Reports the city team assigned to you.</p></div></div>

  <div class="card pad">
    <div class="card-h"><h3>Assigned reports</h3><span class="muted sm"><?= count($list) ?> total</span></div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>ID</th><th>Category</th><th>Location</th><th>Description</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($list as $r): ?>
          <tr>
            <td><b><?= e($r['id']) ?></b><div class="muted xs"><?= e($r['date']) ?></div></td>
            <td><?= cat_badge($r, true) ?></td>
            <td><?= e($r['loc']) ?><?php if ($r['lat'] !== null): ?><br><a class="link" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($r['lat']) ?>,<?= e($r['lng']) ?>">Directions</a><?php endif; ?></td>
            <td><?= e($r['desc']) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td>
              <?php if ($r['status'] !== 'Resolved'): ?>
                <form class="inline" method="post" action="<?= url('driver.done') ?>">
                  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                  <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                  <button class="btn btn-sm btn-primary" type="submit">Mark collected</button>
                </form>
              <?php else: ?><span class="muted sm">Done</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="6" class="muted center pad-s">Nothing assigned to you yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>