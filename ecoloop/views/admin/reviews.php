<div class="top">
    <div>
        <h1>Avis</h1>
        <p class="muted"><?= count($reviews) ?> avis affiché(s). Masque ou supprime un avis inapproprié.</p>
    </div>
</div>

<section class="card">
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="admin/reviews">
        <select name="district">
            <option value="0">Tous les quartiers</option>
            <?php foreach ($districts as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $districtId === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="visible" <?= $status === 'visible' ? 'selected' : '' ?>>Visibles</option>
            <option value="masque" <?= $status === 'masque' ? 'selected' : '' ?>>Masqués</option>
        </select>
        <button class="btn">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr><th>Citoyen</th><th>Quartier</th><th>Note</th><th>Commentaire</th><th>Statut</th><th></th></tr>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><?= e($r['author']) ?></td>
                    <td><?= e($r['district']) ?></td>
                    <td><span class="stars"><?= stars((int) $r['note']) ?></span></td>
                    <td><?= nl2br(e($r['commentaire'])) ?></td>
                    <td><span class="badge <?= $r['status'] === 'visible' ? 'actif' : 'suspendu' ?>"><?= $r['status'] === 'visible' ? 'visible' : 'masqué' ?></span></td>
                    <td class="actions">
                        <form method="post" action="index.php?r=admin/review-toggle" class="inline">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="link"><?= $r['status'] === 'visible' ? 'Masquer' : 'Afficher' ?></button>
                        </form>
                        <form method="post" action="index.php?r=admin/review-delete" class="inline" onsubmit="return confirm('Supprimer cet avis ?')">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="link danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($reviews)): ?>
                <tr><td colspan="6">Aucun avis ne correspond.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>