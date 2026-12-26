<?php
// Modèle Citizen : vue "citoyens" de la table users (rôle = 'citoyen'), avec quartier et statut
require_once __DIR__ . '/../config/database.php';

class Citizen
{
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
