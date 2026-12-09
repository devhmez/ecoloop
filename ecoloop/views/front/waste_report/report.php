<?php
// View: Report Waste (Front Office). Variables: $values, $errors, $mine, $flash, $categories, $editing (id ou null)
$active = 'report';
require __DIR__ . '/../layout/header.php';
?>
<?php if ($flash): ?><div class="flash" role="status"><?= e($flash) ?></div><?php endif; ?>

<div class="ph"><div><h1><?= $editing ? 'Edit report ' . e($editing) : 'Report Waste' ?></h1><p class="muted">Spotted an overflowing bin or dumped items? Tell the city team.</p></div></div>

<form class="grid two gap-top" method="post" action="<?= $editing ? url('report.edit') : url('report') ?>" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= e($editing) ?>"><?php endif; ?>
  <div class="card pad stack">
    <div class="field">
      <span class="label" style="margin:0">Waste category</span>
      <div class="chips">
        <?php foreach ($categories as $c): ?>
          <label class="cat" style="--c:<?= e($c['couleur']) ?>">
            <input type="radio" name="cat" value="<?= (int)$c['id'] ?>" <?= (string)$values['cat'] === (string)$c['id'] ? 'checked' : '' ?>><?= icon($c['icone'], 16) ?> <?= e($c['nom']) ?>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (isset($errors['cat'])): ?><p class="err" role="alert"><?= e($errors['cat']) ?></p><?php endif; ?>
    </div>
    <div class="field">
      <label for="photo">Photo</label>
      <input id="photo" type="file" accept="image/*" data-preview="reportPreview">
      <p class="hint">Optional.</p>
      <div class="preview-box" id="reportPreview" hidden><img alt="Selected waste preview" src=""></div>
    </div>
    <div class="field">
      <label for="desc">Description</label>
      <textarea id="desc" name="desc" rows="3" data-rules="required|min:10" placeholder="What did you see, and how urgent is it?"><?= e($values['desc']) ?></textarea>
      <small class="error"></small>
      <?php if (isset($errors['desc'])): ?><p class="err" role="alert"><?= e($errors['desc']) ?></p><?php endif; ?>
    </div>
  </div>

  <div class="card pad stack">
    <div class="field">
      <label for="loc">Location</label>
      <input id="loc" name="loc" data-rules="required|min:3" value="<?= e($values['loc']) ?>" placeholder="Street, landmark or district">
      <small class="error"></small>
      <?php if (isset($errors['loc'])): ?><p class="err" role="alert"><?= e($errors['loc']) ?></p><?php endif; ?>
    </div>
    <div class="field">
      <span class="label" style="margin:0">Pin the spot on the map</span>
      <div id="map" style="height:260px;border-radius:12px;z-index:0"></div>
      <input type="hidden" name="lat" id="lat" value="<?= e($values['lat']) ?>">
      <input type="hidden" name="lng" id="lng" value="<?= e($values['lng']) ?>">
      <p class="hint"><button type="button" class="btn btn-sm btn-ghost" id="locate">Use my location</button> or click on the map. Optional.</p>
    </div>
    <div class="field">
      <span class="label" style="margin:0">Collection preference</span>
      <div class="radios">
        <?php foreach (WasteReport::PREFERENCES as $p): ?>
          <label class="radio <?= $values['pref'] === $p ? 'on' : '' ?>">
            <input type="radio" name="pref" value="<?= e($p) ?>" <?= $values['pref'] === $p ? 'checked' : '' ?>><?= e($p) ?>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (isset($errors['pref'])): ?><p class="err" role="alert"><?= e($errors['pref']) ?></p><?php endif; ?>
    </div>
    <button class="btn btn-primary btn-block" type="submit"><?= icon('flag', 18) ?> <?= $editing ? 'Save changes' : 'Submit Report' ?></button>
    <?php if ($editing): ?><a class="btn btn-ghost btn-block" href="<?= url('report') ?>">Cancel</a><?php endif; ?>
  </div>
</form>

<div class="card pad gap-top">
  <div class="card-h"><h3>My reports</h3><span class="muted sm"><?= count($mine) ?> total</span></div>
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>ID</th><th>Category</th><th>Location</th><th>Preference</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($mine as $r): ?>
        <tr>
          <td><b><?= e($r['id']) ?></b><div class="muted xs"><?= e($r['date']) ?></div></td>
          <td><?= cat_badge($r, true) ?></td>
          <td><?= e($r['loc']) ?></td>
          <td><?= e($r['pref']) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td>
            <?php if ($r['status'] === 'Pending'): ?>
              <a class="btn btn-sm btn-ghost" href="<?= url('report.edit', ['id' => $r['id']]) ?>">Edit</a>
              <form class="inline" method="post" action="<?= url('report.delete') ?>" onsubmit="return confirm('Delete this report?')">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                <button class="btn btn-sm btn-ghost" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// Carte OpenStreetMap (Leaflet) : gratuite, sans clé d'API. Centre par défaut : Tunis.
const latIn = document.getElementById('lat'), lngIn = document.getElementById('lng'), locIn = document.getElementById('loc');
const hasPoint = latIn.value !== '' && lngIn.value !== '';
const map = L.map('map').setView(hasPoint ? [+latIn.value, +lngIn.value] : [36.8065, 10.1815], hasPoint ? 16 : 11);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
let pin = null;
function setPoint(lat, lng, fillAddress) {
  latIn.value = lat.toFixed(6); lngIn.value = lng.toFixed(6);
  if (pin) pin.setLatLng([lat, lng]); else pin = L.marker([lat, lng], {draggable: true}).addTo(map).on('dragend', e => setPoint(e.target.getLatLng().lat, e.target.getLatLng().lng, true));
  if (fillAddress && locIn.value.trim() === '') {     // adresse automatique (service gratuit Nominatim)
    fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lng)
      .then(r => r.json()).then(d => { if (d.display_name && locIn.value.trim() === '') locIn.value = d.display_name.split(',').slice(0, 3).join(','); }).catch(() => {});
  }
}
if (hasPoint) setPoint(+latIn.value, +lngIn.value, false);
map.on('click', e => setPoint(e.latlng.lat, e.latlng.lng, true));
document.getElementById('locate').onclick = () => navigator.geolocation && navigator.geolocation.getCurrentPosition(p => { map.setView([p.coords.latitude, p.coords.longitude], 17); setPoint(p.coords.latitude, p.coords.longitude, true); });
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>