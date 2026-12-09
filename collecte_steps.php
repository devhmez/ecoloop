<?php
// Frise d'avancement d'une collecte : En attente > En cours > Terminée
// Variable attendue : $c (la collecte). Une collecte annulée affiche un bandeau à la place.
$steps = ['En attente', 'En cours', 'Terminée'];
$position = array_search($c['statut'], $steps, true);
?>
<?php if ($c['statut'] === 'Annulée'): ?>
    <p class="cancelled-banner">✖ Cette collecte a été annulée.</p>
<?php else: ?>
    <ol class="steps" aria-label="Avancement de la collecte">
        <?php foreach ($steps as $i => $label): ?>
            <li class="<?= $i < $position || $c['statut'] === 'Terminée' ? 'done' : ($i === $position ? 'current' : '') ?>"><?= e($label) ?></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
