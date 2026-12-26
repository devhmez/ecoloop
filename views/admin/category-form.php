<?php
// View: add / edit a category (Back Office). Variables: $c, $id, $errors
$active = 'categories';
require __DIR__ . '/../layout/header.php';
?>
<div class="a-head"><div><h1><?= $id > 0 ? 'Edit category' : 'New category' ?></h1>
  <p class="muted"><a class="link" href="<?= url('admin.categories') ?>">← Back to categories</a></p></div></div>
<div class="acard">
  <form class="stack" method="post" action="<?= url('admin.category.form', $id > 0 ? ['id' => $id] : []) ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <div class="field">
      <label for="nom">Name</label>
      <input id="nom" name="nom" type="text" data-rules="required|min:2" value="<?= e($c['nom']) ?>">
      <small class="error"><?= e($errors['nom'] ?? '') ?></small>
    </div>
    <div class="field">
      <label for="couleur">Color</label>
      <input id="couleur" name="couleur" type="color" value="<?= e($c['couleur']) ?>">
      <small class="error"><?= e($errors['couleur'] ?? '') ?></small>
    </div>
    <div class="field">
      <label for="icone">Icon</label>
      <select id="icone" name="icone">
        <?php foreach (Category::ICONS as $i): ?><option value="<?= $i ?>" <?= $c['icone'] === $i ? 'selected' : '' ?>><?= $i ?></option><?php endforeach; ?>
      </select>
      <small class="error"><?= e($errors['icone'] ?? '') ?></small>
    </div>
    <div class="field">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="3"><?= e($c['description']) ?></textarea>
      <small class="error"><?= e($errors['description'] ?? '') ?></small>
    </div>
    <button class="btn btn-primary" type="submit"><?= $id > 0 ? 'Save changes' : 'Add category' ?></button>
  </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>