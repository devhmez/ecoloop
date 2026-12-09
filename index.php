<?php
// Contrôleur frontal : toutes les pages passent par ici (index.php?r=nom-de-la-page)
session_start();
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/CollecteController.php';
require_once __DIR__ . '/controllers/VehiculeController.php';
require_once __DIR__ . '/controllers/PickupController.php';

$auth = new AuthController();
$users = new UserController();
$dashboard = new DashboardController();
$collectes = new CollecteController();
$vehicules = new VehiculeController();
$pickups = new PickupController();

$routes = [
    'register'    => [$auth, 'register'],
    'login'       => [$auth, 'login'],
    'logout'      => [$auth, 'logout'],
    'forgot'      => [$auth, 'forgot'],
    'reset'       => [$auth, 'reset'],
    'profile'     => [$users, 'profile'],
    'password'    => [$users, 'password'],
    'admin/users' => [$users, 'index'],
    'admin/form'  => [$users, 'form'],
    'admin/delete' => [$users, 'delete'],

    // Module Collectes (Pickup) et Véhicules : back office
    'admin/dashboard'         => [$dashboard, 'index'],
    'admin/collectes'         => [$collectes, 'index'],
    'admin/collectes/show'    => [$collectes, 'show'],
    'admin/collectes/form'    => [$collectes, 'form'],
    'admin/collectes/assign'  => [$collectes, 'assign'],
    'admin/collectes/status'  => [$collectes, 'status'],
    'admin/collectes/delete'  => [$collectes, 'delete'],
    'admin/vehicules'         => [$vehicules, 'index'],
    'admin/vehicules/form'    => [$vehicules, 'form'],
    'admin/vehicules/status'  => [$vehicules, 'status'],
    'admin/vehicules/delete'  => [$vehicules, 'delete'],

    // Module Collectes (Pickup) : front office
    'pickups'        => [$pickups, 'index'],
    'pickups/new'    => [$pickups, 'create'],
    'pickups/show'   => [$pickups, 'show'],
    'pickups/cancel' => [$pickups, 'cancel'],
];

$route = $_GET['r'] ?? (currentUser() ? 'profile' : 'login');
if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}
$routes[$route]();
