<div class="top">
    <div>
        <h1>Mes échanges</h1>
        <p class="muted">Suis tes récompenses et l'historique de tes points.</p>
    </div>
    <a class="btn" href="index.php?r=recompenses">Voir le catalogue</a>
</div>

<section class="card">
    <h2>Mes récompenses</h2>
    <div class="table-wrap">
        <table>
            <tr><th>Récompense</th><th>Code</th><th>Points</th><th>Date</th><th>Statut</th><th></th></tr>
            <?php foreach ($echanges as $x): ?>
                <tr>
                    <td><div class="who"><?= rewardArt($x, 'xs') ?> <?= e($x['recompense']) ?></div></td>
                    <td><code><?= e($x['code']) ?></code></td>
                    <td><?= formatPoints($x['points_depenses']) ?></td>
                    <td><?= date('d/m/Y', strtotime($x['date_echange'])) ?></td>
                    <td><?= exchangeBadge($x['statut']) ?></td>
                    <td class="actions">
                        <?php if ($x['statut'] === 'en_attente'): ?>
                            <form method="post" action="index.php?r=echanges/cancel" class="inline" onsubmit="return confirm('Annuler cet échange et récupérer tes points ?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                                <button class="link danger">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($echanges)): ?>
                <tr><td colspan="6" class="empty">Tu n'as pas encore échangé de points.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="card">
    <h2>Historique de mes points</h2>
    <div class="table-wrap">
        <table>
            <tr><th>Opération</th><th>Date</th><th>Points</th></tr>
            <?php foreach ($historique as $h): ?>
                <tr>
                    <td><?= e($h['description']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($h['date_operation'])) ?></td>
                    <td class="<?= $h['points'] > 0 ? 'plus' : 'minus' ?>"><?= $h['points'] > 0 ? '+' : '' ?><?= formatPoints($h['points']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($historique)): ?>
                <tr><td colspan="3" class="empty">Aucune opération pour le moment.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
