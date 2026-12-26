<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pdo = ecoloop_db();

// ----- Filtres (GET) -----
$q      = get_texte('q');
$type   = get_texte('type');
$statut = get_texte('statut');

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(v.matricule LIKE :q1 OR v.modele LIKE :q2)';
    $params[':q1'] = $params[':q2'] = motif_like($q);
}
if (in_array($type, TYPES_VEHICULE, true)) {
    $where[] = 'v.type_vehicule = :type';
    $params[':type'] = $type;
}
if (in_array($statut, STATUTS_VEHICULE, true)) {
    $where[] = 'v.statut = :statut';
    $params[':statut'] = $statut;
}
$clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// nb_collectes : toutes les collectes liées (bloque la suppression)
// nb_planifiees : collectes « En attente » ; nb_en_cours : collecte « En cours »
$st = $pdo->prepare(
    "SELECT v.*,
        (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule) AS nb_collectes,
        (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule AND c.statut = 'En attente') AS nb_planifiees,
        (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule AND c.statut = 'En cours') AS nb_en_cours
       FROM vehicules v $clause ORDER BY v.matricule"
);
$st->execute($params);
$vehicules = $st->fetchAll();

$resume = array_fill_keys(STATUTS_VEHICULE, 0);
foreach ($vehicules as $v) { $resume[$v['statut']]++; }

$titre = 'Véhicules';
$menu  = 'vehicules';
require __DIR__ . '/../../includes/header.php';
?>
<div class="head">
  <div><h1>Véhicules</h1><p class="muted">La flotte utilisée pour les collectes.</p></div>
  <a class="btn" href="<?= e(lien('admin/vehicules/ajouter.php')) ?>">+ Ajouter un véhicule</a>
</div>

<div class="stats">
  <div class="stat"><b><?= $resume['Disponible'] ?></b><span>disponibles</span></div>
  <div class="stat"><b><?= $resume['En mission'] ?></b><span>en mission</span></div>
  <div class="stat"><b><?= $resume['Maintenance'] ?></b><span>en maintenance</span></div>
</div>

<form class="card filters" method="get">
  <label class="grow">Recherche
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Matricule ou modèle">
  </label>
  <label>Type <select name="type"><option value="">Tous</option><?= options(TYPES_VEHICULE, $type) ?></select></label>
  <label>Statut <select name="statut"><option value="">Tous</option><?= options(STATUTS_VEHICULE, $statut) ?></select></label>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn light" href="liste.php">Réinitialiser</a>
</form>

<section class="card t">
  <table>
    <tr><th>Matricule</th><th>Type / modèle</th><th>Capacité</th><th>Statut</th><th>Disponibilité</th><th>Collectes</th><th>Actions</th></tr>
    <?php foreach ($vehicules as $v): ?>
      <tr>
        <td><b><?= e($v['matricule']) ?></b></td>
        <td><?= e($v['type_vehicule']) ?><div class="muted xs"><?= e($v['modele']) ?></div></td>
        <td><?= e(fmt_nombre($v['capacite'])) ?> kg</td>
        <td><?= badge_vehicule($v['statut']) ?></td>
        <td class="sm">
          <?php if ($v['statut'] === 'Disponible'): ?>Prêt à être affecté
          <?php elseif ($v['statut'] === 'En mission'): ?>Occupé (<?= (int) $v['nb_en_cours'] ?> en cours)
          <?php else: ?>Indisponible<?php endif; ?>
        </td>
        <td class="sm"><?= (int) $v['nb_collectes'] ?> au total<div class="muted xs"><?= (int) $v['nb_planifiees'] ?> planifiée(s)</div></td>
        <td>
          <div class="actions">
            <a class="btn light s" href="modifier.php?id=<?= (int) $v['id_vehicule'] ?>">Modifier</a>
            <?php if ($v['statut'] !== 'En mission'): ?>
              <form method="post" action="statut.php">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $v['id_vehicule'] ?>">
                <?php if ($v['statut'] === 'Disponible'): ?>
                  <input type="hidden" name="statut" value="Maintenance">
                  <button class="btn light s" type="submit">Mettre en maintenance</button>
                <?php else: ?>
                  <input type="hidden" name="statut" value="Disponible">
                  <button class="btn light s" type="submit">Rendre disponible</button>
                <?php endif; ?>
              </form>
            <?php endif; ?>
            <?php if ((int) $v['nb_collectes'] === 0): ?>
              <form method="post" action="supprimer.php" data-confirm="Supprimer le véhicule <?= e($v['matricule']) ?> ?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $v['id_vehicule'] ?>">
                <button class="btn danger s" type="submit">Supprimer</button>
              </form>
            <?php else: ?>
              <span class="btn danger s off" title="Impossible : des collectes référencent ce véhicule">Supprimer</span>
            <?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$vehicules): ?><tr><td colspan="7" class="muted">Aucun véhicule ne correspond à ces critères.</td></tr><?php endif; ?>
  </table>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
