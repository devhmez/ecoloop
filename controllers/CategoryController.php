<?php
// Contrôleur Catégories de déchet : page publique (front office) + CRUD (back office, admin)
require_once __DIR__ . '/../models/Category.php';

class CategoryController
{
    // FRONT : le citoyen consulte les catégories (lecture seule)
    public function index(): void
    {
        requireLogin();
        render('front/category/list', ['title' => 'Waste Categories', 'categories' => Category::all(), 'flash' => flash()]);
    }

    // BACK : liste (READ)
    public function adminList(): void
    {
        requireAdmin();
        render('back/category/list', ['title' => 'Waste Categories', 'categories' => Category::all(), 'flash' => flash()]);
    }

    // BACK : formulaire d'ajout / de modification (CREATE / UPDATE)
    public function adminForm(): void
    {
        requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        $c = $id > 0 ? Category::find($id) : ['nom' => '', 'couleur' => '#6DB33F', 'icone' => 'recycle', 'description' => ''];
        if (!$c) { http_response_code(404); exit('Catégorie introuvable.'); }
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            foreach (['nom', 'couleur', 'icone', 'description'] as $k) $c[$k] = trim((string)($_POST[$k] ?? ''));
            $errors = Category::validate($c, $id);
            if (!$errors) {
                $id > 0 ? Category::update($id, $c) : Category::create($c);
                flash($id > 0 ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
                redirect('admin.categories');
            }
            http_response_code(422);
        }
        render('back/category/form', ['title' => $id > 0 ? 'Edit category' : 'New category', 'c' => $c, 'id' => $id, 'errors' => $errors, 'flash' => flash()]);
    }

    // BACK : suppression (DELETE), refusée si la catégorie est utilisée
    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        flash(Category::delete((int)($_POST['id'] ?? 0)) ? 'Catégorie supprimée.' : 'Impossible : des signalements utilisent cette catégorie.');
        redirect('admin.categories');
    }
}