<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Category.php';
// Model: waste reports (MySQL through PDO), linked to users and drivers
class WasteReport
{
    const STATUSES    = ['Pending', 'In review', 'Assigned', 'Resolved'];
    const PREFERENCES = ['Pickup within 48h', 'Scheduled pickup', 'Drop-off bin nearby', 'Special pickup'];

    private const SELECT = 'SELECT r.*, c.nom AS cat_nom, c.couleur AS cat_color, c.icone AS cat_icon, u.name, d.name AS driver_name FROM signalement r JOIN categorie_dechet c ON c.id = r.categorie_id JOIN users u ON u.id = r.user_id LEFT JOIN users d ON d.id = r.driver_id';

    private static function db(): PDO
    {
        return db();   // connexion PDO de l'équipe (config/database.php)
    }

    // Convert a database row to the array the views use
    private static function map(array $r): array
    {
        $t = strtotime($r['created_at']);
        return [
            'id'     => 'R-' . $r['id'],
            'cat'    => $r['cat_nom'],          // nom de la catégorie (jointure)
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
            'date'   => date('Y-m-d', $t) === date('Y-m-d') ? 'Today' : date('j M', $t),
            'by'        => $r['name'],
            'driver'    => $r['driver_name'],
            'driver_id' => $r['driver_id'],
        ];
    }

    // Coordonnée : chaîne vide -> NULL, sinon nombre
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

    // Reports of the logged-in user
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
        $sql = self::SELECT . " WHERE CONCAT('R-', r.id, r.location, u.name, c.nom) LIKE :q";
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

    // Reports assigned to a driver (unfinished first)
    public static function forDriver(int $driverId): array
    {
        $st = self::db()->prepare(self::SELECT . " WHERE r.driver_id = ? ORDER BY (r.status = 'Resolved'), r.id DESC");
        $st->execute([$driverId]);
        return array_map([self::class, 'map'], $st->fetchAll());
    }

    public static function validate(array $v): array
    {
        $e = [];
        if (!Category::find((int)$v['cat']))                  $e['cat']  = 'Pick the type of waste.';
        if (mb_strlen($v['loc']) < 3)                        $e['loc']  = 'Type a location of at least 3 characters.';
        if (mb_strlen($v['desc']) < 10)                      $e['desc'] = 'Describe the problem in at least 10 characters.';
        if (!in_array($v['pref'], self::PREFERENCES, true))  $e['pref'] = 'Choose a collection preference.';
        // Position sur la carte : facultative, mais si elle est envoyée elle doit être valide
        if ($v['lat'] !== '' || $v['lng'] !== '') {
            if (!is_numeric($v['lat']) || !is_numeric($v['lng']) || abs((float)$v['lat']) > 90 || abs((float)$v['lng']) > 180)
                $e['loc'] = 'Invalid map position. Click on the map again.';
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
        if (!in_array($status, self::STATUSES, true) || !self::find($id)) return false;
        $st = self::db()->prepare('UPDATE signalement SET status = ? WHERE id = ?');
        return $st->execute([$status, self::numeric($id)]);
    }

    public static function assign(string $id, int $driverId): bool
    {
        $st = self::db()->prepare("UPDATE signalement SET driver_id = ?, status = 'Assigned' WHERE id = ?");
        return $st->execute([$driverId, self::numeric($id)]);
    }

    // A driver can only close the reports assigned to them
    public static function markDone(string $id, int $driverId): bool
    {
        $st = self::db()->prepare("UPDATE signalement SET status = 'Resolved' WHERE id = ? AND driver_id = ?");
        $st->execute([self::numeric($id), $driverId]);
        return $st->rowCount() > 0;
    }

    // UPDATE par le citoyen : seulement son propre signalement, tant qu'il est "Pending"
    public static function updateOwn(string $id, array $v): bool
    {
        $st = self::db()->prepare("UPDATE signalement SET categorie_id = ?, location = ?, latitude = ?, longitude = ?, description = ?, preference = ? WHERE id = ? AND user_id = ? AND status = 'Pending'");
        $st->execute([(int)$v['cat'], $v['loc'], self::coord($v['lat']), self::coord($v['lng']), $v['desc'], $v['pref'], self::numeric($id), (int)(currentUser()['id'] ?? 0)]);
        return $st->rowCount() > 0;
    }

    // DELETE par le citoyen : seulement son propre signalement "Pending"
    public static function deleteOwn(string $id): bool
    {
        $st = self::db()->prepare("DELETE FROM signalement WHERE id = ? AND user_id = ? AND status = 'Pending'");
        $st->execute([self::numeric($id), (int)(currentUser()['id'] ?? 0)]);
        return $st->rowCount() > 0;
    }

    // DELETE par l'administrateur
    public static function delete(string $id): bool
    {
        $st = self::db()->prepare('DELETE FROM signalement WHERE id = ?');
        $st->execute([self::numeric($id)]);
        return $st->rowCount() > 0;
    }
}