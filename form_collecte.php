<?php
/**
 * Formulaire commun d'ajout / modification d'une collecte.
 * Variables attendues : $valeurs, $erreurs, $bouton (texte), $retour (URL du bouton Annuler).
 */
$err = static fn(string $champ): string => '<small class="err">' . e($erreurs[$champ] ?? '') . '</small>';
?>
<form method="post" class="card form" autocomplete="off">
  <?= csrf_field() ?>
  <div class="g2">
    <label>Date et heure de la collecte
      <input type="datetime-local" name="date_collecte" required value="<?= e(pour_input_datetime($valeurs['date_collecte'])) ?>">
      <?= $err('date_collecte') ?>
    </label>
    <label>Type de déchet
      <select name="type_dechet" required>
        <option value="">Choisir un type…</option>
        <?= options(TYPES_DECHET, $valeurs['type_dechet']) ?>
      </select>
      <?= $err('type_dechet') ?>
    </label>
  </div>
  <div class="g2">
    <label>Adresse de la collecte
      <input type="text" name="adresse" maxlength="255" required value="<?= e($valeurs['adresse']) ?>" placeholder="12 Rue Ibn Khaldoun, Ariana">
      <?= $err('adresse') ?>
    </label>
    <label>Quantité estimée (kg)
      <input type="text" name="quantite" inputmode="decimal" required value="<?= e($valeurs['quantite']) ?>" placeholder="450">
      <?= $err('quantite') ?>
    </label>
  </div>
  <label>Description <span class="muted">(facultatif)</span>
    <textarea name="description" rows="3" maxlength="2000" placeholder="Accès, consignes pour l'équipe…"><?= e($valeurs['description']) ?></textarea>
    <?= $err('description') ?>
  </label>
  <button class="btn" type="submit"><?= e($bouton) ?></button>
  <a class="btn light" href="<?= e($retour) ?>">Annuler</a>
</form>
