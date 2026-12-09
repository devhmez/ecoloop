<section class="card narrow">
    <h1><?= $id > 0 ? 'Modifier un quartier' : 'Ajouter un quartier' ?></h1>
    <form method="post" action="index.php?r=admin/district-form&id=<?= $id ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Nom du quartier
            <input type="text" name="name" value="<?= e($d['name']) ?>" data-rules="required|min:2">
            <small class="error"><?= e($errors['name'] ?? '') ?></small>
        </label>

        <label>Jour de collecte
            <select name="collection_day">
                <?php foreach (District::DAYS as $day): ?>
                    <option value="<?= e($day) ?>" <?= $d['collection_day'] === $day ? 'selected' : '' ?>><?= e($day) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['collection_day'] ?? '') ?></small>
        </label>

        <label>Taux de recyclage (%)
            <input type="text" name="recycling_rate" value="<?= e((string) $d['recycling_rate']) ?>" data-rules="required|number|max:100">
            <small class="error"><?= e($errors['recycling_rate'] ?? '') ?></small>
        </label>

        <button class="btn">Enregistrer</button>
        <a class="btn btn-light" href="index.php?r=admin/districts">Annuler</a>
    </form>
</section>