<?php
// Contrôleur Dashboard : statistiques du back office (véhicules et collectes)
require_once __DIR__ . '/../models/Collecte.php';
require_once __DIR__ . '/../models/Vehicule.php';
require_once __DIR__ . '/../models/User.php';

class DashboardController
{
    // BACK : tableau de bord, tous les chiffres viennent de MySQL
    public function index(): void
    {
        requireAdmin();
        $vehicules = Vehicule::stats();
        $collectes = Collecte::stats();
        $users = User::stats();
        $upcoming = Collecte::upcoming(6);
        $unassigned = Collecte::unassigned(5);
        $quantities = Collecte::quantitiesByType();
        view('admin/dashboard', compact('vehicules', 'collectes', 'users', 'upcoming', 'unassigned', 'quantities'));
    }
}
