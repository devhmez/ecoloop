<?php include __DIR__ . '/_style.php'; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="top">
    <div>
        <h1>Centres de recyclage</h1>
        <p class="muted">Trouve où déposer chaque matière, et le centre le plus proche de toi.</p>
    </div>
</div>

<section class="card">
    <form method="get" action="index.php" class="search">
        <input type="hidden" name="r" value="centres">
        <?php if ($f['cat'] !== ''): ?><input type="hidden" name="cat" value="<?= e($f['cat']) ?>"><?php endif; ?>
        <?php if ($f['lat'] !== null): ?>
            <input type="hidden" name="lat" value="<?= e((string) $f['lat']) ?>">
            <input type="hidden" name="lng" value="<?= e((string) $f['lng']) ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher par nom, ville ou adresse">

        <!-- Filtre par ville -->
        <select name="ville" aria-label="Ville">
            <option value="">Toutes les villes</option>
            <?php foreach ($cities as $city): ?>
                <option value="<?= e($city) ?>" <?= $f['ville'] === $city ? 'selected' : '' ?>><?= e($city) ?></option>
            <?php endforeach; ?>
        </select>

        <!-- Filtre par distance maximale (actif seulement si on connaît la position) -->
        <select name="rayon" aria-label="Distance maximale" <?= $f['lat'] === null ? 'disabled title="Choisis d\'abord une position"' : '' ?>>
            <option value=""><?= $f['lat'] === null ? 'Distance (choisis une position)' : 'Toutes distances' ?></option>
            <?php foreach ($radii as $km): ?>
                <option value="<?= (int) $km ?>" <?= $f['rayon'] === $km ? 'selected' : '' ?>>Moins de <?= (int) $km ?> km</option>
            <?php endforeach; ?>
        </select>

        <select name="sort" aria-label="Trier">
            <option value="nom" <?= $f['sort'] === 'nom' ? 'selected' : '' ?>>Trier : nom</option>
            <option value="ville" <?= $f['sort'] === 'ville' ? 'selected' : '' ?>>Trier : ville</option>
            <?php if ($f['lat'] !== null): ?>
                <option value="distance" <?= $f['sort'] === 'distance' ? 'selected' : '' ?>>Trier : le plus proche</option>
            <?php endif; ?>
        </select>
        <button class="btn">Rechercher</button>
    </form>

    <div class="chips" style="margin-top:16px">
        <a class="chip <?= $f['cat'] === '' ? 'on' : '' ?>" href="<?= e($url(['cat' => null, 'page' => null])) ?>">Toutes les matières</a>
        <?php foreach ($categories as $cat): ?>
            <a class="chip <?= $f['cat'] === (string) $cat['id'] ? 'on' : '' ?>" href="<?= e($url(['cat' => $cat['id'], 'page' => null])) ?>"><?= e($cat['nom']) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="toolbar" id="nearBox" data-q="<?= e($f['q']) ?>" data-cat="<?= e($f['cat']) ?>" data-ville="<?= e($f['ville']) ?>" data-rayon="<?= e((string) ($f['rayon'] ?? '')) ?>">
        <strong>Centre le plus proche :</strong>
        <button type="button" class="btn btn-light" id="nearMe">Utiliser ma position</button>
        <select id="refPoint" aria-label="Ou choisir un point de départ">
            <option value="">…ou choisir un point de départ</option>
            <?php foreach ($points as $pt): ?>
                <option value="<?= e($pt['lat'] . ',' . $pt['lng']) ?>"><?= e($pt['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($f['lat'] !== null): ?>
            <a href="<?= e($url(['lat' => null, 'lng' => null, 'rayon' => null, 'sort' => 'nom', 'page' => null])) ?>">Effacer la position</a>
        <?php endif; ?>
        <span class="muted" id="nearMsg" role="status" style="margin:0"></span>
    </div>
</section>

<!-- Carte interactive (Leaflet + OpenStreetMap) -->
<div id="map" role="region" aria-label="Carte des centres de recyclage"></div>
<script type="application/json" id="centres-data"><?= json_encode($mapData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php if (empty($p['items'])): ?>
    <section class="card" style="margin-top:20px"><strong>Aucun centre trouvé.</strong>
        <p class="muted" style="margin:6px 0 0">Essaie une autre matière, une autre ville ou un rayon plus grand.</p></section>
<?php endif; ?>

<div class="grid-centres">
    <?php foreach ($p['items'] as $c): ?>
        <article class="centre">
            <h3><?= e($c['nom']) ?></h3>
            <p><?= e($c['adresse']) ?>, <?= e($c['ville']) ?></p>
            <p>Horaires : <?= e($c['horaires']) ?></p>
            <?php if (!empty($c['telephone'])): ?><p>Tél. : <?= e($c['telephone']) ?></p><?php endif; ?>
            <?php if ($c['distance'] !== null): ?>
                <p class="km"><?= e(number_format($c['distance'], 1, ',', ' ')) ?> km</p>
            <?php endif; ?>
            <div class="chips">
                <?php foreach ($c['materials'] as $m): ?><span class="cat" style="--c: <?= e($m['couleur']) ?>"><?= icon($m['icone'], 16) ?> <?= e($m['nom']) ?></span><?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-light btn-map" data-id="<?= (int) $c['id'] ?>">Voir sur la carte</button>
        </article>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/_pager.php'; ?>
<p class="muted" style="margin-top:18px">Noms, adresses et horaires : exemples pour la démonstration.</p>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    // ---------- 1) Boutons « position » : on recharge la page avec lat/lng dans l'adresse ----------
    var box = document.getElementById('nearBox');
    var msg = document.getElementById('nearMsg');
    function go(lat, lng) {
        var p = new URLSearchParams();
        p.set('r', 'centres');
        if (box.dataset.q) p.set('q', box.dataset.q);
        if (box.dataset.cat) p.set('cat', box.dataset.cat);
        if (box.dataset.ville) p.set('ville', box.dataset.ville);
        if (box.dataset.rayon) p.set('rayon', box.dataset.rayon);
        p.set('lat', lat);
        p.set('lng', lng);
        window.location.href = 'index.php?' + p.toString();
    }
    document.getElementById('nearMe').addEventListener('click', function () {
        if (!navigator.geolocation) { msg.textContent = 'La position n’est pas disponible sur ce navigateur.'; return; }
        msg.textContent = 'Recherche de ta position…';
        navigator.geolocation.getCurrentPosition(
            function (pos) { go(pos.coords.latitude.toFixed(5), pos.coords.longitude.toFixed(5)); },
            function () { msg.textContent = 'Position indisponible. Choisis un point de départ.'; }
        );
    });
    document.getElementById('refPoint').addEventListener('change', function () {
        if (!this.value) return;
        var v = this.value.split(',');
        go(v[0], v[1]);
    });

    // ---------- 2) La carte ----------
    var mapEl = document.getElementById('map');
    if (typeof L === 'undefined') {
        mapEl.innerHTML = '<p class="map-msg">La carte n’a pas pu être chargée (connexion Internet nécessaire). La liste ci-dessous reste utilisable.</p>';
        return;
    }
    var data = JSON.parse(document.getElementById('centres-data').textContent);
    var map = L.map(mapEl);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    // Contenu de la fenêtre qui s'ouvre au clic sur un marqueur (textContent : pas de risque XSS)
    function popup(c) {
        var box = document.createElement('div');
        var title = document.createElement('strong');
        title.textContent = c.nom;
        box.appendChild(title);
        function line(text) {
            var d = document.createElement('div');
            d.textContent = text;
            box.appendChild(d);
        }
        line(c.adresse + ', ' + c.ville);
        line('Horaires : ' + c.horaires);
        if (c.telephone) line('Tél. : ' + c.telephone);
        if (c.matieres.length) line('Matières : ' + c.matieres.join(', '));
        if (c.distance !== null) line('À ' + String(c.distance).replace('.', ',') + ' km de toi');
        return box;
    }

    var markers = {};
    var points = [];
    data.centres.forEach(function (c) {
        markers[c.id] = L.marker([c.lat, c.lng]).addTo(map).bindPopup(popup(c));
        points.push([c.lat, c.lng]);
    });

    // Ta position (+ le cercle du rayon choisi)
    if (data.position) {
        var me = [data.position.lat, data.position.lng];
        L.circleMarker(me, { radius: 9, color: '#0c3b2b', fillColor: '#c8f169', fillOpacity: 1, weight: 3 })
            .addTo(map).bindTooltip('Ta position');
        points.push(me);
        if (data.rayon) {
            L.circle(me, { radius: data.rayon * 1000, color: '#12855a', weight: 2, fillOpacity: 0.06 }).addTo(map);
            // On cadre la carte sur le cercle (carré de côté 2 x rayon autour de ta position)
            map.fitBounds(L.latLng(me).toBounds(data.rayon * 2000), { padding: [20, 20] });
            points = null;
        }
    }
    if (points && points.length) {
        map.fitBounds(points, { padding: [40, 40], maxZoom: 15 });
    } else if (points) {
        map.setView([36.82, 10.2], 11); // Grand Tunis par défaut
    }

    // Bouton « Voir sur la carte » d'une fiche : on remonte à la carte et on ouvre la fenêtre
    document.querySelectorAll('.btn-map').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var m = markers[btn.dataset.id];
            if (!m) return;
            mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            map.setView(m.getLatLng(), 15);
            m.openPopup();
        });
    });
})();
</script>
