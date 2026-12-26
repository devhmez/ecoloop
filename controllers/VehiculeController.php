<?php
require_once __DIR__ . '/../models/Vehicule.php';

class VehiculeController
{
    public function index(): void
    {
        requireAdmin();
        $filters = Vehicule::filters($_GET);
        $vehicules = Vehicule::search($filters);
        $stats = Vehicule::stats();
        view('admin/vehicules/index', compact('vehicules', 'filters', 'stats'));
    }

    public function form(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $values = ['matricule' => '', 'type_vehicule' => '', 'modele' => '', 'capacite' => '', 'statut' => 'Disponible'];
        $locked = false;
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
                $_POST['statut'] = 'En mission';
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
