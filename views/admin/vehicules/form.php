<section class="card narrow">
    <h1><?= $id > 0 ? 'Modifier le véhicule' : 'Ajouter un véhicule' ?></h1>
    <form method="post" action="index.php?r=admin/vehicules/form&id=<?= (int) $id ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Matricule
            <input type="text" name="matricule" value="<?= e($values['matricule']) ?>" placeholder="210 TUN 1458" data-rules="required|max:20">
            <small class="error"><?= e($errors['matricule'] ?? '') ?></small>
        </label>

        <label>Type de véhicule
            <select name="type_vehicule" data-rules="required">
                <option value="">Choisir un type…</option>
                <?= selectOptions(TYPES_VEHICULE, $values['type_vehicule']) ?>
            </select>
            <small class="error"><?= e($errors['type_vehicule'] ?? '') ?></small>
        </label>

        <label>Modèle
            <input type="text" name="modele" value="<?= e($values['modele']) ?>" placeholder="Renault Master" data-rules="required|max:100">
            <small class="error"><?= e($errors['modele'] ?? '') ?></small>
        </label>

        <label>Capacité (kg)
            <input type="text" name="capacite" value="<?= e($values['capacite']) ?>" placeholder="900" data-rules="required|positive">
            <small class="error"><?= e($errors['capacite'] ?? '') ?></small>
        </label>

        <?php if ($locked): ?>
            <p class="muted">Statut : <?= badgeVehicule('En mission') ?> il change quand la collecte en cours est terminée ou annulée.</p>
        <?php else: ?>
            <label>Statut
                <select name="statut"><?= selectOptions(['Disponible', 'Maintenance'], $values['statut']) ?></select>
                <small class="error"><?= e($errors['statut'] ?? '') ?></small>
            </label>
        <?php endif; ?>

        <button class="btn">Enregistrer</button>
        <a class="btn btn-light" href="index.php?r=admin/vehicules">Annuler</a>
    </form>
</section>
