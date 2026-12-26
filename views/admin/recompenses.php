<div class="top">
    <div>
        <h1>Récompenses</h1>
        <p class="muted">Le catalogue, le stock et la visibilité.</p>
    </div>
    <a class="btn" href="index.php?r=admin/recompense-form">+ Ajouter une récompense</a>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <tr><th>Récompense</th><th>Catégorie</th><th>Coût</th><th>Stock</th><th>Échangée</th><th>Statut</th><th></th></tr>
            <?php foreach ($recompenses as $r): ?>
                <tr>
                    <td><div class="who"><?= rewardArt($r, 'xs') ?><b><?= e($r['nom']) ?></b></div></td>
                    <td><?= e($r['categorie'] ?? '—') ?></td>
                    <td><?= formatPoints($r['cout_points']) ?> pts</td>
                    <td><?= (int) $r['stock'] ?></td>
                    <td><?= (int) $r['nb_echanges'] ?></td>
                    <td><span class="badge <?= $r['actif'] ? 'ok' : '' ?>"><?= $r['actif'] ? 'Visible' : 'Masquée' ?></span></td>
                    <td class="actions">
                        <a href="index.php?r=admin/recompense-form&id=<?= (int) $r['id'] ?>">Modifier</a>
                        <form method="post" action="index.php?r=admin/recompense-restock" class="inline">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="link">+10 stock</button>
                        </form>
                        <form method="post" action="index.php?r=admin/recompense-toggle" class="inline">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="link"><?= $r['actif'] ? 'Masquer' : 'Afficher' ?></button>
                        </form>
                        <form method="post" action="index.php?r=admin/recompense-delete" class="inline" onsubmit="return confirm('Supprimer cette récompense ?')">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="link danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>
