<section class="card narrow">
    <h1>Demander une collecte</h1>
    <p class="muted">Indique le type de déchets, la quantité et l'adresse. Nous te confirmons la collecte dès qu'un véhicule est affecté.</p>
    <form method="post" action="index.php?r=pickups/new" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <?php require __DIR__ . '/../partials/collecte_fields.php'; ?>
        <button class="btn">Envoyer ma demande</button>
        <a class="btn btn-light" href="index.php?r=pickups">Annuler</a>
    </form>
</section>
