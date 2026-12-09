<?php
/**
 * Configuration générale du module Collectes & Véhicules d'EcoLoop.
 */

// Dossier du projet dans htdocs (http://localhost/ecoloop). Mettre '' si le projet est à la racine.
define('BASE_URL', '/ecoloop');

// Nombre de lignes par page dans les tableaux.
define('PAR_PAGE', 10);

// true  : si aucune session n'existe, une session « admin » de démonstration est créée automatiquement
//         (pratique pour tester ce module seul).
// false : seul un administrateur déjà connecté par le reste du projet EcoLoop peut entrer.
define('ECOLOOP_DEMO_ADMIN', true);
