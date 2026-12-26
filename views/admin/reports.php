<div class="top">
    <div>
        <h1>Signalements</h1>
        <p class="muted">Examine les signalements des citoyens et assigne un chauffeur.</p>
    </div>
</div>

<div class="stats">
    <?php foreach (WasteReport::STATUSES as $key => $label): ?>
        <div class="stat"><span><?= e($label) ?></span><strong><?= WasteReport::countBy($key) ?></strong></div>
    <?php endforeach; ?>
</div>

<section class="card">
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="admin/reports">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Rechercher par numéro, lieu, citoyen ou catégorie">
        <select name="status">
            <option value="">Tous les statuts</option>
            <?php foreach (WasteReport::STATUSES as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr><th>N°</th><th>Catégorie</th><th>Lieu</th><th>Citoyen</th><th>Chauffeur</th><th>Statut</th><th></th></tr>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td><strong><?= e($r['id']) ?></strong><small class="sub"><?= e($r['date']) ?></small></td>
                    <td><?= categoryBadge($r) ?></td>
                    <td><?= e($r['loc']) ?></td>
                    <td><?= e($r['by']) ?></td>
                    <td><?= e($r['driver'] ?? '—') ?></td>
                    <td><?= reportBadge($r['status']) ?></td>
                    <td class="actions"><a href="index.php?r=admin/report&id=<?= e($r['id']) ?>">Voir</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($list)): ?>
                <tr><td colspan="7" class="empty">Aucun signalement trouvé.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
