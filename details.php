<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pdo = ecoloop_db();

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare(
    'SELECT c.*, v.matricule, v.type_vehicule, v.modele, v.capacite, v.statut AS statut_vehicule
       FROM collecte c LEFT JOIN vehicules v ON v.id_vehicule = c.id_vehicule WHERE c.id_collecte = :id'
);
$st->execute([':id' => $id]);
$c = $st->fetch();
if (!$c) {
    flash('bad', 'Collecte introuvable.');
    rediriger('admin/collectes/liste.php');
}

$transitions = TRANSITIONS_COLLECTE[$c['statut']];
$libelle_action = ['En cours' => 'Démarrer la collecte', 'Terminee' => 'Marquer comme terminée', 'Annulee' => 'Annuler la collecte'];

$titre = 'Collecte n°' . $id;
$menu  = 'collectes';
require __DIR__ . '/../../includes/header.php';
?>
<div class="head">
  <div><h1>Collecte n°<?= (int) $c['id_collecte'] ?> <?= badge_collecte($c['statut']) ?></h1>
    <p class="muted"><?= e(fmt_date($c['date_collecte'])) ?> · <?= e($c['adresse']) ?></p></div>
  <a class="btn light" href="<?= e(lien('admin/collectes/liste.php')) ?>">← Retour à la liste</a>
</div>

<section class="card">
  <h2>Informations</h2>
  <div class="who">
    <div><span>Date et heure</span><b><?= e(fmt_date($c['date_collecte'])) ?></b></div>
    <div><span>Type de déchet</span><b><?= e($c['type_dechet']) ?></b></div>
    <div><span>Quantité estimée</span><b><?= e(fmt_nombre($c['quantite'])) ?> kg</b></div>
    <div><span>Adresse</span><b><?= e($c['adresse']) ?></b></div>
  </div>
  <span class="muted xs">Description</span>
  <p class="note"><?= $c['description'] !== null && $c['description'] !== '' ? e($c['description']) : 'Aucune description.' ?></p>
</section>

<section class="card">
  <h2>Véhicule</h2>
  <?php if ($c['id_vehicule'] !== null): ?>
    <div class="who">
      <div><span>Matricule</span><b><?= e($c['matricule']) ?></b></div>
      <div><span>Type / modèle</span><b><?= e($c['type_vehicule']) ?> · <?= e($c['modele']) ?></b></div>
      <div><span>Capacité</span><b><?= e(fmt_nombre($c['capacite'])) ?> kg</b></div>
      <div><span>Statut du véhicule</span><b><?= badge_vehicule($c['statut_vehicule']) ?></b></div>
    </div>
  <?php else: ?>
    <p class="muted">Aucun véhicule affecté.</p>
  <?php endif; ?>
  <?php if ($c['statut'] === 'En attente'): ?>
    <a class="btn light" href="affecter_vehicule.php?id=<?= (int) $c['id_collecte'] ?>">
      <?= $c['id_vehicule'] !== null ? 'Changer de véhicule' : 'Affecter un véhicule' ?></a>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Actions</h2>
  <div class="actions">
    <?php foreach ($transitions as $cible): ?>
      <form method="post" action="statut.php" <?= $cible === 'Annulee' ? 'data-confirm="Annuler cette collecte ? Le véhicule sera libéré."' : '' ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $c['id_collecte'] ?>">
        <input type="hidden" name="statut" value="<?= e($cible) ?>">
        <button class="btn <?= $cible === 'Annulee' ? 'danger' : '' ?>" type="submit"><?= e($libelle_action[$cible]) ?></button>
      </form>
    <?php endforeach; ?>
    <?php if (!in_array($c['statut'], ['Terminee', 'Annulee'], true)): ?>
      <a class="btn light" href="modifier.php?id=<?= (int) $c['id_collecte'] ?>">Modifier</a>
    <?php endif; ?>
    <?php if ($c['statut'] !== 'En cours'): ?>
      <form method="post" action="supprimer.php" data-confirm="Supprimer définitivement cette collecte ?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id_collecte'] ?>">
        <button class="btn danger" type="submit">Supprimer</button>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!$transitions): ?><p class="muted sm">Cette collecte est clôturée : son statut ne peut plus changer.</p><?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
