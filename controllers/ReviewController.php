<?php
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../models/Citizen.php';
require_once __DIR__ . '/../models/District.php';

class ReviewController
{
    private function citizen(): array
    {
        requireLogin();
        $me = Citizen::find(currentUser()['id']);
        if ($me === null) {
            flash('Seul un citoyen peut donner un avis.', 'error');
            redirect('profile');
        }
        return $me;
    }

    public function mine(): void
    {
        $me = $this->citizen();
        $reviews = Review::byUser($me['id']);
        $canAdd = $me['district_id'] !== null
            && !in_array((int) $me['district_id'], array_map('intval', array_column($reviews, 'district_id')), true);
        view('front/reviews', compact('me', 'reviews', 'canAdd'));
    }

    public function form(): void
    {
        $me = $this->citizen();
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $r = Review::findOwned($id, $me['id']);
            if ($r === null) {
                flash('Avis introuvable.', 'error');
                redirect('reviews');
            }
        } else {
            if ($me['district_id'] === null) {
                flash("Choisis d'abord ton quartier.", 'warn');
                redirect('space');
            }
            foreach (Review::byUser($me['id']) as $old) {
                if ((int) $old['district_id'] === (int) $me['district_id']) {
                    flash('Tu as déjà donné ton avis sur ce quartier : tu peux le modifier.', 'warn');
                    redirect('review-form&id=' . (int) $old['id']);
                }
            }
            $r = ['note' => '', 'commentaire' => '', 'district' => $me['district']];
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $r['note'] = $_POST['note'] ?? '';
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

    public function delete(): void
    {
        $me = $this->citizen();
        checkCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if (Review::findOwned($id, $me['id']) === null) {
            flash('Avis introuvable.', 'error');
        } else {
            Review::delete($id);
            flash('Avis supprimé.');
        }
        redirect('reviews');
    }

    public function index(): void
    {
        requireAdmin();
        $districtId = (int) ($_GET['district'] ?? 0);
        $status = $_GET['status'] ?? '';
        $reviews = Review::all($districtId, $status);
        $districts = District::all();
        view('admin/reviews', compact('reviews', 'districts', 'districtId', 'status'));
    }

    public function toggle(): void
    {
        requireAdmin();
        checkCsrf();
        Review::toggleStatus((int) ($_POST['id'] ?? 0));
        flash("Statut de l'avis mis à jour.");
        redirect('admin/reviews');
    }

    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        Review::delete((int) ($_POST['id'] ?? 0));
        flash('Avis supprimé.');
        redirect('admin/reviews');
    }
}
