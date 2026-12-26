<div class="top">
    <div>
        <h1>Mes collectes</h1>
        <p class="muted">Demande une collecte à domicile et suis son avancement. Une collecte terminée rapporte <?= Points::COLLECTE ?> points.</p>
    </div>
    <a class="btn" href="index.php?r=pickups/new">+ Demander une collecte</a>
</div>

<div class="stats">
    <div class="stat"><span>Mes demandes</span><strong><?= (int) $stats['total'] ?></strong></div>
    <div class="stat"><span>En attente</span><strong><?= (int) $stats['En attente'] ?></strong></div>
    <div class="stat"><span>En cours</span><strong><?= (int) $stats['En cours'] ?></strong></div>
    <div class="stat"><span>Terminées</span><strong><?= (int) $stats['Terminée'] ?></strong></div>
</div>

<section class="card">
    <?php
    $route = 'pickups';
    require __DIR__ . '/../partials/collecte_filters.php';
    ?>
    <div class="table-wrap">
        <table>
            <tr><th>N°</th><th>Date</th><th>Adresse</th><th>Déchet</th><th>Statut</th><th></th></tr>
            <?php foreach ($collectes as $c): ?>
                <tr>
                    <td><?= (int) $c['id_collecte'] ?></td>
                    <td><?= e(formatDate($c['date_collecte'])) ?></td>
                    <td><?= e($c['adresse']) ?></td>
                    <td><?= e($c['type_dechet']) ?><small class="sub"><?= e(formatNumber($c['quantite'])) ?> kg</small></td>
                    <td><?= badgeCollecte($c['statut']) ?></td>
                    <td class="actions"><a href="index.php?r=pickups/show&id=<?= (int) $c['id_collecte'] ?>">Voir</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($collectes)): ?>
                <tr><td colspan="6" class="empty">Aucune demande trouvée.</td></tr>
            <?php endif; ?>
        </table>
    </div>
    <?= paginationLinks($paging['pages'], $paging['page']) ?>
</section>
