<?php
require_once __DIR__ . '/../models/Recompense.php';
require_once __DIR__ . '/../models/Echange.php';
require_once __DIR__ . '/../models/Badge.php';
require_once __DIR__ . '/../models/Citizen.php';
require_once __DIR__ . '/../models/User.php';

class RecompenseController
{
    public function catalogue(): void
    {
        requireLogin();
        $q = trim($_GET['q'] ?? '');
        $categorieId = (int) ($_GET['cat'] ?? 0);
        $tri = $_GET['tri'] ?? '';

        $me = User::find(currentUser()['id']);
        Badge::refresh($me['id']);
        $badges = Badge::byUser($me['id']);
        $top = Citizen::top(5);
        $next = Recompense::next($me['points']);
        $recompenses = Recompense::catalogue($q, $categorieId, $tri);
        $categories = Recompense::categories();
        view('front/recompenses', compact('me', 'badges', 'top', 'next', 'recompenses', 'categories', 'q', 'categorieId', 'tri'));
    }

    public function index(): void
    {
        requireAdmin();
        $recompenses = Recompense::all();
        view('admin/recompenses', compact('recompenses'));
    }

    public function form(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $r = ['nom' => '', 'description' => '', 'cout_points' => '', 'stock' => '0', 'icone' => 'gift', 'teinte' => 'a', 'categorie_id' => null, 'actif' => 1];
        if ($id > 0) {
            $r = Recompense::find($id);
            if ($r === null) {
                redirect('admin/recompenses');
            }
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $r['nom'] = trim($_POST['nom'] ?? '');
            $r['description'] = trim($_POST['description'] ?? '');
            $r['cout_points'] = trim($_POST['cout_points'] ?? '');
            $r['stock'] = trim($_POST['stock'] ?? '');
            $r['icone'] = $_POST['icone'] ?? '';
            $r['teinte'] = $_POST['teinte'] ?? '';
            $r['categorie_id'] = ($_POST['categorie_id'] ?? '') === '' ? null : (int) $_POST['categorie_id'];
            $r['actif'] = isset($_POST['actif']) ? 1 : 0;
            $errors = Recompense::validate($r);
            if (empty($errors)) {
                if ($id > 0) {
                    Recompense::update($id, $r);
                    flash('Récompense modifiée.');
                } else {
                    Recompense::create($r);
                    flash('Récompense ajoutée.');
                }
                redirect('admin/recompenses');
            }
        }
        $categories = Recompense::categories();
        view('admin/recompense-form', compact('id', 'r', 'categories', 'errors'));
    }

    public function toggle(): void
    {
        requireAdmin();
        checkCsrf();
        Recompense::toggle((int) ($_POST['id'] ?? 0));
        flash('Visibilité modifiée.');
        redirect('admin/recompenses');
    }

    public function restock(): void
    {
        requireAdmin();
        checkCsrf();
        Recompense::restock((int) ($_POST['id'] ?? 0));
        flash('10 unités ajoutées au stock.');
        redirect('admin/recompenses');
    }

    public function delete(): void
    {
        requireAdmin();
        checkCsrf();
        if (Recompense::delete((int) ($_POST['id'] ?? 0))) {
            flash('Récompense supprimée.');
        } else {
            flash('Cette récompense a déjà été échangée : masque-la au lieu de la supprimer.', 'error');
        }
        redirect('admin/recompenses');
    }
}
