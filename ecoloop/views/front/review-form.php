<section class="card narrow">
    <h1><?= $id > 0 ? 'Modifier mon avis' : 'Donner mon avis' ?></h1>
    <p class="muted">Quartier : <strong><?= e($r['district']) ?></strong></p>
    <form method="post" action="index.php?r=review-form&id=<?= (int) $id ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Note
            <select name="note" data-rules="required">
                <option value="">— Choisir —</option>
                <?php for ($n = 5; $n >= 1; $n--): ?>
                    <option value="<?= $n ?>" <?= (string) $r['note'] === (string) $n ? 'selected' : '' ?>><?= $n ?> / 5</option>
                <?php endfor; ?>
            </select>
            <small class="error"><?= e($errors['note'] ?? '') ?></small>
        </label>

        <label>Commentaire
            <textarea name="commentaire" rows="5" data-rules="required|min:10|maxlen:500"><?= e($r['commentaire']) ?></textarea>
            <small class="error"><?= e($errors['commentaire'] ?? '') ?></small>
        </label>

        <button class="btn">Enregistrer</button>
        <a class="btn btn-light" href="index.php?r=reviews">Annuler</a>
    </form>
</section>