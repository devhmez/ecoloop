<div class="top">
    <div>
        <h1><?= e($district['name']) ?></h1>
        <p class="muted">Collecte le <?= e(mb_strtolower($district['collection_day'])) ?> · taux de recyclage <?= (int) $district['recycling_rate'] ?>%</p>
    </div>
    <a class="btn btn-light" href="index.php?r=districts">← Tous les quartiers</a>
</div>

<section class="card">
    <h2>Meilleurs citoyens du quartier</h2>
    <div class="table-wrap">
        <table>
            <tr><th>#</th><th>Citoyen</th><th>EcoPoints</th></tr>
            <?php foreach ($top as $i => $c): ?>
                <tr>
                    <td><span class="rank"><?= $i + 1 ?></span></td>
                    <td class="who"><span class="avatar"><?= e(initials($c['name'])) ?></span><?= e(shortName($c['name'])) ?></td>
                    <td><?= (int) $c['points'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($top)): ?>
                <tr><td colspan="3">Aucun citoyen actif dans ce quartier.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
<section class="card spaced">
    <h2>Avis des habitants<?= $district['avg_note'] !== null ? ' · ' . number_format((float) $district['avg_note'], 1, ',') . ' / 5' : '' ?></h2>
    <?php foreach ($reviews as $r): ?>
        <div class="review">
            <span class="stars"><?= stars((int) $r['note']) ?></span> <strong><?= e(shortName($r['author'])) ?></strong>
            <p><?= nl2br(e($r['commentaire'])) ?></p>
        </div>
    <?php endforeach; ?>
    <?php if (empty($reviews)): ?>
        <p class="muted">Aucun avis pour le moment.</p>
    <?php endif; ?>
</section>