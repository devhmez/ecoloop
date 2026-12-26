<?php
require_once __DIR__ . '/../models/Echange.php';
require_once __DIR__ . '/../models/User.php';

class EchangeController
{
    public function create(): void
    {
        requireLogin();
        $me = User::find(currentUser()['id']);
        $r = Recompense::find((int) ($_GET['id'] ?? 0));
        $erreur = Echange::check($r, $me['points']);
        if ($erreur !== '') {
            flash($erreur, 'error');
            redirect('recompenses');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $code = Echange::create($me['id'], $r);
            flash('Échange réussi ! Ton code est ' . $code . '.');
            redirect('echanges');
        }
        view('front/echanger', compact('me', 'r'));
    }

    public function mine(): void
    {
        requireLogin();
        $echanges = Echange::byUser(currentUser()['id']);
        $historique = Points::history(currentUser()['id']);
        view('front/mes-echanges', compact('echanges', 'historique'));
    }

    public function cancel(): void
    {
        requireLogin();
        checkCsrf();
        $echange = Echange::find((int) ($_POST['id'] ?? 0));
        if ($echange !== null && $echange['utilisateur_id'] == currentUser()['id'] && $echange['statut'] === 'en_attente') {
            Echange::cancel($echange);
            flash('Échange annulé, tes points sont remboursés.');
        } else {
            flash('Cet échange ne peut pas être annulé.', 'error');
        }
        redirect('echanges');
    }

    public function index(): void
    {
        requireAdmin();
        $statut = $_GET['statut'] ?? '';
        if (!isset(Echange::STATUTS[$statut])) {
            $statut = '';
        }
        $echanges = Echange::all($statut);
        view('admin/echanges', compact('echanges', 'statut'));
    }

    public function status(): void
    {
        requireAdmin();
        checkCsrf();
        $echange = Echange::find((int) ($_POST['id'] ?? 0));
        $actuel = $echange['statut'] ?? '';
        $nouveau = $_POST['statut'] ?? '';

        if ($nouveau === 'annule' && ($actuel === 'en_attente' || $actuel === 'valide')) {
            Echange::cancel($echange);
            flash('Échange annulé, points remboursés.');
        } elseif ($nouveau === 'valide' && $actuel === 'en_attente') {
            Echange::setStatut($echange['id'], 'valide');
            flash('Échange validé.');
        } elseif ($nouveau === 'remis' && $actuel === 'valide') {
            Echange::setStatut($echange['id'], 'remis');
            flash('Récompense remise au citoyen.');
        } else {
            flash('Ce changement de statut est impossible.', 'error');
        }
        redirect('admin/echanges');
    }
}
