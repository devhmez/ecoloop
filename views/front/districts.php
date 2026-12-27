<div class="top">
    <div>
        <h1>Quartiers</h1>
        <p class="muted">Recyclage et jour de collecte de chaque quartier.</p>
    </div>
</div>

<div class="district-grid">
    <?php foreach ($districts as $d): ?>
        <article class="card district">
            <h2><?= e($d['name']) ?></h2>
            <div class="rate-row"><span>Citoyens</span><b><?= (int) $d['citizens'] ?></b></div>
            <div class="rate-row"><span>Jour de collecte</span><b><?= e($d['collection_day']) ?></b></div>
            <div class="rate-row"><span>Note des habitants</span><b><?= $d['avg_note'] !== null ? number_format((float) $d['avg_note'], 1, ',') . ' / 5' : '—' ?></b></div>
            <div class="rate-row"><span>Taux de recyclage</span><b><?= (int) $d['recycling_rate'] ?>%</b></div>
            <div class="bar"><i style="width: <?= (int) $d['recycling_rate'] ?>%"></i></div>
            <a class="btn btn-light" href="index.php?r=district&id=<?= (int) $d['id'] ?>">Voir le quartier</a>
        </article>
    <?php endforeach; ?>
    <?php if (empty($districts)): ?>
        <p class="muted">Aucun quartier pour le moment.</p>
    <?php endif; ?>
</div>
