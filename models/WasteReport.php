<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Category.php';
require_once __DIR__ . '/Points.php';
require_once __DIR__ . '/../helpers/report.php';

class WasteReport
{
    const STATUSES    = ['Pending' => 'En attente', 'In review' => 'En examen', 'Assigned' => 'Assigné', 'Resolved' => 'Résolu'];
    const PREFERENCES = ['Collecte sous 48 h', 'Collecte planifiée', 'Bac de dépôt à proximité', 'Collecte spéciale'];

    private const SELECT = 'SELECT r.*, c.nom AS cat_nom, c.couleur AS cat_color, c.icone AS cat_icon, u.name, d.name AS driver_name FROM signalement r JOIN categorie_dechet c ON c.id = r.categorie_id JOIN users u ON u.id = r.user_id LEFT JOIN users d ON d.id = r.driver_id';

    private static function db(): PDO
    {
        return db();
    }

    private static function map(array $r): array
    {
        $t = strtotime($r['created_at']);
        return [
            'id'     => 'R-' . $r['id'],
            'cat'    => $r['cat_nom'],
            'cat_id' => (int)$r['categorie_id'],
            'cat_color' => $r['cat_color'],
            'cat_icon'  => $r['cat_icon'],
            'user_id'   => (int)$r['user_id'],
            'loc'    => $r['location'],
            'lat'    => $r['latitude']  !== null ? (float)$r['latitude']  : null,
            'lng'    => $r['longitude'] !== null ? (float)$r['longitude'] : null,
            'desc'   => $r['description'],
            'pref'   => $r['preference'],
            'status' => $r['status'],
            'date'   => date('Y-m-d', $t) === date('Y-m-d') ? "Aujourd'hui" : date('d/m/Y', $t),
            'by'        => $r['name'],
            'driver'    => $r['driver_name'],
            'driver_id' => $r['driver_id'],
        ];
    }

    private static function coord(string $v): ?float
    {
        return $v === '' ? null : round((float)$v, 6);
    }

    private static function numeric(string $id): int
    {
        return (int)preg_replace('/\D/', '', $id);
    }

    public static function all(): array
    {
        $rows = self::db()->query(self::SELECT . ' ORDER BY r.id DESC')->fetchAll();
        return array_map([self::class, 'map'], $rows);
    }

    public static function mine(): array
    {
        $st = self::db()->prepare(self::SELECT . ' WHERE r.user_id = ? ORDER BY r.id DESC');
        $st->execute([(int)(currentUser()['id'] ?? 0)]);
        return array_map([self::class, 'map'], $st->fetchAll());
    }

    public static function find(string $id): ?array
    {
        $st = self::db()->prepare(self::SELECT . ' WHERE r.id = ?');
        $st->execute([self::numeric($id)]);
        $row = $st->fetch();
        return $row ? self::map($row) : null;
    }

    public static function search(string $q = '', string $status = 'All'): array
    {
        $sql = self::SELECT . " WHERE CONCAT_WS(' ', CONCAT('R-', r.id), r.location, u.name, c.nom) LIKE :q";
        $params = [':q' => '%' . trim($q) . '%'];
        if ($status !== 'All') { $sql .= ' AND r.status = :s'; $params[':s'] = $status; }
        $st = self::db()->prepare($sql . ' ORDER BY r.id DESC');
        $st->execute($params);
        return array_map([self::class, 'map'], $st->fetchAll());
    }

    public static function countBy(string $status): int
    {
        if ($status === 'All') return (int)self::db()->query('SELECT COUNT(*) FROM signalement')->fetchColumn();
        $st = self::db()->prepare('SELECT COUNT(*) FROM signalement WHERE status = ?');
        $st->execute([$status]);
        return (int)$st->fetchColumn();
    }

    public static function forDriver(int $driverId): array
    {
        $st = self::db()->prepare(self::SELECT . " WHERE r.driver_id = ? ORDER BY (r.status = 'Resolved'), r.id DESC");
        $st->execute([$driverId]);
        return array_map([self::class, 'map'], $st->fetchAll());
    }

    public static function validate(array $v): array
    {
        $e = [];
        if (!Category::find((int)$v['cat']))                  $e['cat']  = 'Choisis le type de déchet.';
        if (mb_strlen($v['loc']) < 3 || mb_strlen($v['loc']) > 160)                        $e['loc']  = "Indique un lieu (3 à 160 caractères).";
        if (mb_strlen($v['desc']) < 10)                      $e['desc'] = 'Décris le problème en 10 caractères minimum.';
        if (!in_array($v['pref'], self::PREFERENCES, true))  $e['pref'] = 'Choisis une préférence de collecte.';
        if ($v['lat'] !== '' || $v['lng'] !== '') {
            if (!is_numeric($v['lat']) || !is_numeric($v['lng']) || abs((float)$v['lat']) > 90 || abs((float)$v['lng']) > 180)
                $e['loc'] = 'Position invalide. Clique à nouveau sur la carte.';
        }
        return $e;
    }

    public static function create(array $v): array
    {
        $st = self::db()->prepare(
            'INSERT INTO signalement (user_id, categorie_id, location, latitude, longitude, description, preference) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([(int)(currentUser()['id'] ?? 0), (int)$v['cat'], $v['loc'], self::coord($v['lat']), self::coord($v['lng']), $v['desc'], $v['pref']]);
        return self::find((string)self::db()->lastInsertId());
    }

    public static function setStatus(string $id, string $status): bool
    {
        $report = self::find($id);
        if ($report === null || !isset(self::STATUSES[$status])) {
            return false;
        }
        $st = db()->prepare('UPDATE signalement SET status = ? WHERE id = ?');
        $st->execute([$status, self::numeric($id)]);

        $description = 'Signalement ' . $report['id'] . ' résolu';
        if ($status === 'Resolved' && !Points::exists($report['user_id'], $description)) {
            Points::add($report['user_id'], Points::SIGNALEMENT, 'gain', $description);
        }
        return true;
    }

    public static function assign(string $id, int $driverId): bool
    {
        $st = self::db()->prepare("UPDATE signalement SET driver_id = ?, status = 'Assigned' WHERE id = ?");
        return $st->execute([$driverId, self::numeric($id)]);
    }

    public static function markDone(string $id, int $driverId): bool
    {
        $r = self::find($id);
        if (!$r || (int) $r['driver_id'] !== $driverId || $r['status'] !== 'Assigned') return false;
        return self::setStatus($id, 'Resolved');
    }

    public static function updateOwn(string $id, array $v): bool
    {
        $st = self::db()->prepare("UPDATE signalement SET categorie_id = ?, location = ?, latitude = ?, longitude = ?, description = ?, preference = ? WHERE id = ? AND user_id = ? AND status = 'Pending'");
        $st->execute([(int)$v['cat'], $v['loc'], self::coord($v['lat']), self::coord($v['lng']), $v['desc'], $v['pref'], self::numeric($id), (int)(currentUser()['id'] ?? 0)]);
        return $st->rowCount() > 0;
    }

    public static function deleteOwn(string $id): bool
    {
        $st = self::db()->prepare("DELETE FROM signalement WHERE id = ? AND user_id = ? AND status = 'Pending'");
        $st->execute([self::numeric($id), (int)(currentUser()['id'] ?? 0)]);
        return $st->rowCount() > 0;
    }

    public static function delete(string $id): bool
    {
        $st = self::db()->prepare('DELETE FROM signalement WHERE id = ?');
        $st->execute([self::numeric($id)]);
        return $st->rowCount() > 0;
    }
}
