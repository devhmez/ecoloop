<?php

require_once __DIR__ . '/../models/Centre.php';

class CentreController
{
    public function index(): void
    {
        $f = $this->filters();
        $f['status'] = 'actif';
        $rows = Centre::search($f);
        $p = Centre::paginate($rows, $f['page'], 6);
        $url = fn(array $over = []): string => $this->url('centres', $f, $over);

        // Données envoyées au JavaScript pour dessiner la carte : TOUS les centres filtrés (pas seulement la page)
        $mapData = [
            'position' => $f['lat'] !== null ? ['lat' => $f['lat'], 'lng' => $f['lng']] : null,
            'rayon'    => $f['rayon'],
            'centres'  => array_map(fn(array $r): array => [
                'id'        => (int) $r['id'],
                'nom'       => $r['nom'],
                'adresse'   => $r['adresse'],
                'ville'     => $r['ville'],
                'horaires'  => $r['horaires'],
                'telephone' => $r['telephone'] ?? '',
                'lat'       => (float) $r['latitude'],
                'lng'       => (float) $r['longitude'],
                'matieres'  => array_column($r['materials'], 'nom'),
                'distance'  => $r['distance'] === null ? null : round($r['distance'], 1),
            ], $rows),
        ];

        view('centres/index', [
            'f' => $f, 'p' => $p, 'url' => $url, 'points' => Centre::POINTS,
            'cities' => Centre::cities(), 'radii' => Centre::RADII, 'mapData' => $mapData,
            'categories' => Category::all(),
        ]);
    }

    public function adminIndex(): void
    {
        requireAdmin();
        $f = $this->filters();
        $rows = Centre::search($f);
        $p = Centre::paginate($rows, $f['page'], 5);
        $url = fn(array $over = []): string => $this->url('admin/centres', $f, $over);
        $exportUrl = $this->url('admin/centres-export', $f, ['page' => null]);
        view('admin/centres', ['f' => $f, 'p' => $p, 'url' => $url, 'exportUrl' => $exportUrl, 'categories' => Category::all()]);
    }

    public function adminForm(): void
    {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $c = ['nom' => '', 'adresse' => '', 'ville' => '', 'horaires' => 'Lun-Sam 08:00-18:00', 'telephone' => '',
              'latitude' => '', 'longitude' => '', 'materials' => [], 'actif' => 1];
        if ($id > 0) {
            $c = Centre::find($id);
            if ($c === null) {
                flash('Centre introuvable.');
                redirect('admin/centres');
            }
        }
        // Liste officielle des types de déchets (table d'Emer)
        $categories = Category::all();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            checkCsrf();
            $connues = array_map('intval', array_column($categories, 'id'));
            $cochees = array_map('intval', array_filter((array) ($_POST['materials'] ?? []), 'is_numeric'));
            $c = [
                'nom'       => trim($_POST['nom'] ?? ''),
                'adresse'   => trim($_POST['adresse'] ?? ''),
                'ville'     => trim($_POST['ville'] ?? ''),
                'horaires'  => trim($_POST['horaires'] ?? ''),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'latitude'  => str_replace(',', '.', trim($_POST['latitude'] ?? '')),
                'longitude' => str_replace(',', '.', trim($_POST['longitude'] ?? '')),
                'materials' => array_values(array_intersect($connues, $cochees)),
                'actif'     => isset($_POST['actif']) ? 1 : 0,
            ];
            $errors = Centre::validate($c, $id ?: null);
            if (empty($errors)) {
                if ($id > 0) {
                    Centre::update($id, $c);
                    flash('Centre modifié.');
                } else {
                    Centre::create($c);
                    flash('Centre ajouté.');
                }
                redirect('admin/centres');
            }
        }
        view('admin/centre-form', compact('c', 'id', 'errors', 'categories'));
    }

    public function adminDelete(): void
    {
        requireAdmin();
        checkCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if (Centre::find($id) === null) {
            flash('Centre introuvable.');
        } else {
            Centre::delete($id);
            flash('Centre supprimé.');
        }
        redirect('admin/centres');
    }

    public function adminExport(): void
    {
        requireAdmin();
        $rows = Centre::search($this->filters());
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="centres-recyclage.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Nom', 'Adresse', 'Ville', 'Matières', 'Horaires', 'Téléphone', 'Statut', 'Latitude', 'Longitude'], ';', '"', '\\');
        foreach ($rows as $r) {
            $matieres = $this->csvSafe(implode(', ', array_column($r['materials'], 'nom')));
            fputcsv($out, [
                $r['id'], $this->csvSafe($r['nom']), $this->csvSafe($r['adresse']), $this->csvSafe($r['ville']), $matieres,
                $this->csvSafe($r['horaires']), $r['telephone'] ?? '', $r['actif'] ? 'Actif' : 'Inactif', $r['latitude'], $r['longitude'],
            ], ';', '"', '\\');
        }
        fclose($out);
        exit;
    }

    private function filters(): array
    {
        $get = fn(string $k): string => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
        $lat = is_numeric($get('lat')) ? (float) $get('lat') : null;
        $lng = is_numeric($get('lng')) ? (float) $get('lng') : null;
        if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
            $lat = $lng = null;
        }
        $sort = in_array($get('sort'), Centre::SORTS, true) ? $get('sort') : ($lat !== null ? 'distance' : 'nom');
        if ($sort === 'distance' && $lat === null) {
            $sort = 'nom';
        }
        // Rayon (km) : valable seulement si on connaît la position et si la valeur est dans la liste autorisée
        $rayon = (int) $get('rayon');
        $rayon = ($lat !== null && in_array($rayon, Centre::RADII, true)) ? $rayon : null;

        return [
            'q'      => mb_substr(trim($get('q')), 0, 80),
            'ville'  => mb_substr(trim($get('ville')), 0, 80),
            'rayon'  => $rayon,
            'cat'    => Category::find((int) $get('cat')) ? (string) (int) $get('cat') : '',
            'status' => in_array($get('status'), ['actif', 'inactif'], true) ? $get('status') : '',
            'sort'   => $sort,
            'dir'    => $get('dir') === 'desc' ? 'desc' : 'asc',
            'page'   => max(1, (int) $get('page')),
            'lat'    => $lat,
            'lng'    => $lng,
        ];
    }

    private function url(string $route, array $f, array $over = []): string
    {
        $keep = array_intersect_key($f, array_flip(['q', 'cat', 'ville', 'rayon', 'status', 'sort', 'dir', 'page', 'lat', 'lng']));
        $params = array_merge(['r' => $route], $keep, $over);
        $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
        if (isset($params['page']) && (int) $params['page'] === 1) {
            unset($params['page']);
        }
        return 'index.php?' . http_build_query($params);
    }

    private function csvSafe(string $v): string
    {
        return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
    }
}
