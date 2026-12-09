<?php
// Suppression d'un véhicule : refusée si une collecte le référence (POST + CSRF).
require_once __DIR__ . '/../../includes/bootstrap.php';
exiger_post();

try {
    flash('ok', vehicule_supprimer(ecoloop_db(), (int) ($_POST['id'] ?? 0)));
} catch (Throwable $t) {
    signaler_exception($t);
}
rediriger('admin/vehicules/liste.php');
