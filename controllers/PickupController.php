<?php
require_once __DIR__ . '/../models/Collecte.php';

class PickupController
{
    public function index(): void
    {
        requireLogin();
        $userId = currentUser()['id'];
        $filters = Collecte::filters($_GET);
        $total = Collecte::count($filters, $userId);
        $paging = paginate($total);
        $collectes = Collecte::search($filters, $paging['limit'], $paging['offset'], $userId);
        $stats = Collecte::stats($userId);
        view('pickups/index', compact('collectes', 'filters', 'total', 'paging', 'stats'));
    }

    public function create(): void
    {
        requireLogin();
        $values = ['date_collecte' => date('Y-m-d H:i:s', strtotime('tomorrow 09:00')), 'adresse' => '', 'type_dechet' => '', 'quantite' => '', 'description' => ''];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            [$values, $errors] = Collecte::clean($_POST, true);
            if (empty($errors)) {
                try {
                    $id = Collecte::create($values, currentUser()['id']);
                    flash('Ta demande n°' . $id . ' est enregistrée. Elle est « En attente » de traitement.');
                    redirect('pickups/show&id=' . $id);
                } catch (Throwable $t) {
                    flashException($t);
                }
            }
        }
        view('pickups/form', compact('values', 'errors'));
    }

    public function show(): void
    {
        requireLogin();
        $c = Collecte::findDetailed((int) ($_GET['id'] ?? 0));
        if ($c === null || (int) $c['id_user'] !== currentUser()['id']) {
            flash('Demande introuvable.', 'error');
            redirect('pickups');
        }
        view('pickups/show', compact('c'));
    }

    public function cancel(): void
    {
        requireLogin();
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            Collecte::cancelByUser($id, currentUser()['id']);
            flash('Ta demande n°' . $id . ' est annulée.');
        } catch (Throwable $t) {
            flashException($t);
        }
        redirect('pickups/show&id=' . $id);
    }
}
