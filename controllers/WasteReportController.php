<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/WasteReport.php';
require_once __DIR__ . '/../models/Category.php';

class WasteReportController
{
    public function report(): void
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->store();
        } else {
            $this->index();
        }
    }

    private function index(array $values = [], array $errors = []): void
    {
        $this->form('', $values + ['cat' => '', 'loc' => '', 'desc' => '', 'pref' => WasteReport::PREFERENCES[0], 'lat' => '', 'lng' => ''], $errors);
    }

    private function store(): void
    {
        checkCsrf();
        $values = [];
        foreach (['cat', 'loc', 'desc', 'pref', 'lat', 'lng'] as $k) $values[$k] = trim((string)($_POST[$k] ?? ''));
        $errors = WasteReport::validate($values);
        if ($errors) { http_response_code(422); $this->index($values, $errors); return; }
        $r = WasteReport::create($values);
        flash("Signalement {$r['id']} envoyé. Merci !");
        redirect('report');
    }

    public function edit(): void
    {
        requireLogin();
        $id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
        $r = WasteReport::find($id);
        if (!$r || $r['user_id'] !== (int)currentUser()['id'] || $r['status'] !== 'Pending') {
            flash('Ce signalement ne peut plus être modifié.', 'error');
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
        flash("Signalement $id modifié.");
        redirect('report');
    }

    private function form(string $editing, array $values, array $errors): void
    {
        view('front/report', [
            'values' => $values, 'errors' => $errors, 'editing' => $editing,
            'categories' => Category::all(), 'mine' => WasteReport::mine(),
        ]);
    }

    public function delete(): void
    {
        requireLogin();
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        if (WasteReport::deleteOwn($id)) {
            flash("Signalement $id supprimé.");
        } else {
            flash('Ce signalement ne peut plus être supprimé.', 'error');
        }
        redirect('report');
    }

    public function adminList(): void
    {
        requireAdmin();
        $q = trim((string)($_GET['q'] ?? ''));
        $status = isset(WasteReport::STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : 'All';
        $list = WasteReport::search($q, $status);
        view('admin/reports', compact('list', 'q', 'status'));
    }

    public function adminShow(): void
    {
        requireAdmin();
        $report = WasteReport::find((string)($_GET['id'] ?? ''));
        if (!$report) {
            flash('Signalement introuvable.', 'error');
            redirect('admin/reports');
        }
        $drivers = User::drivers();
        view('admin/report', compact('report', 'drivers'));
    }

    public function adminStatus(): void
    {
        requireAdmin();
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        if (WasteReport::setStatus($id, (string)($_POST['status'] ?? ''))) {
            flash("Statut du signalement $id modifié.");
        } else {
            flash('Impossible de modifier ce signalement.', 'error');
        }
        redirect('admin/report&id=' . urlencode($id));
    }

    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        $id = (string)($_POST['id'] ?? '');
        if (WasteReport::delete($id)) {
            flash("Signalement $id supprimé.");
        } else {
            flash('Impossible de supprimer ce signalement.', 'error');
        }
        redirect('admin/reports');
    }

    public function adminAssign(): void
    {
        requireAdmin();
        checkCsrf();
        $id       = (string)($_POST['id'] ?? '');
        $driverId = (int)($_POST['driver_id'] ?? 0);
        $valid    = in_array($driverId, array_map('intval', array_column(User::drivers(), 'id')), true);
        if ($valid && WasteReport::assign($id, $driverId)) {
            flash("Signalement $id assigné.");
        } else {
            flash('Choisis un chauffeur.', 'error');
        }
        redirect('admin/report&id=' . urlencode($id));
    }
}
