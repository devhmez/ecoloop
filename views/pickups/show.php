<div class="top">
    <div>
        <h1>Demande n°<?= (int) $c['id_collecte'] ?> <?= badgeCollecte($c['statut']) ?></h1>
        <p class="muted"><?= e(formatDate($c['date_collecte'])) ?> · <?= e($c['adresse']) ?></p>
    </div>
    <a class="btn btn-light" href="index.php?r=pickups">← Mes collectes</a>
</div>

<section class="card">
    <?php require __DIR__ . '/../partials/collecte_steps.php'; ?>
    <h2>Informations</h2>
    <div class="info-grid">
        <div><span>Date et heure</span><strong><?= e(formatDate($c['date_collecte'])) ?></strong></div>
        <div><span>Type de déchet</span><strong><?= e($c['type_dechet']) ?></strong></div>
        <div><span>Quantité estimée</span><strong><?= e(formatNumber($c['quantite'])) ?> kg</strong></div>
        <div><span>Adresse</span><strong><?= e($c['adresse']) ?></strong></div>
        <div><span>Véhicule</span><strong><?= $c['id_vehicule'] !== null ? e($c['matricule']) . ' · ' . e($c['type_vehicule']) : 'Pas encore affecté' ?></strong></div>
    </div>
    <span class="label-small">Description</span>
    <p class="note"><?= $c['description'] !== null && $c['description'] !== '' ? e($c['description']) : 'Aucune description.' ?></p>

    <?php if ($c['statut'] === 'En attente'): ?>
        <form method="post" action="index.php?r=pickups/cancel" class="inline" onsubmit="return confirm('Annuler cette demande ?')">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $c['id_collecte'] ?>">
            <button class="btn btn-danger">Annuler ma demande</button>
        </form>
    <?php else: ?>
        <p class="muted small">Une demande ne peut être annulée que tant qu'elle est « En attente ».</p>
    <?php endif; ?>
</section>
