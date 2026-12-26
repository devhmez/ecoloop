<?php
require_once __DIR__ . '/../models/WasteReport.php';

class DriverController
{
    public function index(): void
    {
        requireRole('chauffeur');
        $u = currentUser();
        view('driver/reports', ['list' => WasteReport::forDriver((int)$u['id'])]);
    }

    public function done(): void
    {
        requireRole('chauffeur');
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        if (WasteReport::markDone($id, (int)currentUser()['id'])) {
            flash("Signalement $id marqué comme collecté.");
        } else {
            flash('Impossible de modifier ce signalement.', 'error');
        }
        redirect('driver');
    }
}
