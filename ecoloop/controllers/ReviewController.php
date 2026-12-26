<?php
// Contrôleur Review : avis des citoyens (front office) et modération (back office)
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../models/Citizen.php';
require_once __DIR__ . '/../models/District.php';

class ReviewController
{
    // Renvoie le citoyen connecté ; un admin n'a pas de profil citoyen, donc pas d'avis
    private function citizen(): array
    {
        requireLogin();
        $me = Citizen::find(currentUser()['id']);
        if ($me === null) {
            flash('Seul un citoyen peut donner un avis.');
            redirect('profile');
        }
        return $me;
    }

    // FRONT : mes avis
    public function mine(): void
    {
        $me = $this->citizen();
        $reviews = Review::byUser($me['id']);
        // Règle métier : un seul avis par quartier, et seulement sur le quartier où j'habite
        $canAdd = $me['district_id'] !== null
            && !in_array((int) $me['district_id'], array_map('intval', array_column($reviews, 'district_id')), true);
        view('front/reviews', compact('me', 'reviews', 'canAdd'));
    }

    // FRONT : donner un avis (sans id) ou modifier le mien (avec id)
    public function form(): void
    {
        $me = $this->citizen();
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $r = Review::findOwned($id, $me['id']);
            if ($r === null) {
                flash('Avis introuvable.');
                redirect('reviews');
            }
        } else {
            if ($me['district_id'] === null) {
                flash("Choisis d'abord ton quartier.");
                redirect('space');
            }
            foreach (Review::byUser($me['id']) as $old) {
                if ((int) $old['district_id'] === (int) $me['district_id']) {
                    flash('Tu as déjà donné ton avis sur ce quartier : tu peux le modifier.');
                    redirect('review-form&id=' . (int) $old['id']);
                }
            }
            $r = ['note' => '', 'commentaire' => '', 'district' => $me['district']];
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $r['note'] = $_POST['note'] ?? '';
            // Le navigateur envoie les retours à la ligne en \r\n : on compte un seul caractère, comme en JS
            $r['commentaire'] = str_replace("\r\n", "\n", trim($_POST['commentaire'] ?? ''));
            $errors = Review::validate($r['note'], $r['commentaire']);
            if (empty($errors)) {
                if ($id > 0) {
                    Review::update($id, (int) $r['note'], $r['commentaire']);
                    flash('Avis modifié.');
                } else {
                    Review::create($me['id'], (int) $me['district_id'], (int) $r['note'], $r['commentaire']);
                    flash('Merci pour ton avis !');
                }
                redirect('reviews');
            }
        }
        view('front/review-form', compact('r', 'id', 'errors'));
    }

    // FRONT : supprimer mon avis
    public function delete(): void
    {
        $me = $this->citizen();
        checkCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if (Review::findOwned($id, $me['id']) === null) {
            flash('Avis introuvable.');
        } else {
            Review::delete($id);
            flash('Avis supprimé.');
        }
        redirect('reviews');
    }

    // BACK : tous les avis, filtrés par quartier et par statut
    public function index(): void
    {
        requireAdmin();
        $districtId = (int) ($_GET['district'] ?? 0);
        $status = $_GET['status'] ?? '';
        $reviews = Review::all($districtId, $status);
        $districts = District::all();
        view('admin/reviews', compact('reviews', 'districts', 'districtId', 'status'));
    }

    // BACK : masquer ou réafficher un avis
    public function toggle(): void
    {
        requireAdmin();
        checkCsrf();
        Review::toggleStatus((int) ($_POST['id'] ?? 0));
        flash("Statut de l'avis mis à jour.");
        redirect('admin/reviews');
    }

    // BACK : supprimer un avis
    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        Review::delete((int) ($_POST['id'] ?? 0));
        flash('Avis supprimé.');
        redirect('admin/reviews');
    }
}