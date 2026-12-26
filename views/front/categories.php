<div class="top">
    <div>
        <h1>Catégories de déchets</h1>
        <p class="muted">Les types de déchets que tu peux signaler.</p>
    </div>
    <a class="btn" href="index.php?r=report">Signaler un déchet</a>
</div>

<div class="district-grid">
    <?php foreach ($categories as $c): ?>
        <article class="card district">
            <div><?= categoryBadge($c) ?></div>
            <p><?= e($c['description']) ?></p>
            <small class="sub"><?= (int) $c['total'] ?> signalement(s)</small>
        </article>
    <?php endforeach; ?>
</div>
