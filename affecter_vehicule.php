<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pdo = ecoloop_db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$collecte = $id > 0 ? collecte_trouver($pdo, $id) : null;
if (!$collecte) {
    flash('bad', 'Collecte introuvable.');
    rediriger('admin/collectes/liste.php');
}
if ($collecte['statut'] !== 'En attente') {
    flash('warn', 'Le véhicule ne peut être changé que pour une collecte « En attente ».');
    rediriger('admin/collectes/details.php?id=' . $id);
}

if (est_post()) {
    verifier_csrf();
    $choix = trim((string) ($_POST['id_vehicule'] ?? ''));
    try {
        if ($choix !== '' && !ctype_digit($choix)) {
            throw new RegleMetierException('Véhicule invalide.');
        }
        flash('ok', collecte_affecter_vehicule($pdo, $id, $choix === '' ? null : (int) $choix));
        rediriger('admin/collectes/details.php?id=' . $id);
    } catch (Throwable $t) {
        signaler_exception($t);
        rediriger('admin/collectes/affecter_vehicule.php?id=' . $id);
    }
}

// Tous les véhicules, avec leur état : seuls les « Disponible » sont sélectionnables.
$vehicules = $pdo->query(
    "SELECT v.*, (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule AND c.statut = 'En attente') AS planifiees
       FROM vehicules v ORDER BY v.statut = 'Disponible' DESC, v.matricule"
)->fetchAll();

$titre = 'Affecter un véhicule';
$menu  = 'collectes';
require __DIR__ . '/../../includes/header.php';
?>
<div class="head"><div><h1>Affecter un véhicule</h1>
  <p class="muted">Collecte n°<?= $id ?> · <?= e(fmt_date($collecte['date_collecte'])) ?> · <?= e($collecte['type_dechet']) ?> · <?= e(fmt_nombre($collecte['quantite'])) ?> kg</p></div></div>

<form method="post" class="card form">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <label>Véhicule
    <select name="id_vehicule">
      <option value="">Aucun véhicule (retirer l'affectation)</option>
      <?php foreach ($vehicules as $v):
          $ok = $v['statut'] === 'Disponible';
          $texte = $v['matricule'] . ' · ' . $v['type_vehicule'] . ' ' . $v['modele'] . ' · ' . fmt_nombre($v['capacite']) . ' kg'
                 . ($ok ? ($v['planifiees'] > 0 ? ' · ' . $v['planifiees'] . ' collecte(s) planifiée(s)' : '') : ' (' . $v['statut'] . ')'); ?>
        <option value="<?= (int) $v['id_vehicule'] ?>" <?= (int) $collecte['id_vehicule'] === (int) $v['id_vehicule'] ? 'selected' : '' ?> <?= $ok ? '' : 'disabled' ?>><?= e($texte) ?></option>
      <?php endforeach; ?>
    </select>
    <small class="muted">Les véhicules en mission ou en maintenance ne peuvent pas être choisis.</small>
  </label>
  <button class="btn" type="submit">Enregistrer l'affectation</button>
  <a class="btn light" href="details.php?id=<?= $id ?>">Annuler</a>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
