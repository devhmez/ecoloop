<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pdo = ecoloop_db();

$id = (int) ($_GET['id'] ?? 0);
$vehicule = $id > 0 ? vehicule_trouver($pdo, $id) : null;
if (!$vehicule) {
    flash('bad', 'Véhicule introuvable.');
    rediriger('admin/vehicules/liste.php');
}

$statut_verrouille = $vehicule['statut'] === 'En mission';   // statut géré par les collectes
$valeurs = [
    'matricule' => $vehicule['matricule'], 'type_vehicule' => $vehicule['type_vehicule'], 'modele' => $vehicule['modele'],
    'capacite' => $vehicule['capacite'], 'statut' => $vehicule['statut'],
];
$erreurs = [];

if (est_post()) {
    verifier_csrf();
    if ($statut_verrouille) {
        $_POST['statut'] = 'En mission';        // un champ désactivé n'est pas envoyé
    }
    [$data, $erreurs] = valider_vehicule($_POST);
    $valeurs = $data;
    if (!$erreurs) {
        try {
            flash('ok', vehicule_modifier($pdo, $id, $data));
            rediriger('admin/vehicules/liste.php');
        } catch (Throwable $t) {
            signaler_exception($t);
        }
    } else {
        flash('bad', 'Le formulaire contient des erreurs : corrigez les champs signalés.');
    }
}

$titre = 'Modifier le véhicule';
$menu  = 'vehicules';
$bouton = 'Enregistrer les modifications';
$retour = lien('admin/vehicules/liste.php');
require __DIR__ . '/../../includes/header.php';
?>
<div class="head"><div><h1>Modifier le véhicule <?= e($vehicule['matricule']) ?></h1></div></div>
<?php require __DIR__ . '/../../includes/form_vehicule.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
