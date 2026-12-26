<label>Date et heure de la collecte
    <input type="datetime-local" name="date_collecte" value="<?= e(inputDatetime($values['date_collecte'])) ?>" data-rules="required|datetime">
    <small class="error"><?= e($errors['date_collecte'] ?? '') ?></small>
</label>

<label>Type de déchet
    <select name="type_dechet" data-rules="required">
        <option value="">Choisir un type…</option>
        <?= selectOptions(TYPES_DECHET, $values['type_dechet']) ?>
    </select>
    <small class="error"><?= e($errors['type_dechet'] ?? '') ?></small>
</label>

<label>Adresse de la collecte
    <input type="text" name="adresse" value="<?= e($values['adresse']) ?>" placeholder="12 Rue Ibn Khaldoun, Ariana" data-rules="required|min:5|max:255">
    <small class="error"><?= e($errors['adresse'] ?? '') ?></small>
</label>

<label>Quantité estimée (kg)
    <input type="text" name="quantite" inputmode="decimal" value="<?= e($values['quantite']) ?>" placeholder="450" data-rules="required|positive">
    <small class="error"><?= e($errors['quantite'] ?? '') ?></small>
</label>

<label>Description (facultatif)
    <textarea name="description" rows="3" placeholder="Accès, consignes pour l'équipe…"><?= e($values['description']) ?></textarea>
    <small class="error"><?= e($errors['description'] ?? '') ?></small>
</label>
