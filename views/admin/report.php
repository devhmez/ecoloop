<div class="top">
    <div>
        <h1>Signalement <?= e($report['id']) ?> <?= reportBadge($report['status']) ?></h1>
        <p class="muted"><?= e($report['date']) ?> · <?= e($report['loc']) ?></p>
    </div>
    <a class="btn btn-light" href="index.php?r=admin/reports">← Retour à la liste</a>
</div>

<section class="card">
    <h2>Informations</h2>
    <div class="info-grid">
        <div><span>Catégorie</span><?= categoryBadge($report) ?></div>
        <div><span>Citoyen</span><strong><?= e($report['by']) ?></strong></div>
        <div><span>Chauffeur</span><strong><?= e($report['driver'] ?? 'Pas encore assigné') ?></strong></div>
        <div><span>Préférence</span><strong><?= e($report['pref']) ?></strong></div>
    </div>
    <span class="label-small">Description</span>
    <p class="note"><?= e($report['desc']) ?></p>
    <?php if ($report['lat'] !== null): ?>
        <a class="btn btn-light btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= $report['lat'] ?>,<?= $report['lng'] ?>">Voir sur la carte</a>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Assigner un chauffeur</h2>
    <form method="post" action="index.php?r=admin/report-assign" class="search" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= e($report['id']) ?>">
        <select name="driver_id">
            <option value="">Choisir un chauffeur…</option>
            <?php foreach ($drivers as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $d['id'] == $report['driver_id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Assigner</button>
    </form>

    <h2>Changer le statut</h2>
    <form method="post" action="index.php?r=admin/report-status" class="search" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= e($report['id']) ?>">
        <select name="status">
            <?php foreach (WasteReport::STATUSES as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $report['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Enregistrer</button>
    </form>

    <form method="post" action="index.php?r=admin/report-delete" onsubmit="return confirm('Supprimer ce signalement ?')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= e($report['id']) ?>">
        <button class="btn btn-danger">Supprimer le signalement</button>
    </form>
</section>
