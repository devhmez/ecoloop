<?php
// Formulaire de recherche et de filtres d'une liste de collectes
// Variables attendues : $filters, $route (ex. 'admin/collectes')
?>
<form method="get" action="index.php" class="filters">
    <input type="hidden" name="r" value="<?= e($route) ?>">
    <label>Recherche
        <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Adresse, type, matricule, n°…">
    </label>
    <label>Type de déchet
        <select name="type"><option value="">Tous</option><?= selectOptions(TYPES_DECHET, $filters['type']) ?></select>
    </label>
    <label>Statut
        <select name="statut"><option value="">Tous</option><?= selectOptions(STATUTS_COLLECTE, $filters['statut']) ?></select>
    </label>
    <label>Du
        <input type="date" name="date_debut" value="<?= e($filters['date_debut']) ?>">
    </label>
    <label>Au
        <input type="date" name="date_fin" value="<?= e($filters['date_fin']) ?>">
    </label>
    <div class="filters-buttons">
        <button class="btn">Filtrer</button>
        <a class="btn btn-light" href="index.php?r=<?= e($route) ?>">Réinitialiser</a>
    </div>
</form>
