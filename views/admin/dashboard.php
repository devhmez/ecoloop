<section class="hero">
    <div>
        <span class="hero-kicker"><?= e(date('d/m/Y')) ?> · Espace administration</span>
        <h1>Bonjour, <?= e(currentUser()['name']) ?></h1>
        <p>Voici l'état de la plateforme : <?= (int) $users['total'] ?> utilisateurs inscrits.</p>
    </div>
    <div class="hero-actions">
        <a class="btn btn-lime" href="index.php?r=admin/collectes/form">+ Nouvelle collecte</a>
        <a class="btn btn-ghost" href="index.php?r=admin/vehicules/form">+ Ajouter un véhicule</a>
    </div>
</section>

<h2 class="section">Véhicules</h2>
<div class="stats">
    <div class="stat has-icon dark"><i class="stat-icon">🚛</i><div><span>Véhicules</span><strong><?= (int) $vehicules['total'] ?></strong></div></div>
    <div class="stat has-icon"><i class="stat-icon">✅</i><div><span>Disponibles</span><strong><?= (int) $vehicules['Disponible'] ?></strong></div></div>
    <div class="stat has-icon orange"><i class="stat-icon">🚚</i><div><span>En mission</span><strong><?= (int) $vehicules['En mission'] ?></strong></div></div>
    <div class="stat has-icon red"><i class="stat-icon">🔧</i><div><span>En maintenance</span><strong><?= (int) $vehicules['Maintenance'] ?></strong></div></div>
</div>

<h2 class="section">Collectes</h2>
<div class="stats">
    <div class="stat has-icon dark"><i class="stat-icon">♻️</i><div><span>Collectes</span><strong><?= (int) $collectes['total'] ?></strong></div></div>
    <div class="stat has-icon blue"><i class="stat-icon">🕒</i><div><span>En attente</span><strong><?= (int) $collectes['En attente'] ?></strong></div></div>
    <div class="stat has-icon orange"><i class="stat-icon">▶️</i><div><span>En cours</span><strong><?= (int) $collectes['En cours'] ?></strong></div></div>
    <div class="stat has-icon"><i class="stat-icon">🏁</i><div><span>Terminées</span><strong><?= (int) $collectes['Terminée'] ?></strong></div></div>
</div>

<h2 class="section">À suivre</h2>
<div class="stats">
    <div class="stat has-icon red"><i class="stat-icon">✖️</i><div><span>Collectes annulées</span><strong><?= (int) $collectes['Annulée'] ?></strong></div></div>
    <div class="stat has-icon blue"><i class="stat-icon">📌</i><div><span>Sans véhicule</span><strong><?= count($unassigned) ?></strong></div></div>
    <div class="stat has-icon orange"><i class="stat-icon">🚩</i><div><span>Signalements en attente</span><strong><?= $reportsPending ?></strong></div></div>
    <div class="stat has-icon"><i class="stat-icon">🎁</i><div><span>Échanges à valider</span><strong><?= $echangesPending ?></strong></div></div>
</div>

<div class="two-cols">
    <section class="card">
        <h2>Prochaines collectes</h2>
        <div class="table-wrap">
            <table>
                <tr><th>Date</th><th>Adresse</th><th>Véhicule</th><th>Statut</th><th></th></tr>
                <?php foreach ($upcoming as $c): ?>
                    <tr>
                        <td><?= e(formatDate($c['date_collecte'])) ?></td>
                        <td><?= e($c['adresse']) ?><small class="sub"><?= e($c['type_dechet']) ?> · <?= e(formatNumber($c['quantite'])) ?> kg</small></td>
                        <td><?= $c['matricule'] !== null ? e($c['matricule']) : '—' ?></td>
                        <td><?= badgeCollecte($c['statut']) ?></td>
                        <td class="actions"><a href="index.php?r=admin/collectes/show&id=<?= (int) $c['id_collecte'] ?>">Voir</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($upcoming)): ?>
                    <tr><td colspan="5" class="empty">Aucune collecte à venir.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <div>
        <section class="card">
            <h2>À affecter</h2>
            <?php foreach (array_slice($unassigned, 0, 5) as $c): ?>
                <p class="todo">
                    <strong><?= e(formatDate($c['date_collecte'])) ?></strong>
                    <small class="sub"><?= e($c['adresse']) ?></small>
                    <a class="btn btn-light btn-sm" href="index.php?r=admin/collectes/assign&id=<?= (int) $c['id_collecte'] ?>">Affecter un véhicule</a>
                </p>
            <?php endforeach; ?>
            <?php if (empty($unassigned)): ?>
                <p class="muted">Toutes les collectes en attente ont un véhicule.</p>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Déchets collectés (kg)</h2>
            <?php $max = $quantities ? max(array_column($quantities, 'total')) : 0; ?>
            <?php foreach ($quantities as $q): ?>
                <div class="bar-label"><strong><?= e($q['type_dechet']) ?></strong> <span class="muted-inline">· <?= e(formatNumber($q['total'])) ?></span></div>
                <div class="bar"><i style="width: <?= $max > 0 ? (int) round($q['total'] / $max * 100) : 0 ?>%"></i></div>
            <?php endforeach; ?>
            <?php if (empty($quantities)): ?>
                <p class="muted">Aucune collecte terminée pour l'instant.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
