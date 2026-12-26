<div class="top">
    <div>
        <h1>Collectes</h1>
        <p class="muted"><?= (int) $total ?> collecte(s) trouvée(s).</p>
    </div>
    <a class="btn" href="index.php?r=admin/collectes/form">+ Nouvelle collecte</a>
</div>

<section class="card">
    <?php
    $route = 'admin/collectes';
    require __DIR__ . '/../../partials/collecte_filters.php';
    ?>
    <div class="table-wrap">
        <table>
            <tr><th>N°</th><th>Date</th><th>Adresse</th><th>Déchet</th><th>Véhicule</th><th>Statut</th><th></th></tr>
            <?php foreach ($collectes as $c): ?>
                <tr>
                    <td><?= (int) $c['id_collecte'] ?></td>
                    <td><?= e(formatDate($c['date_collecte'])) ?></td>
                    <td><?= e($c['adresse']) ?></td>
                    <td><?= e($c['type_dechet']) ?><small class="sub"><?= e(formatNumber($c['quantite'])) ?> kg</small></td>
                    <td><?= $c['matricule'] !== null ? e($c['matricule']) : '—' ?></td>
                    <td><?= badgeCollecte($c['statut']) ?></td>
                    <td class="actions"><a href="index.php?r=admin/collectes/show&id=<?= (int) $c['id_collecte'] ?>">Voir</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($collectes)): ?>
                <tr><td colspan="7" class="empty">Aucune collecte trouvée.</td></tr>
            <?php endif; ?>
        </table>
    </div>
    <?= paginationLinks($paging['pages'], $paging['page']) ?>
</section>
