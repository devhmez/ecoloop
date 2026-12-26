<div class="top">
    <div>
        <h1>Quartiers</h1>
        <p class="muted">Ajoute, modifie ou supprime les quartiers.</p>
    </div>
    <a class="btn" href="index.php?r=admin/district-form">+ Ajouter un quartier</a>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <tr><th>Quartier</th><th>Collecte</th><th>Recyclage</th><th>Citoyens</th><th>EcoPoints</th><th></th></tr>
            <?php foreach ($districts as $d): ?>
                <tr>
                    <td><strong><?= e($d['name']) ?></strong></td>
                    <td><?= e($d['collection_day']) ?></td>
                    <td><?= (int) $d['recycling_rate'] ?>%</td>
                    <td><?= (int) $d['citizens'] ?></td>
                    <td><?= (int) $d['points'] ?></td>
                    <td class="actions">
                        <a href="index.php?r=admin/district-form&id=<?= (int) $d['id'] ?>">Modifier</a>
                        <form method="post" action="index.php?r=admin/district-delete" class="inline" onsubmit="return confirm('Supprimer ce quartier ?')">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button class="link danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($districts)): ?>
                <tr><td colspan="6">Aucun quartier. Ajoute le premier.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
