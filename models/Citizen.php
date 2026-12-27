<?php
require_once __DIR__ . '/../config/database.php';

class Citizen
{
    public static function all(string $search = '', int $districtId = 0, string $status = ''): array
    {
        $sql = "SELECT u.id, u.name, u.email, u.points, u.status, u.created_at, d.name AS district,
                       (SELECT COUNT(*) FROM signalement s WHERE s.user_id = u.id) AS reports
                FROM users u LEFT JOIN districts d ON d.id = u.district_id
                WHERE u.role = 'citoyen' AND (u.name LIKE ? OR u.email LIKE ? OR d.name LIKE ?)";
        $args = ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'];
        if ($districtId > 0) {
            $sql .= ' AND u.district_id = ?';
            $args[] = $districtId;
        }
        if (in_array($status, ['actif', 'suspendu'], true)) {
            $sql .= ' AND u.status = ?';
            $args[] = $status;
        }
        $st = db()->prepare($sql . ' ORDER BY u.points DESC, u.name');
        $st->execute($args);
        return $st->fetchAll();
    }

    public static function top(int $limit = 10, int $districtId = 0): array
    {
        $sql = "SELECT u.id, u.name, u.points, d.name AS district
                FROM users u
                LEFT JOIN districts d ON d.id = u.district_id
                WHERE u.role = 'citoyen' AND u.status = 'actif'" . ($districtId > 0 ? ' AND u.district_id = ?' : '')
             . ' ORDER BY u.points DESC, u.name LIMIT ' . max(1, $limit);
        $st = db()->prepare($sql);
        $st->execute($districtId > 0 ? [$districtId] : []);
        return $st->fetchAll();
    }

    public static function find(int $userId): ?array
    {
        $st = db()->prepare("SELECT u.id, u.name, u.email, u.created_at, u.district_id, u.points, u.status, d.name AS district,
                                    (SELECT COUNT(*) FROM signalement s WHERE s.user_id = u.id) AS reports
                             FROM users u
                             LEFT JOIN districts d ON d.id = u.district_id
                             WHERE u.id = ? AND u.role = 'citoyen'");
        $st->execute([$userId]);
        return $st->fetch() ?: null;
    }

    public static function rank(int $userId, bool $inDistrict = false): int
    {
        $sql = "SELECT COUNT(*) + 1 FROM users u
                WHERE u.role = 'citoyen' AND u.status = 'actif' AND u.points > (SELECT points FROM users WHERE id = ?)";
        $args = [$userId];
        if ($inDistrict) {
            $sql .= ' AND u.district_id = (SELECT district_id FROM users WHERE id = ?)';
            $args[] = $userId;
        }
        $st = db()->prepare($sql);
        $st->execute($args);
        return (int) $st->fetchColumn();
    }

    public static function setDistrict(int $userId, ?int $districtId): void
    {
        $st = db()->prepare('UPDATE users SET district_id = ? WHERE id = ?');
        $st->execute([$districtId, $userId]);
    }

    public static function toggleStatus(int $id): ?array
    {
        $st = db()->prepare("UPDATE users SET status = IF(status = 'actif', 'suspendu', 'actif')
                             WHERE id = ? AND role = 'citoyen'");
        $st->execute([$id]);
        $st = db()->prepare("SELECT name, status FROM users WHERE id = ? AND role = 'citoyen'");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
}
