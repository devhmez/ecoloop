<?php
// Contrôleur Chauffeur : les signalements assignés au chauffeur connecté
require_once __DIR__ . '/../models/WasteReport.php';

class DriverController
{
    public function index(): void
    {
        requireRole('chauffeur');
        $u = currentUser();
        render('driver/reports', ['title' => 'My collections', 'user' => $u, 'list' => WasteReport::forDriver((int)$u['id']), 'flash' => flash()]);
    }

    public function done(): void
    {
        requireRole('chauffeur');
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        flash(WasteReport::markDone($id, (int)currentUser()['id']) ? "$id marked as collected." : 'Could not update this report.');
        redirect('driver');
    }
}
