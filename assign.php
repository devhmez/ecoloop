<section class="card narrow">
    <h1>Affecter un véhicule</h1>
    <p class="muted">Collecte n°<?= (int) $c['id_collecte'] ?> · <?= e(formatDate($c['date_collecte'])) ?> · <?= e($c['type_dechet']) ?> · <?= e(formatNumber($c['quantite'])) ?> kg</p>
    <form method="post" action="index.php?r=admin/collectes/assign&id=<?= (int) $c['id_collecte'] ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $c['id_collecte'] ?>">
        <label>Véhicule
            <select name="id_vehicule">
                <option value="">Aucun véhicule (retirer l'affectation)</option>
                <?php foreach ($vehicules as $v):
                    $free = $v['statut'] === 'Disponible';
                    $text = $v['matricule'] . ' · ' . $v['type_vehicule'] . ' ' . $v['modele'] . ' · ' . formatNumber($v['capacite']) . ' kg'
                          . ($free ? ((int) $v['nb_planifiees'] > 0 ? ' · ' . (int) $v['nb_planifiees'] . ' collecte(s) planifiée(s)' : '') : ' (' . $v['statut'] . ')'); ?>
                    <option value="<?= (int) $v['id_vehicule'] ?>"
                        <?= (int) $c['id_vehicule'] === (int) $v['id_vehicule'] ? 'selected' : '' ?>
                        <?= $free ? '' : 'disabled' ?>><?= e($text) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="hint">Les véhicules en mission ou en maintenance ne peuvent pas être choisis.</small>
        </label>
        <button class="btn">Enregistrer l'affectation</button>
        <a class="btn btn-light" href="index.php?r=admin/collectes/show&id=<?= (int) $c['id_collecte'] ?>">Annuler</a>
    </form>
</section>
