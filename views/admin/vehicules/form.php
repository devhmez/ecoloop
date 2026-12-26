<?php
/**
 * Formulaire commun d'ajout / modification d'un véhicule.
 * Variables attendues : $valeurs, $erreurs, $bouton, $retour, $statut_verrouille (bool : véhicule en mission).
 */
$err = static fn(string $champ): string => '<small class="err">' . e($erreurs[$champ] ?? '') . '</small>';
$statuts_manuels = ['Disponible', 'Maintenance'];
?>
<form method="post" class="card form" autocomplete="off">
  <?= csrf_field() ?>
  <div class="g2">
    <label>Matricule
      <input type="text" name="matricule" maxlength="20" required value="<?= e($valeurs['matricule']) ?>" placeholder="210 TUN 1458">
      <?= $err('matricule') ?>
    </label>
    <label>Type de véhicule
      <select name="type_vehicule" required>
        <option value="">Choisir un type…</option>
        <?= options(TYPES_VEHICULE, $valeurs['type_vehicule']) ?>
      </select>
      <?= $err('type_vehicule') ?>
    </label>
  </div>
  <div class="g2">
    <label>Modèle
      <input type="text" name="modele" maxlength="100" required value="<?= e($valeurs['modele']) ?>" placeholder="Renault Master">
      <?= $err('modele') ?>
    </label>
    <label>Capacité (kg)
      <input type="text" name="capacite" inputmode="decimal" required value="<?= e($valeurs['capacite']) ?>" placeholder="900">
      <?= $err('capacite') ?>
    </label>
  </div>
  <label>Statut
    <?php if ($statut_verrouille): ?>
      <select disabled><option>En mission</option></select>
      <small class="muted">Ce véhicule est en mission : son statut change quand la collecte en cours est terminée ou annulée.</small>
    <?php else: ?>
      <select name="statut"><?= options($statuts_manuels, $valeurs['statut']) ?></select>
      <small class="muted">« En mission » est attribué automatiquement quand une collecte démarre.</small>
    <?php endif; ?>
    <?= $err('statut') ?>
  </label>
  <button class="btn" type="submit"><?= e($bouton) ?></button>
  <a class="btn light" href="<?= e($retour) ?>">Annuler</a>
</form>
