<?php
require_once __DIR__ . '/../config/database.php';

class Review
{
    const SELECT = 'SELECT a.id, a.note, a.commentaire, a.status, a.created_at, a.district_id,
                           a.user_id, u.name AS author, d.name AS district
                    FROM avis a
                    JOIN users u ON u.id = a.user_id
                    JOIN districts d ON d.id = a.district_id';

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

    public static function byUser(int $userId): array
    {
        $st = db()->prepare(self::SELECT . ' WHERE a.user_id = ? ORDER BY a.created_at DESC, a.id DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public static function findOwned(int $id, int $userId): ?array
    {
        $st = db()->prepare(self::SELECT . ' WHERE a.id = ? AND a.user_id = ?');
        $st->execute([$id, $userId]);
        return $st->fetch() ?: null;
    }

    public static function create(int $userId, int $districtId, int $note, string $comment): void
    {
        $st = db()->prepare('INSERT INTO avis (user_id, district_id, note, commentaire) VALUES (?, ?, ?, ?)');
        $st->execute([$userId, $districtId, $note, $comment]);
    }

    public static function update(int $id, int $note, string $comment): void
    {
        $st = db()->prepare('UPDATE avis SET note = ?, commentaire = ? WHERE id = ?');
        $st->execute([$note, $comment, $id]);
    }

    public static function toggleStatus(int $id): void
    {
        $st = db()->prepare("UPDATE avis SET status = IF(status = 'visible', 'masque', 'visible') WHERE id = ?");
        $st->execute([$id]);
    }

    public static function delete(int $id): void
    {
        $st = db()->prepare('DELETE FROM avis WHERE id = ?');
        $st->execute([$id]);
    }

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
