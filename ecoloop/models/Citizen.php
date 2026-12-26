<?php
// Modèle Citizen : vue "citoyens" de la table users (rôle = 'citoyen'), avec quartier et statut
require_once __DIR__ . '/../config/database.php';

class Citizen
{
        // READ : position d'un citoyen dans le classement (toute la ville, ou son quartier)
    public static function rank(int $userId, bool $inDistrict = false): int
    {
        $sql = "SELECT COUNT(*) + 1 FROM citoyens c
                WHERE c.status = 'actif' AND c.points > (SELECT points FROM citoyens WHERE user_id = ?)";
        $args = [$userId];
        if ($inDistrict) {
            $sql .= ' AND c.district_id = (SELECT district_id FROM citoyens WHERE user_id = ?)';
            $args[] = $userId;
        }
        $st = db()->prepare($sql);
        $st->execute($args);
        return (int) $st->fetchColumn();
    }

    // UPDATE : le citoyen choisit son quartier (front office)
    public static function setDistrict(int $userId, ?int $districtId): void
    {
        $st = db()->prepare('UPDATE citoyens SET district_id = ? WHERE user_id = ?');
        $st->execute([$districtId, $userId]);
    }
        // READ : un citoyen grâce à l'id de son compte (null si le compte n'est pas citoyen)
    public static function find(int $userId): ?array
    {
        $st = db()->prepare('SELECT u.id, u.name, u.email, u.created_at, c.district_id, c.points, c.reports, c.status, d.name AS district
                             FROM citoyens c
                             JOIN users u ON u.id = c.user_id
                             LEFT JOIN districts d ON d.id = c.district_id
                             WHERE c.user_id = ?');
        $st->execute([$userId]);
        return $st->fetch() ?: null;
    }   
    // READ : citoyens filtrés par nom/email/quartier (texte), id de quartier et statut
    public static function all(string $search = '', int $districtId = 0, string $status = ''): array
    {
        $sql = "SELECT u.id, u.name, u.email, u.points, u.reports, u.status, u.created_at, d.name AS district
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
        $sql = "SELECT u.id, u.name, c.points, d.name AS district
                FROM citoyens c
                JOIN users u ON u.id = c.user_id
                LEFT JOIN districts d ON d.id = c.district_id
                WHERE c.status = 'actif'" . ($districtId > 0 ? ' AND c.district_id = ?' : '')
             . ' ORDER BY c.points DESC, u.name LIMIT ' . max(1, $limit);
        $st = db()->prepare($sql);
        $st->execute($districtId > 0 ? [$districtId] : []);
        return $st->fetchAll();
    }

    // UPDATE : suspend ou réactive un citoyen (les admins ne sont jamais concernés). Renvoie le nouveau statut.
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
