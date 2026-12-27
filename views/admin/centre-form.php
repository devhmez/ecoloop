<?php include __DIR__ . '/../centres/_style.php'; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="top">
    <div>
        <h1><?= $id > 0 ? 'Modifier le centre' : 'Ajouter un centre' ?></h1>
        <p class="muted">Tous les champs sont contrôlés avant l'enregistrement.</p>
    </div>
    <a class="btn btn-light" href="index.php?r=admin/centres">Retour à la liste</a>
</div>

<section class="card">
    <form id="centreForm" method="post" action="index.php?r=admin/centre-form<?= $id > 0 ? '&amp;id=' . (int) $id : '' ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <label>Nom
            <input type="text" name="nom" value="<?= e($c['nom']) ?>" data-rules="required|min:3|max:100">
            <span class="error"><?= e($errors['nom'] ?? '') ?></span>
        </label>

        <div class="form-grid">
            <label>Adresse
                <input type="text" name="adresse" value="<?= e($c['adresse']) ?>" data-rules="required|min:5|max:255">
                <span class="error"><?= e($errors['adresse'] ?? '') ?></span>
            </label>
            <label>Ville
                <input type="text" name="ville" value="<?= e($c['ville']) ?>" data-rules="required|min:2|max:80">
                <span class="error"><?= e($errors['ville'] ?? '') ?></span>
            </label>
            <label>Horaires
                <input type="text" name="horaires" value="<?= e($c['horaires']) ?>" data-rules="required|min:3|max:80">
                <span class="error"><?= e($errors['horaires'] ?? '') ?></span>
            </label>
            <label>Téléphone (facultatif)
                <input type="text" name="telephone" value="<?= e($c['telephone'] ?? '') ?>" placeholder="+216 71 000 000" data-rules="phone">
                <span class="error"><?= e($errors['telephone'] ?? '') ?></span>
            </label>
            <label>Latitude
                <input type="text" name="latitude" value="<?= e((string) $c['latitude']) ?>" inputmode="decimal" placeholder="36.8065" data-rules="required|between:30-38">
                <span class="error"><?= e($errors['latitude'] ?? '') ?></span>
            </label>
            <label>Longitude
                <input type="text" name="longitude" value="<?= e((string) $c['longitude']) ?>" inputmode="decimal" placeholder="10.1815" data-rules="required|between:7-12">
                <span class="error"><?= e($errors['longitude'] ?? '') ?></span>
            </label>
        </div>

        <div style="margin-bottom:16px">
            <strong>Position sur la carte</strong>
            <p class="muted small" style="margin:4px 0 0">Clique sur la carte pour placer le centre (tu peux aussi déplacer le marqueur). La latitude et la longitude se remplissent toutes seules.</p>
            <div id="picker"></div>
            <button type="button" class="btn btn-light btn-map" id="locateMe">Utiliser ma position</button>
        </div>

        <div style="margin-bottom:16px">
            <strong>Matières acceptées</strong>
            <div style="margin-top:8px">
                <?php foreach ($categories as $cat): ?>
                    <label class="chip-check">
                        <input type="checkbox" name="materials[]" value="<?= (int) $cat['id'] ?>" <?= in_array((int) $cat['id'], $c['materials'], true) ? 'checked' : '' ?>>
                        <?= e($cat['nom']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <span class="error" id="materialsError"><?= e($errors['materials'] ?? '') ?></span>
        </div>

        <label class="chip-check">
            <input type="checkbox" name="actif" <?= !empty($c['actif']) ? 'checked' : '' ?>> Centre actif (visible par les citoyens)
        </label>

        <div style="margin-top:12px">
            <button class="btn"><?= $id > 0 ? 'Enregistrer' : 'Ajouter le centre' ?></button>
            <a class="btn btn-light" href="index.php?r=admin/centres">Annuler</a>
        </div>
    </form>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    var form = document.getElementById('centreForm');
    var latIn = form.elements['latitude'];
    var lngIn = form.elements['longitude'];

    // ---------- Contrôle JS : au moins une matière (PHP le revérifie aussi) ----------
    form.addEventListener('submit', function (event) {
        var any = form.querySelectorAll('input[name="materials[]"]:checked').length > 0;
        document.getElementById('materialsError').textContent = any ? '' : 'Choisis au moins une matière acceptée.';
        if (!any) event.preventDefault();
    });

    // ---------- Carte pour choisir la position ----------
    var el = document.getElementById('picker');
    if (typeof L === 'undefined') {
        el.innerHTML = '<p class="map-msg">La carte n’a pas pu être chargée (connexion Internet nécessaire). Tu peux saisir la latitude et la longitude à la main.</p>';
        return;
    }
    function num(v) {
        var n = parseFloat(String(v).replace(',', '.'));
        return isNaN(n) ? null : n;
    }
    function inTunisia(la, ln) {
        return la !== null && ln !== null && la >= 30 && la <= 38 && ln >= 7 && ln <= 12;
    }
    var lat = num(latIn.value), lng = num(lngIn.value);
    var has = inTunisia(lat, lng);
    var map = L.map(el).setView(has ? [lat, lng] : [36.8065, 10.1815], has ? 15 : 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    var marker = null;
    // Place (ou déplace) le marqueur
    function put(la, ln) {
        if (!marker) {
            marker = L.marker([la, ln], { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                var p = marker.getLatLng();
                fill(p.lat, p.lng);
            });
        } else {
            marker.setLatLng([la, ln]);
        }
    }
    // Écrit les coordonnées dans les deux champs et efface leurs erreurs
    function fill(la, ln) {
        latIn.value = la.toFixed(6);
        lngIn.value = ln.toFixed(6);
        [latIn, lngIn].forEach(function (field) {
            field.classList.remove('invalid');
            var err = field.parentElement.querySelector('.error');
            if (err) err.textContent = '';
        });
    }
    if (has) put(lat, lng);

    map.on('click', function (event) {
        put(event.latlng.lat, event.latlng.lng);
        fill(event.latlng.lat, event.latlng.lng);
    });

    // Si on tape les coordonnées à la main, le marqueur suit
    [latIn, lngIn].forEach(function (field) {
        field.addEventListener('change', function () {
            var la = num(latIn.value), ln = num(lngIn.value);
            if (inTunisia(la, ln)) {
                put(la, ln);
                map.setView([la, ln], Math.max(map.getZoom(), 15));
            }
        });
    });

    document.getElementById('locateMe').addEventListener('click', function () {
        if (!navigator.geolocation) { alert('La position n’est pas disponible sur ce navigateur.'); return; }
        navigator.geolocation.getCurrentPosition(function (pos) {
            put(pos.coords.latitude, pos.coords.longitude);
            fill(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        }, function () { alert('Position indisponible. Clique sur la carte à la place.'); });
    });
})();
</script>
