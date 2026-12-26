<div class="top">
    <div>
        <h1><?= $editing ? 'Modifier le signalement ' . e($editing) : 'Signaler un déchet' ?></h1>
        <p class="muted">Un dépôt sauvage ou une poubelle qui déborde ? Préviens l'équipe. Un signalement résolu rapporte <?= Points::SIGNALEMENT ?> points.</p>
    </div>
    <a class="btn btn-light" href="index.php?r=categories">Voir les catégories</a>
</div>

<section class="card">
    <form method="post" action="index.php?r=<?= $editing ? 'report/edit' : 'report' ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= e($editing) ?>">
        <input type="hidden" name="lat" id="lat" value="<?= e($values['lat']) ?>">
        <input type="hidden" name="lng" id="lng" value="<?= e($values['lng']) ?>">

        <div class="half-grid">
            <div>
                <div class="field">
                    <strong>Type de déchet</strong>
                    <input type="hidden" data-rules="choice:cat">
                    <div class="chips">
                        <?php foreach ($categories as $c): ?>
                            <label class="cat" style="--c: <?= e($c['couleur']) ?>">
                                <input type="radio" name="cat" value="<?= (int) $c['id'] ?>" <?= $values['cat'] == $c['id'] ? 'checked' : '' ?>>
                                <?= icon($c['icone'], 16) ?> <?= e($c['nom']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <small class="error"><?= e($errors['cat'] ?? '') ?></small>
                </div>

                <label>Description
                    <textarea name="desc" rows="4" placeholder="Qu'as-tu vu ? Est-ce urgent ?" data-rules="required|min:10"><?= e($values['desc']) ?></textarea>
                    <small class="error"><?= e($errors['desc'] ?? '') ?></small>
                </label>

                <label>Préférence de collecte
                    <select name="pref">
                        <?php foreach (WasteReport::PREFERENCES as $p): ?>
                            <option value="<?= e($p) ?>" <?= $values['pref'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="error"><?= e($errors['pref'] ?? '') ?></small>
                </label>
            </div>

            <div>
                <label>Lieu
                    <input type="text" name="loc" id="loc" value="<?= e($values['loc']) ?>" placeholder="Rue, repère ou quartier" data-rules="required|min:3|max:160">
                    <small class="error"><?= e($errors['loc'] ?? '') ?></small>
                </label>
                <div class="field">
                    <strong>Position sur la carte (facultatif)</strong>
                    <div id="map" class="map"></div>
                    <button type="button" class="btn btn-light btn-sm" id="locate">Utiliser ma position</button>
                </div>
            </div>
        </div>

        <button class="btn"><?= $editing ? 'Enregistrer' : 'Envoyer le signalement' ?></button>
        <?php if ($editing): ?><a class="btn btn-light" href="index.php?r=report">Annuler</a><?php endif; ?>
    </form>
</section>

<section class="card">
    <h2>Mes signalements (<?= count($mine) ?>)</h2>
    <div class="table-wrap">
        <table>
            <tr><th>N°</th><th>Catégorie</th><th>Lieu</th><th>Préférence</th><th>Statut</th><th></th></tr>
            <?php foreach ($mine as $r): ?>
                <tr>
                    <td><strong><?= e($r['id']) ?></strong><small class="sub"><?= e($r['date']) ?></small></td>
                    <td><?= categoryBadge($r) ?></td>
                    <td><?= e($r['loc']) ?></td>
                    <td><?= e($r['pref']) ?></td>
                    <td><?= reportBadge($r['status']) ?></td>
                    <td class="actions">
                        <?php if ($r['status'] === 'Pending'): ?>
                            <a href="index.php?r=report/edit&id=<?= e($r['id']) ?>">Modifier</a>
                            <form method="post" action="index.php?r=report/delete" class="inline" onsubmit="return confirm('Supprimer ce signalement ?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                <button class="link danger">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($mine)): ?>
                <tr><td colspan="6" class="empty">Tu n'as encore rien signalé.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/report-map.js?v=<?= filemtime(__DIR__ . '/../../assets/js/report-map.js') ?>"></script>
