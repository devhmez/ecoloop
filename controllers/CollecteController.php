<?php
// Contrôleur Collecte : gestion des collectes (back office)
require_once __DIR__ . '/../models/Collecte.php';
require_once __DIR__ . '/../models/Vehicule.php';

class CollecteController
{
    // BACK : liste avec recherche et filtres (date, type de déchet, statut)
    public function index(): void
    {
        requireAdmin();
        $filters = Collecte::filters($_GET);
        $total = Collecte::count($filters);
        $paging = paginate($total);
        $collectes = Collecte::search($filters, $paging['limit'], $paging['offset']);
        view('admin/collectes/index', compact('collectes', 'filters', 'total', 'paging'));
    }

    // BACK : détails d'une collecte et actions possibles
    public function show(): void
    {
        requireAdmin();
        $c = Collecte::findDetailed((int) ($_GET['id'] ?? 0));
        if ($c === null) {
            flash('Collecte introuvable.', 'error');
            redirect('admin/collectes');
        }
        view('admin/collectes/show', compact('c'));
    }

    // BACK : ajouter (sans id) ou modifier (avec id) une collecte
    public function form(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $values = ['date_collecte' => date('Y-m-d H:i:s', strtotime('tomorrow 09:00')), 'adresse' => '', 'type_dechet' => '', 'quantite' => '', 'description' => ''];
        if ($id > 0) {
            $collecte = Collecte::find($id);
            if ($collecte === null) {
                flash('Collecte introuvable.', 'error');
                redirect('admin/collectes');
            }
            if (in_array($collecte['statut'], ['Terminée', 'Annulée'], true)) {
                flash('Une collecte terminée ou annulée ne peut plus être modifiée.', 'warn');
                redirect('admin/collectes/show&id=' . $id);
            }
            $values = array_intersect_key($collecte, $values);
            $values['description'] = (string) $values['description'];
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            [$values, $errors] = Collecte::clean($_POST);
            if (empty($errors)) {
                try {
                    if ($id > 0) {
                        Collecte::update($id, $values);
                        flash('Collecte n°' . $id . ' modifiée.');
                    } else {
                        $id = Collecte::create($values);   // « En attente », sans véhicule
                        flash('Collecte n°' . $id . ' créée. Tu peux maintenant lui affecter un véhicule.');
                    }
                    redirect('admin/collectes/show&id=' . $id);
                } catch (Throwable $t) {
                    flashException($t);
                }
            }
        }
        view('admin/collectes/form', compact('id', 'values', 'errors'));
    }

    // BACK : choisir le véhicule d'une collecte « En attente »
    public function assign(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $c = $id > 0 ? Collecte::find($id) : null;
        if ($c === null) {
            flash('Collecte introuvable.', 'error');
            redirect('admin/collectes');
        }
        if ($c['statut'] !== 'En attente') {
            flash('Le véhicule ne peut être changé que pour une collecte « En attente ».', 'warn');
            redirect('admin/collectes/show&id=' . $id);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $choice = trim((string) ($_POST['id_vehicule'] ?? ''));
            try {
                if ($choice !== '' && !ctype_digit($choice)) {
                    throw new RegleMetierException('Véhicule invalide.');
                }
                flash(Collecte::assignVehicle($id, $choice === '' ? null : (int) $choice));
                redirect('admin/collectes/show&id=' . $id);
            } catch (Throwable $t) {
                flashException($t);
                redirect('admin/collectes/assign&id=' . $id);
            }
        }
        $vehicules = Vehicule::allForAssignment();
        view('admin/collectes/assign', compact('c', 'vehicules'));
    }

    // BACK : changer le statut (POST uniquement)
    public function status(): void
    {
        requireAdmin();
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = (string) ($_POST['statut'] ?? '');
        try {
            if (!in_array($newStatus, STATUTS_COLLECTE, true)) {
                throw new RegleMetierException('Statut invalide.');
            }
            flash(Collecte::changeStatus($id, $newStatus));
        } catch (Throwable $t) {
            flashException($t);
        }
        redirect('admin/collectes/show&id=' . $id);
    }

    // BACK : supprimer une collecte (POST uniquement)
    public function delete(): void
    {
        requireAdmin();
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            Collecte::delete($id);
            flash('Collecte n°' . $id . ' supprimée.');
        } catch (Throwable $t) {
            flashException($t);
        }
        redirect('admin/collectes');
    }
}
