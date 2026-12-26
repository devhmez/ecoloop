<div class="top">
    <div>
        <h1>Mes avis</h1>
        <p class="muted">Note la collecte dans ton quartier. Un seul avis par quartier.</p>
    </div>
    <?php if ($canAdd): ?>
        <a class="btn" href="index.php?r=review-form">+ Donner mon avis sur <?= e($me['district']) ?></a>
    <?php elseif ($me['district_id'] === null): ?>
        <a class="btn btn-light" href="index.php?r=space">Choisir mon quartier</a>
    <?php endif; ?>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <tr><th>Quartier</th><th>Note</th><th>Commentaire</th><th>Date</th><th>Statut</th><th></th></tr>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><a href="index.php?r=district&id=<?= (int) $r['district_id'] ?>"><?= e($r['district']) ?></a></td>
                    <td><span class="stars"><?= stars((int) $r['note']) ?></span></td>
                    <td><?= nl2br(e($r['commentaire'])) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
                    <td><span class="badge <?= $r['status'] === 'visible' ? 'actif' : 'suspendu' ?>"><?= $r['status'] === 'visible' ? 'visible' : 'masqué' ?></span></td>
                    <td class="actions">
                        <a href="index.php?r=review-form&id=<?= (int) $r['id'] ?>">Modifier</a>
                        <form method="post" action="index.php?r=review-delete" class="inline" onsubmit="return confirm('Supprimer ton avis ?')">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="link danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($reviews)): ?>
                <tr><td colspan="6">Tu n'as pas encore donné d'avis.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>