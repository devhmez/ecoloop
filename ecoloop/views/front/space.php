<div class="top">
    <div>
        <h1>Bonjour <?= e(explode(' ', $me['name'])[0]) ?> 👋</h1>
        <p class="muted">Voici ton espace EcoLoop.</p>
    </div>
</div>

<div class="stats">
    <div class="stat"><span>EcoPoints</span><strong><?= (int) $me['points'] ?></strong></div>
    <div class="stat"><span>Signalements</span><strong><?= (int) $me['reports'] ?></strong></div>
    <div class="stat"><span>Rang en ville</span><strong>#<?= $rank ?></strong></div>
    <div class="stat"><span>Rang dans le quartier</span><strong><?= $rankInDistrict !== null ? '#' . $rankInDistrict : '—' ?></strong></div>
</div>

<section class="card">
    <h2>Mon quartier : <?= $district ? e($district['name']) : 'aucun' ?></h2>
    <form method="post" action="index.php?r=space" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <label>Quartier
            <select name="district_id">
                <option value="">— Aucun —</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (int) $me['district_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['district'] ?? '') ?></small>
        </label>
        <button class="btn">Enregistrer</button>
    </form>
</section>