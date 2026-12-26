<section class="card narrow">
    <h1><?= $id > 0 ? 'Modifier la collecte n°' . (int) $id : 'Nouvelle collecte' ?></h1>
    <p class="muted">Le véhicule est affecté ensuite, depuis la page de la collecte.</p>
    <form method="post" action="index.php?r=admin/collectes/form&id=<?= (int) $id ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <?php require __DIR__ . '/../../partials/collecte_fields.php'; ?>
        <button class="btn"><?= $id > 0 ? 'Enregistrer' : 'Créer la collecte' ?></button>
        <a class="btn btn-light" href="index.php?r=admin/collectes">Annuler</a>
    </form>
</section>
