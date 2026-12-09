<section class="card narrow">
    <h1>Modifier un scan</h1>
    <p class="muted">Scan de <strong><?= e($scan['citoyen']) ?></strong>. Si l'IA s'est trompée, choisis le bon matériau : les points du citoyen seront ajustés.</p>
    <form method="post" action="index.php?r=admin/scan-form&id=<?= (int) $scan['id'] ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Objet reconnu
            <input type="text" name="objet" value="<?= e($scan['objet']) ?>" data-rules="required|min:2">
            <small class="error"><?= e($errors['objet'] ?? '') ?></small>
        </label>

        <label>Matériau
            <select name="materiau_id" data-rules="required">
                <option value="">Choisir un matériau</option>
                <?php foreach ($materiaux as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) $scan['materiau_id'] === (int) $m['id'] ? 'selected' : '' ?>>
                        <?= e($m['nom']) ?> (<?= (int) $m['points'] ?> pts)
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['materiau_id'] ?? '') ?></small>
        </label>

        <button class="btn">Enregistrer</button>
        <a class="btn btn-light" href="index.php?r=admin/scans">Annuler</a>
    </form>
</section>
