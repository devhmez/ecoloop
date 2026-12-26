<?php $iconNames = ['bottle' => 'Bouteille', 'file' => 'Papier', 'glass' => 'Verre', 'can' => 'Canette', 'leaf' => 'Feuille', 'laptop' => 'Ordinateur', 'recycle' => 'Recyclage']; ?>
<section class="card narrow">
    <h1><?= $id > 0 ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?></h1>
    <form method="post" action="index.php?r=admin/category-form&id=<?= (int) $id ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Nom
            <input type="text" name="nom" value="<?= e($c['nom']) ?>" data-rules="required|min:2|max:40">
            <small class="error"><?= e($errors['nom'] ?? '') ?></small>
        </label>

        <label>Couleur
            <input type="color" name="couleur" value="<?= e($c['couleur']) ?>">
            <small class="error"><?= e($errors['couleur'] ?? '') ?></small>
        </label>

        <label>Icône
            <select name="icone">
                <?php foreach (Category::ICONS as $i): ?>
                    <option value="<?= e($i) ?>" <?= $c['icone'] === $i ? 'selected' : '' ?>><?= e($iconNames[$i]) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['icone'] ?? '') ?></small>
        </label>

        <label>Description
            <textarea name="description" rows="3" data-rules="max:200"><?= e($c['description']) ?></textarea>
            <small class="error"><?= e($errors['description'] ?? '') ?></small>
        </label>

        <button class="btn">Enregistrer</button>
        <a class="btn btn-light" href="index.php?r=admin/categories">Annuler</a>
    </form>
</section>
