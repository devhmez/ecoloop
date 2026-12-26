<?php
require_once __DIR__ . '/../models/Collecte.php';
require_once __DIR__ . '/../models/Vehicule.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/WasteReport.php';
require_once __DIR__ . '/../models/Echange.php';

class DashboardController
{
    public function index(): void
    {
        requireAdmin();
        $vehicules = Vehicule::stats();
        $collectes = Collecte::stats();
        $users = User::stats();
        $upcoming = Collecte::upcoming(6);
        $unassigned = Collecte::unassigned(100);
        $reportsPending = WasteReport::countBy('Pending');
        $echangesPending = Echange::countPending();
        $quantities = Collecte::quantitiesByType();
        view('admin/dashboard', compact('vehicules', 'collectes', 'users', 'upcoming', 'unassigned', 'quantities', 'reportsPending', 'echangesPending'));
    }
}
