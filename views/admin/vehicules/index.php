<div class="top">
    <div>
        <h1>Véhicules</h1>
        <p class="muted">La flotte utilisée pour les collectes.</p>
    </div>
    <a class="btn" href="index.php?r=admin/vehicules/form">+ Ajouter un véhicule</a>
</div>

<div class="stats">
    <div class="stat"><span>Véhicules</span><strong><?= (int) $stats['total'] ?></strong></div>
    <div class="stat"><span>Disponibles</span><strong><?= (int) $stats['Disponible'] ?></strong></div>
    <div class="stat"><span>En mission</span><strong><?= (int) $stats['En mission'] ?></strong></div>
    <div class="stat"><span>En maintenance</span><strong><?= (int) $stats['Maintenance'] ?></strong></div>
</div>

<section class="card">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="r" value="admin/vehicules">
        <label>Recherche
            <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Matricule ou modèle">
        </label>
        <label>Type
            <select name="type"><option value="">Tous</option><?= selectOptions(TYPES_VEHICULE, $filters['type']) ?></select>
        </label>
        <label>Statut
            <select name="statut"><option value="">Tous</option><?= selectOptions(STATUTS_VEHICULE, $filters['statut']) ?></select>
        </label>
        <div class="filters-buttons">
            <button class="btn">Filtrer</button>
            <a class="btn btn-light" href="index.php?r=admin/vehicules">Réinitialiser</a>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <tr><th>Matricule</th><th>Type / modèle</th><th>Capacité</th><th>Statut</th><th>Collectes</th><th></th></tr>
            <?php foreach ($vehicules as $v): ?>
                <tr>
                    <td><strong><?= e($v['matricule']) ?></strong></td>
                    <td><?= e($v['type_vehicule']) ?><small class="sub"><?= e($v['modele']) ?></small></td>
                    <td><?= e(formatNumber($v['capacite'])) ?> kg</td>
                    <td><?= badgeVehicule($v['statut']) ?></td>
                    <td><?= (int) $v['nb_collectes'] ?></td>
                    <td class="actions">
                        <a href="index.php?r=admin/vehicules/form&id=<?= (int) $v['id_vehicule'] ?>">Modifier</a>
                        <?php if ($v['statut'] !== 'En mission'): ?>
                            <form method="post" action="index.php?r=admin/vehicules/status" class="inline">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $v['id_vehicule'] ?>">
                                <input type="hidden" name="statut" value="<?= $v['statut'] === 'Disponible' ? 'Maintenance' : 'Disponible' ?>">
                                <button class="link"><?= $v['statut'] === 'Disponible' ? 'Maintenance' : 'Rendre disponible' ?></button>
                            </form>
                        <?php endif; ?>
                        <?php if ((int) $v['nb_collectes'] === 0): ?>
                            <form method="post" action="index.php?r=admin/vehicules/delete" class="inline" onsubmit="return confirm('Supprimer ce véhicule ?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $v['id_vehicule'] ?>">
                                <button class="link danger">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($vehicules)): ?>
                <tr><td colspan="6" class="empty">Aucun véhicule trouvé.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
