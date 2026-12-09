<?php
// View: one report (Back Office). Variables: $report, $drivers
require __DIR__ . '/../layout/header.php';
?>
<div class="a-head"><div><h1>Report <?= e($report['id']) ?></h1>
  <p class="muted"><a class="link" href="<?= url('admin.reports') ?>">← Back to all reports</a></p></div></div>

<div class="acard stack">
  <div class="row between"><?= cat_badge($report) ?><?= status_badge($report['status']) ?></div>
  <ul class="kv">
    <li><span>Location</span><b><?= e($report['loc']) ?></b></li>
    <li><span>Reported by</span><b><?= e($report['by']) ?></b></li>
    <li><span>Driver</span><b><?= $report['driver'] ? e($report['driver']) : 'Not assigned' ?></b></li>
    <li><span>Date</span><b><?= e($report['date']) ?></b></li>
    <li><span>Preference</span><b><?= e($report['pref']) ?></b></li>
  </ul>
  <form class="inline" method="post" action="<?= url('admin.report.delete') ?>" onsubmit="return confirm('Delete this report?')">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="id" value="<?= e($report['id']) ?>">
    <button class="btn btn-sm btn-ghost" type="submit">Delete this report</button>
  </form>
  <?php if ($report['lat'] !== null): ?>
    <div>
      <p class="label">Map</p>
      <div id="map" style="height:260px;border-radius:12px;z-index:0"></div>
      <p class="hint"><a class="link" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= e($report['lat']) ?>,<?= e($report['lng']) ?>">Open in Google Maps</a></p>
      <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
      <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
      <script>
        const m = L.map('map').setView([<?= (float)$report['lat'] ?>, <?= (float)$report['lng'] ?>], 16);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(m);
        L.marker([<?= (float)$report['lat'] ?>, <?= (float)$report['lng'] ?>]).addTo(m);
      </script>
    </div>
  <?php endif; ?>
  <div><p class="label">Description</p><p><?= e($report['desc']) ?></p></div>
  <div>
    <p class="label">Change status</p>
    <div class="stat-btns">
      <?php foreach (WasteReport::STATUSES as $s): ?>
        <form class="inline" method="post" action="<?= url('admin.status') ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
          <input type="hidden" name="id" value="<?= e($report['id']) ?>">
          <input type="hidden" name="status" value="<?= e($s) ?>">
          <button class="btn btn-sm <?= $report['status'] === $s ? 'btn-primary' : 'btn-ghost' ?>" type="submit" aria-pressed="<?= $report['status'] === $s ? 'true' : 'false' ?>"><?= e($s) ?></button>
        </form>
      <?php endforeach; ?>
    </div>
  </div>
  <div>
    <p class="label">Assign a driver</p>
    <form class="row" method="post" action="<?= url('admin.assign') ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <input type="hidden" name="id" value="<?= e($report['id']) ?>">
      <select name="driver_id" class="sel-s" aria-label="Driver">
        <option value=""><?= $drivers ? 'Choose a driver' : 'No drivers registered yet' ?></option>
        <?php foreach ($drivers as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= (int)$d['id'] === (int)$report['driver_id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-primary" type="submit">Assign</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>