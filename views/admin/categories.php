<div class="top">
    <div>
        <h1>Catégories de déchets</h1>
        <p class="muted">Les types de déchets que les citoyens peuvent signaler.</p>
    </div>
    <a class="btn" href="index.php?r=admin/category-form">+ Ajouter une catégorie</a>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <tr><th>Catégorie</th><th>Description</th><th>Signalements</th><th></th></tr>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= categoryBadge($c) ?></td>
                    <td><?= e($c['description']) ?></td>
                    <td><?= (int) $c['total'] ?></td>
                    <td class="actions">
                        <a href="index.php?r=admin/category-form&id=<?= (int) $c['id'] ?>">Modifier</a>
                        <form method="post" action="index.php?r=admin/category-delete" class="inline" onsubmit="return confirm('Supprimer cette catégorie ?')">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button class="link danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>
