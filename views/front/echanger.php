<section class="card narrow">
    <h1>Confirmer l'échange</h1>
    <div class="who">
        <?= rewardArt($r, 'sm') ?>
        <div><b><?= e($r['nom']) ?></b><small><?= e($r['description']) ?></small></div>
    </div>
    <table class="summary">
        <tr><td>Coût</td><td><?= formatPoints($r['cout_points']) ?> pts</td></tr>
        <tr><td>Mon solde</td><td><?= formatPoints($me['points']) ?> pts</td></tr>
        <tr><td>Solde après l'échange</td><td><strong><?= formatPoints($me['points'] - $r['cout_points']) ?> pts</strong></td></tr>
    </table>
    <p class="muted">Tu recevras un code à présenter au point partenaire. Tant que l'échange est en attente, tu peux l'annuler.</p>
    <form method="post" action="index.php?r=echanger&id=<?= (int) $r['id'] ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <button class="btn">Confirmer</button>
        <a class="btn btn-light" href="index.php?r=recompenses">Annuler</a>
    </form>
</section>
