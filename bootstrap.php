<?php
/**
 * Point d'entrée commun : à inclure en première ligne de chaque page admin.
 * Charge la config, démarre la session, vérifie les droits.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/services.php';

exiger_admin();
