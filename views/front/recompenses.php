<div class="top">
    <div>
        <h1>Récompenses</h1>
        <p class="muted">Gagne des EcoPoints en triant, puis échange-les contre des objets utiles.</p>
    </div>
    <a class="btn btn-light" href="index.php?r=echanges">Mes échanges</a>
</div>

<div class="half-grid">
    <section class="wallet">
        <span>Mes EcoPoints</span>
        <strong><?= formatPoints($me['points']) ?> pts</strong>
        <?php if ($next): ?>
            <p>Prochaine récompense : <?= e($next['nom']) ?>, encore <?= formatPoints($next['cout_points'] - $me['points']) ?> pts</p>
            <div class="bar"><i style="width: <?= (int) ($me['points'] / $next['cout_points'] * 100) ?>%"></i></div>
        <?php else: ?>
            <p>Tu peux t'offrir toutes les récompenses disponibles.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Classement</h2>
        <ol class="board">
            <?php foreach ($top as $i => $t): ?>
                <li class="<?= $t['id'] == $me['id'] ? 'me-row' : '' ?>">
                    <span><?= $i + 1 ?></span>
                    <span class="avatar"><?= e(initials($t['name'])) ?></span>
                    <b><?= e(shortName($t['name'])) ?></b>
                    <em><?= formatPoints($t['points']) ?> pts</em>
                </li>
            <?php endforeach; ?>
        </ol>
        <a href="index.php?r=ranking">Voir tout le classement</a>
    </section>
</div>

<section class="card">
    <h2>Mes succès</h2>
    <div class="reward-grid">
        <?php foreach ($badges as $b): ?>
            <div class="achievement <?= $b['progression'] == 100 ? 'earned' : '' ?>">
                <span class="achievement-icon"><?= icon($b['icone'], 22) ?></span>
                <div>
                    <b><?= e($b['titre']) ?></b>
                    <small class="sub"><?= e($b['description']) ?></small>
                    <div class="bar"><i style="width: <?= (int) $b['progression'] ?>%"></i></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="card">
    <h2>Catalogue</h2>
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="recompenses">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Rechercher une récompense">
        <select name="cat">
            <option value="0">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $categorieId == $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="tri">
            <option value="">Points croissants</option>
            <option value="cout_desc" <?= $tri === 'cout_desc' ? 'selected' : '' ?>>Points décroissants</option>
            <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom (A-Z)</option>
        </select>
        <button class="btn">Filtrer</button>
    </form>

    <?php if (empty($recompenses)): ?>
        <p class="muted">Aucune récompense ne correspond à ta recherche.</p>
    <?php endif; ?>
    <div class="reward-grid">
        <?php foreach ($recompenses as $r): ?>
            <article class="reward">
                <?= rewardArt($r) ?>
                <h3><?= e($r['nom']) ?></h3>
                <p><?= e($r['description']) ?></p>
                <small class="sub"><?= (int) $r['stock'] ?> en stock</small>
                <div class="reward-foot">
                    <b><?= formatPoints($r['cout_points']) ?> pts</b>
                    <?php if ($r['stock'] < 1): ?>
                        <span class="badge bad">Rupture de stock</span>
                    <?php elseif ($me['points'] < $r['cout_points']): ?>
                        <span class="badge">Encore <?= formatPoints($r['cout_points'] - $me['points']) ?> pts</span>
                    <?php else: ?>
                        <a class="btn btn-sm" href="index.php?r=echanger&id=<?= (int) $r['id'] ?>">Échanger</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
