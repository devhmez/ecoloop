<?php
require_once __DIR__ . '/../models/Citizen.php';
require_once __DIR__ . '/../models/District.php';

class CitizenController
{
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

    public function space(): void
    {
        requireLogin();
        $me = Citizen::find(currentUser()['id']);
        if ($me === null) {
            flash('Cet espace est réservé aux citoyens.', 'error');
            redirect('profile');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $districtId = (int) ($_POST['district_id'] ?? 0) ?: null;
            if ($districtId !== null && !District::exists($districtId)) {
                $errors['district'] = 'Quartier inconnu.';
            } else {
                Citizen::setDistrict($me['id'], $districtId);
                flash('Quartier mis à jour.');
                redirect('space');
            }
        }
        $rank = Citizen::rank($me['id']);
        $rankInDistrict = $me['district_id'] !== null ? Citizen::rank($me['id'], true) : null;
        $districts = District::all();
        view('front/space', compact('me', 'errors', 'rank', 'rankInDistrict', 'districts'));
    }

    public function ranking(): void
    {
        $districtId = (int) ($_GET['district'] ?? 0);
        $top = Citizen::top(20, $districtId);
        $districts = District::all();
        view('front/ranking', compact('top', 'districts', 'districtId'));
    }
}
