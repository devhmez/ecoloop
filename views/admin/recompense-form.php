<section class="card narrow">
    <h1><?= $id > 0 ? 'Modifier la récompense' : 'Ajouter une récompense' ?></h1>
    <form method="post" action="index.php?r=admin/recompense-form&id=<?= (int) $id ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Nom
            <input type="text" name="nom" value="<?= e($r['nom']) ?>" data-rules="required|min:3|max:120">
            <small class="error"><?= e($errors['nom'] ?? '') ?></small>
        </label>

        <label>Description
            <textarea name="description" rows="3" data-rules="max:255"><?= e($r['description']) ?></textarea>
            <small class="error"><?= e($errors['description'] ?? '') ?></small>
        </label>

        <label>Coût en points
            <input type="text" name="cout_points" value="<?= e($r['cout_points']) ?>" data-rules="required|number|between:1,100000">
            <small class="error"><?= e($errors['cout_points'] ?? '') ?></small>
        </label>

        <label>Stock
            <input type="text" name="stock" value="<?= e($r['stock']) ?>" data-rules="required|number|between:0,100000">
            <small class="error"><?= e($errors['stock'] ?? '') ?></small>
        </label>

        <label>Catégorie
            <select name="categorie_id">
                <option value="">Aucune</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $r['categorie_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Couleur de la vignette
            <select name="teinte">
                <?php foreach (Recompense::TEINTES as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $r['teinte'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['teinte'] ?? '') ?></small>
        </label>

        <div class="field">
            <strong>Icône</strong>
            <div class="chips">
                <?php foreach (Recompense::ICONES as $i): ?>
                    <label class="cat"><input type="radio" name="icone" value="<?= e($i) ?>" <?= $r['icone'] === $i ? 'checked' : '' ?>> <?= icon($i, 20) ?></label>
                <?php endforeach; ?>
            </div>
            <small class="error"><?= e($errors['icone'] ?? '') ?></small>
        </div>

        <label><input type="checkbox" name="actif" <?= $r['actif'] ? 'checked' : '' ?>> Visible dans le catalogue</label>

        <button class="btn">Enregistrer</button>
        <a class="btn btn-light" href="index.php?r=admin/recompenses">Annuler</a>
    </form>
</section>
