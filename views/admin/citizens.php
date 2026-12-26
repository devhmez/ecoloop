<div class="top">
    <div>
        <h1>Citoyens</h1>
        <p class="muted"><?= count($citizens) ?> citoyen(s) affiché(s). Suspends ou réactive un compte en un clic.</p>
    </div>
</div>

<section class="card">
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="admin/citizens">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Rechercher par nom, email ou quartier">
        <select name="district">
            <option value="0">Tous les quartiers</option>
            <?php foreach ($districts as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $districtId === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="actif" <?= $status === 'actif' ? 'selected' : '' ?>>Actifs</option>
            <option value="suspendu" <?= $status === 'suspendu' ? 'selected' : '' ?>>Suspendus</option>
        </select>
        <button class="btn">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr><th>Citoyen</th><th>Quartier</th><th>EcoPoints</th><th>Signalements</th><th>Inscrit le</th><th>Statut</th><th></th></tr>
            <?php foreach ($citizens as $c): ?>
                <tr>
                    <td class="who">
                        <span class="avatar"><?= e(initials($c['name'])) ?></span>
                        <div><?= e($c['name']) ?><small><?= e($c['email']) ?></small></div>
                    </td>
                    <td><?php if ($c['district']): ?><a href="index.php?r=admin/citizens&district=<?= (int) array_column($districts, 'id', 'name')[$c['district']] ?>"><?= e($c['district']) ?></a><?php else: ?>—<?php endif; ?></td>
                    <td><?= (int) $c['points'] ?></td>
                    <td><?= (int) $c['reports'] ?></td>
                    <td><?= e(date('d/m/Y', strtotime($c['created_at']))) ?></td>
                    <td><span class="badge <?= e($c['status']) ?>"><?= e($c['status']) ?></span></td>
                    <td class="actions">
                        <form method="post" action="index.php?r=admin/toggle" class="inline">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="district" value="<?= $districtId ?>">
                            <input type="hidden" name="status" value="<?= e($status) ?>">
                            <button class="link <?= $c['status'] === 'actif' ? 'danger' : '' ?>"><?= $c['status'] === 'actif' ? 'Suspendre' : 'Réactiver' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($citizens)): ?>
                <tr><td colspan="7">Aucun citoyen ne correspond. Efface la recherche ou change un filtre.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
