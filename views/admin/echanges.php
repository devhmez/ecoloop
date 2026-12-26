<div class="top">
    <div>
        <h1>Échanges</h1>
        <p class="muted">Valide les demandes, puis remets les récompenses aux citoyens.</p>
    </div>
</div>

<section class="card">
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="admin/echanges">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (Echange::STATUTS as $key => $s): ?>
                <option value="<?= e($key) ?>" <?= $statut === $key ? 'selected' : '' ?>><?= e($s[0]) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr><th>Code</th><th>Citoyen</th><th>Récompense</th><th>Points</th><th>Date</th><th>Statut</th><th></th></tr>
            <?php foreach ($echanges as $x): ?>
                <?php
                $boutons = [];
                if ($x['statut'] === 'en_attente') {
                    $boutons = ['valide' => 'Valider', 'annule' => 'Annuler'];
                } elseif ($x['statut'] === 'valide') {
                    $boutons = ['remis' => 'Marquer remis', 'annule' => 'Annuler'];
                }
                ?>
                <tr>
                    <td><code><?= e($x['code']) ?></code></td>
                    <td><?= e($x['citoyen']) ?><small class="sub"><?= e($x['email']) ?></small></td>
                    <td><?= e($x['recompense']) ?></td>
                    <td><?= formatPoints($x['points_depenses']) ?></td>
                    <td><?= date('d/m/Y', strtotime($x['date_echange'])) ?></td>
                    <td><?= exchangeBadge($x['statut']) ?></td>
                    <td class="actions">
                        <?php foreach ($boutons as $nouveau => $texte): ?>
                            <form method="post" action="index.php?r=admin/echange-status" class="inline">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                                <input type="hidden" name="statut" value="<?= e($nouveau) ?>">
                                <button class="link <?= $nouveau === 'annule' ? 'danger' : '' ?>"><?= e($texte) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($echanges)): ?>
                <tr><td colspan="7" class="empty">Aucun échange.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
