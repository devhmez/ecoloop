<?php
// Contrôleur frontal : toutes les pages passent par ici (index.php?r=nom-de-la-page)
session_start();
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/WasteReportController.php';
require_once __DIR__ . '/controllers/DriverController.php';
require_once __DIR__ . '/controllers/CategoryController.php';

$auth    = new AuthController();
$users   = new UserController();
$reports = new WasteReportController();
$driver  = new DriverController();
$cats    = new CategoryController();

$routes = [
    // Utilisateurs (partie de l'équipe)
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

    // Signalements (ma partie)
    'report'        => [$reports, 'report'],
    'admin.reports' => [$reports, 'adminList'],
    'admin.report'  => [$reports, 'adminShow'],
    'admin.status'  => [$reports, 'adminStatus'],
    'admin.assign'  => [$reports, 'adminAssign'],
    'report.edit'   => [$reports, 'edit'],
    'report.delete' => [$reports, 'delete'],
    'admin.report.delete' => [$reports, 'adminDelete'],
    'categories'    => [$cats, 'index'],
    'admin.categories'         => [$cats, 'adminList'],
    'admin.category.form'      => [$cats, 'adminForm'],
    'admin.category.delete'    => [$cats, 'adminDelete'],
    'driver'        => [$driver, 'index'],
    'driver.done'   => [$driver, 'done'],
    'api.reports'   => [$reports, 'apiReports'],
    'api.drivers'   => [$reports, 'apiDrivers'],
    'api.categories' => [$reports, 'apiCategories'],
    'api.csrf'      => [$reports, 'apiCsrf'],
];

$route = $_GET['r'] ?? (currentUser() ? 'profile' : 'login');
if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}
$routes[$route]();