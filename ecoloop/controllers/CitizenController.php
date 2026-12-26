<?php
// Contrôleur Citizen (back office) : suivi des citoyens, suspension / réactivation
require_once __DIR__ . '/../models/Citizen.php';
require_once __DIR__ . '/../models/District.php';

class CitizenController
{
        // FRONT : mon espace (points, quartier, classement) ; je peux changer de quartier
    public function space(): void
    {
        requireLogin();
        $me = Citizen::find(currentUser()['id']);
        if ($me === null) {
            flash('Cet espace est réservé aux citoyens.');
            redirect('profile');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $districtId = (int) ($_POST['district_id'] ?? 0) ?: null; // "" -> null (aucun quartier)
            if ($districtId !== null && empty(District::withStats($districtId))) {
                $errors['district'] = 'Quartier inconnu.';
            } else {
                Citizen::setDistrict($me['id'], $districtId);
                flash('Quartier mis à jour.');
                redirect('space');
            }
        }
        $rank = Citizen::rank($me['id']);
        $rankInDistrict = $me['district_id'] ? Citizen::rank($me['id'], true) : null;
        $rows = $me['district_id'] ? District::withStats((int) $me['district_id']) : [];
        $district = $rows[0] ?? null;
        $districts = District::all();
        view('front/space', compact('me', 'errors', 'rank', 'rankInDistrict', 'district', 'districts'));
    }
    // BACK : liste des citoyens avec recherche, filtre par quartier et par statut
    public function index(): void
    {
        requireAdmin();
        $q = trim($_GET['q'] ?? '');
        $districtId = (int) ($_GET['district'] ?? 0);
        $status = $_GET['status'] ?? '';
        $citizens = Citizen::all($q, $districtId, $status);
        $districts = District::all();
        view('admin/citizens', compact('citizens', 'districts', 'q', 'districtId', 'status'));
    }

    // BACK : suspendre ou réactiver un citoyen (POST + CSRF), puis retour à la liste avec les mêmes filtres
    public function toggle(): void
    {
        requireAdmin();
        checkCsrf();
        $citizen = Citizen::toggleStatus((int) ($_POST['id'] ?? 0));
        if ($citizen === null) {
            flash('Citoyen introuvable.');
        } else {
            flash($citizen['name'] . ($citizen['status'] === 'suspendu' ? ' est maintenant suspendu.' : ' est de nouveau actif.'));
        }
        $back = array_filter([
            'q' => trim($_POST['q'] ?? ''),
            'district' => (int) ($_POST['district'] ?? 0),
            'status' => $_POST['status'] ?? '',
        ]);
        redirect('admin/citizens' . ($back ? '&' . http_build_query($back) : ''));
    }
    public function ranking(): void
    {
        $districtId = (int) ($_GET['district'] ?? 0);
        $top = Citizen::top(20, $districtId);
        $districts = District::all();
        view('front/ranking', compact('top', 'districts', 'districtId'));
    }
}
