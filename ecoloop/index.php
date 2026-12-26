<?php
// Contrôleur frontal : toutes les pages passent par ici (index.php?r=nom-de-la-page)
session_start();
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/CitizenController.php';
require_once __DIR__ . '/controllers/DistrictController.php';
require_once __DIR__ . '/controllers/ReviewController.php';

$auth = new AuthController();
$users = new UserController();
$citizens = new CitizenController();
$districts = new DistrictController();
$reviews = new ReviewController();

$routes = [
    'districts'             => [$districts, 'publicList'],
    'ranking'               => [$citizens, 'ranking'],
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
    'admin/citizens'  => [$citizens, 'index'],
    'admin/toggle'    => [$citizens, 'toggle'],
    'admin/districts' => [$districts, 'index'],
    'admin/district-form'   => [$districts, 'form'],
    'admin/district-delete' => [$districts, 'delete'],
        // Avis : front office
    'reviews'       => [$reviews, 'mine'],
    'review-form'   => [$reviews, 'form'],
    'review-delete' => [$reviews, 'delete'],
    // Avis : back office (modération)
    'admin/reviews'       => [$reviews, 'index'],
    'admin/review-toggle' => [$reviews, 'toggle'],
    'admin/review-delete' => [$reviews, 'adminDelete'],
    'space'       => [$citizens, 'space'],
    'district' => [$districts, 'show'],
];

$route = $_GET['r'] ?? (currentUser() ? 'profile' : 'login');
if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}
$routes[$route]();
