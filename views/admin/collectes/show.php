<div class="top">
    <div>
        <h1>Collecte n°<?= (int) $c['id_collecte'] ?> <?= badgeCollecte($c['statut']) ?></h1>
        <p class="muted"><?= e(formatDate($c['date_collecte'])) ?> · <?= e($c['adresse']) ?></p>
    </div>
    <a class="btn btn-light" href="index.php?r=admin/collectes">← Retour à la liste</a>
</div>

<section class="card">
    <?php require __DIR__ . '/../../partials/collecte_steps.php'; ?>
    <h2>Informations</h2>
    <div class="info-grid">
        <div><span>Type de déchet</span><strong><?= e($c['type_dechet']) ?></strong></div>
        <div><span>Quantité estimée</span><strong><?= e(formatNumber($c['quantite'])) ?> kg</strong></div>
        <div><span>Adresse</span><strong><?= e($c['adresse']) ?></strong></div>
        <div><span>Demandée par</span><strong><?= e($c['demandeur'] ?? 'Administration') ?></strong></div>
    </div>
    <span class="label-small">Description</span>
    <p class="note"><?= $c['description'] ? e($c['description']) : 'Aucune description.' ?></p>
</section>

<section class="card">
    <h2>Véhicule</h2>
    <?php if ($c['id_vehicule'] !== null): ?>
        <div class="info-grid">
            <div><span>Matricule</span><strong><?= e($c['matricule']) ?></strong></div>
            <div><span>Modèle</span><strong><?= e($c['type_vehicule']) ?> · <?= e($c['modele']) ?></strong></div>
            <div><span>Capacité</span><strong><?= e(formatNumber($c['capacite'])) ?> kg</strong></div>
            <div><span>Statut</span><?= badgeVehicule($c['statut_vehicule']) ?></div>
        </div>
    <?php else: ?>
        <p class="muted">Aucun véhicule affecté.</p>
    <?php endif; ?>
    <?php if ($c['statut'] === 'En attente'): ?>
        <a class="btn btn-light" href="index.php?r=admin/collectes/assign&id=<?= (int) $c['id_collecte'] ?>"><?= $c['id_vehicule'] !== null ? 'Changer de véhicule' : 'Affecter un véhicule' ?></a>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Actions</h2>
    <?php $labels = ['En cours' => 'Démarrer la collecte', 'Terminée' => 'Marquer comme terminée', 'Annulée' => 'Annuler la collecte']; ?>
    <div class="btn-row">
        <?php foreach (TRANSITIONS_COLLECTE[$c['statut']] as $next): ?>
            <form method="post" action="index.php?r=admin/collectes/status" class="inline">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="id" value="<?= (int) $c['id_collecte'] ?>">
                <input type="hidden" name="statut" value="<?= e($next) ?>">
                <button class="btn <?= $next === 'Annulée' ? 'btn-danger' : '' ?>"><?= e($labels[$next]) ?></button>
            </form>
        <?php endforeach; ?>
        <?php if ($c['statut'] === 'En attente' || $c['statut'] === 'En cours'): ?>
            <a class="btn btn-light" href="index.php?r=admin/collectes/form&id=<?= (int) $c['id_collecte'] ?>">Modifier</a>
        <?php endif; ?>
        <?php if ($c['statut'] !== 'En cours'): ?>
            <form method="post" action="index.php?r=admin/collectes/delete" class="inline" onsubmit="return confirm('Supprimer cette collecte ?')">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="id" value="<?= (int) $c['id_collecte'] ?>">
                <button class="btn btn-danger">Supprimer</button>
            </form>
        <?php endif; ?>
    </div>
</section>
