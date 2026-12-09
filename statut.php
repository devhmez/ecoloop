<?php
// Bascule rapide Disponible <-> Maintenance (POST uniquement).
require_once __DIR__ . '/../../includes/bootstrap.php';
exiger_post();

try {
    flash('ok', vehicule_changer_statut(ecoloop_db(), (int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? '')));
} catch (Throwable $t) {
    signaler_exception($t);
}
rediriger('admin/vehicules/liste.php');
