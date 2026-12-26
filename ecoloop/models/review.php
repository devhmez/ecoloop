<?php
// Modèle Review : table avis (un citoyen note la collecte de son quartier)
require_once __DIR__ . '/../config/database.php';

class Review
{
    // Partie commune des lectures : avis -> citoyens -> users (nom de l'auteur) et avis -> districts (quartier)
    const SELECT = 'SELECT a.id, a.note, a.commentaire, a.status, a.created_at, a.district_id,
                           c.user_id, u.name AS author, d.name AS district
                    FROM avis a
                    JOIN citoyens c ON c.id = a.citoyen_id
                    JOIN users u ON u.id = c.user_id
                    JOIN districts d ON d.id = a.district_id';

    // READ (back office) : tous les avis, avec filtre par quartier et par statut
    public static function all(int $districtId = 0, string $status = ''): array
    {
        $sql = self::SELECT . ' WHERE 1 = 1';
        $args = [];
        if ($districtId > 0) {
            $sql .= ' AND a.district_id = ?';
            $args[] = $districtId;
        }
        if (in_array($status, ['visible', 'masque'], true)) {
            $sql .= ' AND a.status = ?';
            $args[] = $status;
        }
        $st = db()->prepare($sql . ' ORDER BY a.created_at DESC, a.id DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    // READ (front office) : les avis d'un citoyen, grâce à l'id de son compte
    public static function byUser(int $userId): array
    {
        $st = db()->prepare(self::SELECT . ' WHERE c.user_id = ? ORDER BY a.created_at DESC, a.id DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    // READ : un avis, seulement s'il appartient à ce citoyen (sinon null)
    public static function findOwned(int $id, int $userId): ?array
    {
        $st = db()->prepare(self::SELECT . ' WHERE a.id = ? AND c.user_id = ?');
        $st->execute([$id, $userId]);
        return $st->fetch() ?: null;
    }

    // CREATE : citoyen_id est retrouvé à partir du compte connecté
    public static function create(int $userId, int $districtId, int $note, string $comment): void
    {
        $st = db()->prepare('INSERT INTO avis (citoyen_id, district_id, note, commentaire)
                             SELECT id, ?, ?, ? FROM citoyens WHERE user_id = ?');
        $st->execute([$districtId, $note, $comment, $userId]);
    }

    // UPDATE : l'auteur modifie sa note et son commentaire
    public static function update(int $id, int $note, string $comment): void
    {
        $st = db()->prepare('UPDATE avis SET note = ?, commentaire = ? WHERE id = ?');
        $st->execute([$note, $comment, $id]);
    }

    // UPDATE : l'admin masque ou réaffiche un avis
    public static function toggleStatus(int $id): void
    {
        $st = db()->prepare("UPDATE avis SET status = IF(status = 'visible', 'masque', 'visible') WHERE id = ?");
        $st->execute([$id]);
    }

    // DELETE
    public static function delete(int $id): void
    {
        $st = db()->prepare('DELETE FROM avis WHERE id = ?');
        $st->execute([$id]);
    }

    // Contrôle de saisie côté serveur
    public static function validate(string $note, string $comment): array
    {
        $errors = [];
        if (!preg_match('/^[1-5]$/', $note)) {
            $errors['note'] = 'Choisis une note entre 1 et 5.';
        }
        if (mb_strlen($comment) < 10 || mb_strlen($comment) > 500) {
            $errors['commentaire'] = 'Le commentaire doit contenir entre 10 et 500 caractères.';
        }
        return $errors;
    }
}