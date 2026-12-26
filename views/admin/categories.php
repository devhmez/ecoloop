<?php
// View: Waste Categories (Back Office, CRUD). Variables: $categories, $flash
$active = 'categories';
require __DIR__ . '/../layout/header.php';
?>
<div class="a-head"><div><h1>Waste Categories</h1><p class="muted">Add, edit or remove the waste types citizens can pick.</p></div>
  <a class="btn btn-primary" href="<?= url('admin.category.form') ?>"><?= icon('plus', 18) ?> New category</a></div>
<div class="acard">
  <div class="tbl-wrap">
    <table class="tbl dense">
      <thead><tr><th>ID</th><th>Category</th><th>Description</th><th>Reports</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><b><?= (int)$c['id'] ?></b></td>
          <td><?= cat_badge($c, true) ?></td>
          <td><?= e($c['description']) ?></td>
          <td><?= (int)$c['total'] ?></td>
          <td>
            <a class="btn btn-sm btn-ghost" href="<?= url('admin.category.form', ['id' => $c['id']]) ?>">Edit</a>
            <form class="inline" method="post" action="<?= url('admin.category.delete') ?>" onsubmit="return confirm('Delete this category?')">
              <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
              <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-sm btn-ghost" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$categories): ?><tr><td colspan="5" class="muted center pad-s">No category yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>