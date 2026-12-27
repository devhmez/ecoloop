<?php
require_once __DIR__ . '/../models/Category.php';

class CategoryController
{
    public function index(): void
    {
        requireLogin();
        view('front/categories', ['categories' => Category::all()]);
    }

    public function adminList(): void
    {
        requireAdmin();
        view('admin/categories', ['categories' => Category::all()]);
    }

    public function adminForm(): void
    {
        requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        $c = $id > 0 ? Category::find($id) : ['nom' => '', 'couleur' => '#6DB33F', 'icone' => 'recycle', 'description' => ''];
        if (!$c) {
            flash('Catégorie introuvable.', 'error');
            redirect('admin/categories');
        }
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            foreach (['nom', 'couleur', 'icone', 'description'] as $k) $c[$k] = trim((string)($_POST[$k] ?? ''));
            $errors = Category::validate($c, $id);
            if (!$errors) {
                $id > 0 ? Category::update($id, $c) : Category::create($c);
                flash($id > 0 ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
                redirect('admin/categories');
            }
            http_response_code(422);
        }
        view('admin/category-form', compact('c', 'id', 'errors'));
    }

    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        if (Category::delete((int)($_POST['id'] ?? 0))) {
            flash('Catégorie supprimée.');
        } else {
            flash('Impossible : des signalements ou des centres utilisent cette catégorie.', 'error');
        }
        redirect('admin/categories');
    }
}
