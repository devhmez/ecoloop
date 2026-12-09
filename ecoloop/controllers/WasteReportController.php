<?php
// Contrôleur Signalements : formulaire citoyen (front office) + gestion admin (back office)
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/WasteReport.php';
require_once __DIR__ . '/../models/Category.php';

class WasteReportController
{
    // FRONT : GET affiche le formulaire, POST l'enregistre
    public function report(): void
    {
        requireLogin();
        $_SERVER['REQUEST_METHOD'] === 'POST' ? $this->store() : $this->index();
    }

    private function index(array $values = [], array $errors = []): void
    {
        render('front/waste_report/report', [
            'title'  => 'Report Waste',
            'values' => $values + ['cat' => '', 'loc' => '', 'desc' => '', 'pref' => WasteReport::PREFERENCES[0], 'lat' => '', 'lng' => ''],
            'errors' => $errors,
            'categories' => Category::all(),
            'editing'    => null,
            'mine'   => WasteReport::mine(),
            'flash'  => flash(),
        ]);
    }

    private function store(): void
    {
        checkCsrf();
        $values = [];
        foreach (['cat', 'loc', 'desc', 'pref', 'lat', 'lng'] as $k) $values[$k] = trim((string)($_POST[$k] ?? ''));
        $errors = WasteReport::validate($values);
        if ($errors) { http_response_code(422); $this->index($values, $errors); return; }
        $r = WasteReport::create($values);
        flash("Report {$r['id']} submitted. Thank you!");
        redirect('report');                       // Post/Redirect/Get
    }

    // FRONT : modifier un de ses signalements (seulement s'il est encore "Pending")
    public function edit(): void
    {
        requireLogin();
        $id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
        $r = WasteReport::find($id);
        if (!$r || $r['user_id'] !== (int)currentUser()['id'] || $r['status'] !== 'Pending') {
            flash('Ce signalement ne peut plus être modifié.');
            redirect('report');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->form($id, ['cat' => (string)$r['cat_id'], 'loc' => $r['loc'], 'desc' => $r['desc'], 'pref' => $r['pref'], 'lat' => (string)($r['lat'] ?? ''), 'lng' => (string)($r['lng'] ?? '')], []);
            return;
        }
        checkCsrf();
        $values = [];
        foreach (['cat', 'loc', 'desc', 'pref', 'lat', 'lng'] as $k) $values[$k] = trim((string)($_POST[$k] ?? ''));
        $errors = WasteReport::validate($values);
        if ($errors) { http_response_code(422); $this->form($id, $values, $errors); return; }
        WasteReport::updateOwn($id, $values);
        flash("Report $id updated.");
        redirect('report');
    }

    private function form(string $id, array $values, array $errors): void
    {
        render('front/waste_report/report', [
            'title' => 'Edit report', 'values' => $values, 'errors' => $errors,
            'categories' => Category::all(), 'editing' => $id, 'mine' => WasteReport::mine(), 'flash' => flash(),
        ]);
    }

    // FRONT : supprimer un de ses signalements (seulement "Pending")
    public function delete(): void
    {
        requireLogin();
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        flash(WasteReport::deleteOwn($id) ? "Report $id deleted." : 'Ce signalement ne peut plus être supprimé.');
        redirect('report');
    }

    // BACK : liste, détail, changement de statut, assignation d'un chauffeur
    public function adminList(): void
    {
        requireAdmin();
        $q = trim((string)($_GET['q'] ?? ''));
        $status = in_array($_GET['status'] ?? '', WasteReport::STATUSES, true) ? $_GET['status'] : 'All';
        render('back/waste_report/list', [
            'title' => 'Waste Reports', 'q' => $q, 'status' => $status,
            'list' => WasteReport::search($q, $status), 'flash' => flash(),
        ]);
    }

    public function adminShow(): void
    {
        requireAdmin();
        $report = WasteReport::find((string)($_GET['id'] ?? ''));
        if (!$report) { http_response_code(404); exit('Report not found.'); }
        render('back/waste_report/detail', ['title' => 'Report ' . $report['id'], 'report' => $report, 'drivers' => User::drivers(), 'flash' => flash()]);
    }

    public function adminStatus(): void
    {
        requireAdmin();
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        flash(WasteReport::setStatus($id, (string)($_POST['status'] ?? '')) ? "$id updated." : 'Could not update this report.');
        redirect('admin.report', ['id' => $id]);
    }

    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        flash(WasteReport::delete($id) ? "$id deleted." : 'Could not delete this report.');
        redirect('admin.reports');
    }

    public function adminAssign(): void
    {
        requireAdmin();
        checkCsrf();
        $id       = (string)($_POST['id'] ?? '');
        $driverId = (int)($_POST['driver_id'] ?? 0);
        $valid    = in_array($driverId, array_map('intval', array_column(User::drivers(), 'id')), true);
        flash($valid && WasteReport::assign($id, $driverId) ? "$id assigned." : 'Choose a driver.');
        redirect('admin.report', ['id' => $id]);
    }

    // ---- JSON pour les pages HTML statiques ----
    private function apiGuard(bool $adminOnly): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $u = currentUser();
        if (!$u) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }
        if ($adminOnly && $u['role'] !== 'admin') { http_response_code(403); echo json_encode(['error' => 'forbidden']); exit; }
    }

    public function apiReports(): void
    {
        if (!empty($_GET['mine'])) { $this->apiGuard(false); echo json_encode(WasteReport::mine()); return; }
        $this->apiGuard(true);
        echo !empty($_GET['id']) ? json_encode(WasteReport::find((string)$_GET['id'])) : json_encode(WasteReport::all());
    }

    public function apiCategories(): void
    {
        $this->apiGuard(false);
        echo json_encode(array_map(fn($c) => [
            'id' => (int)$c['id'], 'nom' => $c['nom'], 'couleur' => $c['couleur'],
            'icon_svg' => icon($c['icone'], 16), 'description' => $c['description'], 'total' => (int)$c['total'],
        ], Category::all()));
    }

    public function apiDrivers(): void
    {
        $this->apiGuard(true);
        echo json_encode(User::drivers());
    }

    // Le jeton CSRF pour les pages HTML statiques (elles ne peuvent pas l'écrire elles-mêmes)
    public function apiCsrf(): void
    {
        $this->apiGuard(false);
        echo json_encode(['csrf' => csrf()]);
    }
}