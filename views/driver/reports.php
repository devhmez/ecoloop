<div class="top">
    <div>
        <h1>Mes missions</h1>
        <p class="muted">Les signalements que l'équipe t'a confiés.</p>
    </div>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <tr><th>N°</th><th>Catégorie</th><th>Lieu</th><th>Description</th><th>Statut</th><th></th></tr>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td><strong><?= e($r['id']) ?></strong><small class="sub"><?= e($r['date']) ?></small></td>
                    <td><?= categoryBadge($r) ?></td>
                    <td><?= e($r['loc']) ?>
                        <?php if ($r['lat'] !== null): ?>
                            <br><a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= $r['lat'] ?>,<?= $r['lng'] ?>">Itinéraire</a>
                        <?php endif; ?>
                    </td>
                    <td><?= e($r['desc']) ?></td>
                    <td><?= reportBadge($r['status']) ?></td>
                    <td class="actions">
                        <?php if ($r['status'] === 'Assigned'): ?>
                            <form method="post" action="index.php?r=driver/done" class="inline">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                <button class="btn btn-sm">Marquer collecté</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($list)): ?>
                <tr><td colspan="6" class="empty">Aucune mission pour le moment.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
