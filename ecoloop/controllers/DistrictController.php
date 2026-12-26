<?php
// Contrôleur District : pages publiques (front office) et gestion des quartiers (back office)
require_once __DIR__ . '/../models/District.php';
require_once __DIR__ . '/../models/Citizen.php';
require_once __DIR__ . '/../models/Review.php';

class DistrictController
{
    // FRONT : tous les quartiers (visible sans connexion)
    public function publicList(): void
    {
        $districts = District::withStats();
        view('front/districts', compact('districts'));
    }

    // FRONT : un quartier, son classement de citoyens et ses avis
    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $rows = District::withStats($id);
        if (empty($rows)) {
            http_response_code(404);
            exit('Quartier introuvable.');
        }
        $district = $rows[0];
        $top = Citizen::top(10, $id);
        $reviews = Review::all($id, 'visible');
        view('front/district', compact('district', 'top', 'reviews'));
    }

    // BACK : liste des quartiers
    public function index(): void
    {
        requireAdmin();
        $districts = District::withStats();
        view('admin/districts', compact('districts'));
    }

    // BACK : ajouter (sans id) ou modifier (avec id) un quartier
    public function form(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $d = $id > 0 ? District::find($id) : ['name' => '', 'collection_day' => 'Lundi', 'recycling_rate' => '0'];
        if ($d === null) {
            redirect('admin/districts');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $d['name'] = trim($_POST['name'] ?? '');
            $d['collection_day'] = $_POST['collection_day'] ?? '';
            $d['recycling_rate'] = trim($_POST['recycling_rate'] ?? '');
            $errors = District::validate($d['name'], $d['collection_day'], $d['recycling_rate'], $id ?: null);
            if (empty($errors)) {
                if ($id > 0) {
                    District::update($id, $d['name'], $d['collection_day'], (int) $d['recycling_rate']);
                    flash('Quartier modifié.');
                } else {
                    District::create($d['name'], $d['collection_day'], (int) $d['recycling_rate']);
                    flash('Quartier ajouté.');
                }
                redirect('admin/districts');
            }
        }
        view('admin/district-form', compact('d', 'id', 'errors'));
    }

    // BACK : supprimer un quartier (formulaire POST + CSRF)
    public function delete(): void
    {
        requireAdmin();
        checkCsrf();
        District::delete((int) ($_POST['id'] ?? 0));
        flash('Quartier supprimé. Ses citoyens n\'ont plus de quartier.');
        redirect('admin/districts');
    }
}