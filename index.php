<?php
session_start();
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/CitizenController.php';
require_once __DIR__ . '/controllers/DistrictController.php';
require_once __DIR__ . '/controllers/ReviewController.php';
require_once __DIR__ . '/controllers/ScanController.php';
require_once __DIR__ . '/controllers/MateriauController.php';
require_once __DIR__ . '/controllers/CentreController.php';
require_once __DIR__ . '/controllers/WasteReportController.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/DriverController.php';
require_once __DIR__ . '/controllers/CollecteController.php';
require_once __DIR__ . '/controllers/VehiculeController.php';
require_once __DIR__ . '/controllers/PickupController.php';
require_once __DIR__ . '/controllers/RecompenseController.php';
require_once __DIR__ . '/controllers/EchangeController.php';

$auth = new AuthController();
$users = new UserController();
$dashboard = new DashboardController();
$citizens = new CitizenController();
$districts = new DistrictController();
$reviews = new ReviewController();
$scans = new ScanController();
$materiaux = new MateriauController();
$centres = new CentreController();
$reports = new WasteReportController();
$categories = new CategoryController();
$driver = new DriverController();
$collectes = new CollecteController();
$vehicules = new VehiculeController();
$pickups = new PickupController();
$recompenses = new RecompenseController();
$echanges = new EchangeController();

$routes = [
    'register'     => [$auth, 'register'],
    'login'        => [$auth, 'login'],
    'logout'       => [$auth, 'logout'],
    'forgot'       => [$auth, 'forgot'],
    'reset'        => [$auth, 'reset'],
    'profile'      => [$users, 'profile'],
    'password'     => [$users, 'password'],
    'admin/users'  => [$users, 'index'],
    'admin/form'   => [$users, 'form'],
    'admin/delete' => [$users, 'delete'],
    'admin/dashboard' => [$dashboard, 'index'],

    'districts'             => [$districts, 'publicList'],
    'ranking'               => [$citizens, 'ranking'],
    'admin/citizens'        => [$citizens, 'index'],
    'admin/toggle'          => [$citizens, 'toggle'],
    'admin/districts'       => [$districts, 'index'],
    'admin/district-form'   => [$districts, 'form'],
    'admin/district-delete' => [$districts, 'delete'],
    'space'                 => [$citizens, 'space'],
    'district'              => [$districts, 'show'],
    'reviews'               => [$reviews, 'mine'],
    'review-form'           => [$reviews, 'form'],
    'review-delete'         => [$reviews, 'delete'],
    'admin/reviews'         => [$reviews, 'index'],
    'admin/review-toggle'   => [$reviews, 'toggle'],
    'admin/review-delete'   => [$reviews, 'adminDelete'],

    'scanner'               => [$scans, 'scanner'],
    'scanner/historique'    => [$scans, 'history'],
    'admin/scans'           => [$scans, 'index'],
    'admin/scan-form'       => [$scans, 'edit'],
    'admin/scan-delete'     => [$scans, 'delete'],
    'admin/materiaux'       => [$materiaux, 'index'],
    'admin/materiau-form'   => [$materiaux, 'form'],
    'admin/materiau-delete' => [$materiaux, 'delete'],

    'centres'              => [$centres, 'index'],
    'admin/centres'        => [$centres, 'adminIndex'],
    'admin/centre-form'    => [$centres, 'adminForm'],
    'admin/centre-delete'  => [$centres, 'adminDelete'],
    'admin/centres-export' => [$centres, 'adminExport'],

    'report'                => [$reports, 'report'],
    'report/edit'           => [$reports, 'edit'],
    'report/delete'         => [$reports, 'delete'],
    'categories'            => [$categories, 'index'],
    'driver'                => [$driver, 'index'],
    'driver/done'           => [$driver, 'done'],
    'admin/reports'         => [$reports, 'adminList'],
    'admin/report'          => [$reports, 'adminShow'],
    'admin/report-status'   => [$reports, 'adminStatus'],
    'admin/report-assign'   => [$reports, 'adminAssign'],
    'admin/report-delete'   => [$reports, 'adminDelete'],
    'admin/categories'      => [$categories, 'adminList'],
    'admin/category-form'   => [$categories, 'adminForm'],
    'admin/category-delete' => [$categories, 'adminDelete'],

    'pickups'                => [$pickups, 'index'],
    'pickups/new'            => [$pickups, 'create'],
    'pickups/show'           => [$pickups, 'show'],
    'pickups/cancel'         => [$pickups, 'cancel'],
    'admin/collectes'        => [$collectes, 'index'],
    'admin/collectes/show'   => [$collectes, 'show'],
    'admin/collectes/form'   => [$collectes, 'form'],
    'admin/collectes/assign' => [$collectes, 'assign'],
    'admin/collectes/status' => [$collectes, 'status'],
    'admin/collectes/delete' => [$collectes, 'delete'],
    'admin/vehicules'        => [$vehicules, 'index'],
    'admin/vehicules/form'   => [$vehicules, 'form'],
    'admin/vehicules/status' => [$vehicules, 'status'],
    'admin/vehicules/delete' => [$vehicules, 'delete'],

    'recompenses'              => [$recompenses, 'catalogue'],
    'echanger'                 => [$echanges, 'create'],
    'echanges'                 => [$echanges, 'mine'],
    'echanges/cancel'          => [$echanges, 'cancel'],
    'admin/recompenses'        => [$recompenses, 'index'],
    'admin/recompense-form'    => [$recompenses, 'form'],
    'admin/recompense-toggle'  => [$recompenses, 'toggle'],
    'admin/recompense-restock' => [$recompenses, 'restock'],
    'admin/recompense-delete'  => [$recompenses, 'delete'],
    'admin/echanges'           => [$echanges, 'index'],
    'admin/echange-status'     => [$echanges, 'status'],
];

$route = $_GET['r'] ?? (currentUser() ? 'profile' : 'login');
if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}
$routes[$route]();
