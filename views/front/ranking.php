<div class="top">
    <div>
        <h1>Citoyens</h1>
        <p class="muted">Le classement des citoyens par EcoPoints.</p>
    </div>
</div>

<section class="card">
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="ranking">
        <select name="district">
            <option value="0">Tous les quartiers</option>
            <?php foreach ($districts as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $districtId === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr><th>#</th><th>Citoyen</th><th>Quartier</th><th>EcoPoints</th></tr>
            <?php foreach ($top as $i => $c): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e(shortName($c['name'])) ?></td>
                    <td><?= e($c['district'] ?? '—') ?></td>
                    <td><?= (int) $c['points'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($top)): ?>
                <tr><td colspan="4">Aucun citoyen à afficher.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
