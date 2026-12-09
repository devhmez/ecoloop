<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pdo = ecoloop_db();

$valeurs = ['matricule' => '', 'type_vehicule' => '', 'modele' => '', 'capacite' => '', 'statut' => 'Disponible'];
$erreurs = [];

if (est_post()) {
    verifier_csrf();
    [$data, $erreurs] = valider_vehicule($_POST);
    $valeurs = $data;
    if (!$erreurs) {
        try {
            vehicule_creer($pdo, $data);
            flash('ok', 'Véhicule ' . $data['matricule'] . ' ajouté.');
            rediriger('admin/vehicules/liste.php');
        } catch (Throwable $t) {
            if ($t instanceof RegleMetierException) { $erreurs['matricule'] = $t->getMessage(); }
            signaler_exception($t);
        }
    } else {
        flash('bad', 'Le formulaire contient des erreurs : corrigez les champs signalés.');
    }
}

$titre = 'Ajouter un véhicule';
$menu  = 'vehicules';
$bouton = 'Enregistrer le véhicule';
$retour = lien('admin/vehicules/liste.php');
$statut_verrouille = false;
require __DIR__ . '/../../includes/header.php';
?>
<div class="head"><div><h1>Ajouter un véhicule</h1></div></div>
<?php require __DIR__ . '/../../includes/form_vehicule.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
