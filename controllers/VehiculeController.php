<?php
// Contrôleur Vehicule : gestion des véhicules (back office)
require_once __DIR__ . '/../models/Vehicule.php';

class VehiculeController
{
    // BACK : liste avec recherche (matricule, modèle) et filtres (type, statut)
    public function index(): void
    {
        requireAdmin();
        $filters = Vehicule::filters($_GET);
        $vehicules = Vehicule::search($filters);
        $stats = Vehicule::stats();
        view('admin/vehicules/index', compact('vehicules', 'filters', 'stats'));
    }

    // BACK : ajouter (sans id) ou modifier (avec id) un véhicule
    public function form(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $values = ['matricule' => '', 'type_vehicule' => '', 'modele' => '', 'capacite' => '', 'statut' => 'Disponible'];
        $locked = false;   // vrai si le véhicule est en mission : son statut est géré par les collectes
        if ($id > 0) {
            $vehicule = Vehicule::find($id);
            if ($vehicule === null) {
                flash('Véhicule introuvable.', 'error');
                redirect('admin/vehicules');
            }
            $values = array_intersect_key($vehicule, $values);
            $locked = $vehicule['statut'] === 'En mission';
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            if ($locked) {
                $_POST['statut'] = 'En mission';   // un champ désactivé n'est pas envoyé par le navigateur
            }
            [$values, $errors] = Vehicule::clean($_POST, $id ?: null);
            if (empty($errors)) {
                try {
                    if ($id > 0) {
                        flash(Vehicule::update($id, $values));
                    } else {
                        Vehicule::create($values);
                        flash('Véhicule ' . $values['matricule'] . ' ajouté.');
                    }
                    redirect('admin/vehicules');
                } catch (Throwable $t) {
                    flashException($t);
                }
            }
        }
        view('admin/vehicules/form', compact('id', 'values', 'errors', 'locked'));
    }

    // BACK : bascule Disponible <-> Maintenance (POST uniquement)
    public function status(): void
    {
        requireAdmin();
        requirePost();
        try {
            flash(Vehicule::changeStatus((int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? '')));
        } catch (Throwable $t) {
            flashException($t);
        }
        redirect('admin/vehicules');
    }

    // BACK : supprimer un véhicule (refusé si une collecte le référence)
    public function delete(): void
    {
        requireAdmin();
        requirePost();
        try {
            flash(Vehicule::delete((int) ($_POST['id'] ?? 0)));
        } catch (Throwable $t) {
            flashException($t);
        }
        redirect('admin/vehicules');
    }
}
