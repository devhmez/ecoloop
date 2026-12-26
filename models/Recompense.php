<?php
require_once __DIR__ . '/../config/database.php';

class Recompense
{
    const ICONES = ['gift', 'leaf', 'droplet', 'recycle', 'star', 'zap', 'bottle', 'glass', 'file', 'award'];
    const TEINTES = ['a' => 'Vert forêt', 'b' => 'Vert lime', 'c' => 'Turquoise'];

    public static function catalogue(string $q, int $categorieId, string $tri): array
    {
        $sql = 'SELECT r.*, c.nom AS categorie
                FROM recompenses r LEFT JOIN categories_recompenses c ON c.id = r.categorie_id
                WHERE r.actif = 1 AND r.nom LIKE ?';
        $params = ['%' . $q . '%'];
        if ($categorieId > 0) {
            $sql .= ' AND r.categorie_id = ?';
            $params[] = $categorieId;
        }
        if ($tri === 'nom') {
            $sql .= ' ORDER BY r.nom';
        } elseif ($tri === 'cout_desc') {
            $sql .= ' ORDER BY r.cout_points DESC';
        } else {
            $sql .= ' ORDER BY r.cout_points';
        }
        $st = db()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function all(): array
    {
        return db()->query("SELECT r.*, c.nom AS categorie,
                                   (SELECT COUNT(*) FROM echanges e WHERE e.recompense_id = r.id AND e.statut <> 'annule') AS nb_echanges
                            FROM recompenses r LEFT JOIN categories_recompenses c ON c.id = r.categorie_id
                            ORDER BY r.id DESC")->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM recompenses WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function categories(): array
    {
        return db()->query('SELECT id, nom FROM categories_recompenses ORDER BY nom')->fetchAll();
    }

    public static function next(int $points): ?array
    {
        $st = db()->prepare('SELECT * FROM recompenses WHERE actif = 1 AND stock > 0 AND cout_points > ? ORDER BY cout_points LIMIT 1');
        $st->execute([$points]);
        return $st->fetch() ?: null;
    }

    public static function create(array $r): void
    {
        $st = db()->prepare('INSERT INTO recompenses (nom, description, cout_points, stock, icone, teinte, categorie_id, actif)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$r['nom'], $r['description'], $r['cout_points'], $r['stock'], $r['icone'], $r['teinte'], $r['categorie_id'], $r['actif']]);
    }

    public static function update(int $id, array $r): void
    {
        $st = db()->prepare('UPDATE recompenses SET nom = ?, description = ?, cout_points = ?, stock = ?, icone = ?, teinte = ?, categorie_id = ?, actif = ?
                             WHERE id = ?');
        $st->execute([$r['nom'], $r['description'], $r['cout_points'], $r['stock'], $r['icone'], $r['teinte'], $r['categorie_id'], $r['actif'], $id]);
    }

    public static function toggle(int $id): void
    {
        $st = db()->prepare('UPDATE recompenses SET actif = 1 - actif WHERE id = ?');
        $st->execute([$id]);
    }

    public static function restock(int $id): void
    {
        $st = db()->prepare('UPDATE recompenses SET stock = stock + 10 WHERE id = ?');
        $st->execute([$id]);
    }

    public static function delete(int $id): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM echanges WHERE recompense_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            return false;
        }
        $st = db()->prepare('DELETE FROM recompenses WHERE id = ?');
        $st->execute([$id]);
        return true;
    }

    public static function validate(array $r): array
    {
        $errors = [];
        if (mb_strlen($r['nom']) < 3 || mb_strlen($r['nom']) > 120) {
            $errors['nom'] = 'Le nom doit contenir entre 3 et 120 caractères.';
        }
        if (mb_strlen($r['description']) > 255) {
            $errors['description'] = '255 caractères maximum.';
        }
        if (!ctype_digit($r['cout_points']) || $r['cout_points'] < 1 || $r['cout_points'] > 100000) {
            $errors['cout_points'] = 'Un nombre entre 1 et 100000.';
        }
        if (!ctype_digit($r['stock']) || $r['stock'] > 100000) {
            $errors['stock'] = 'Un nombre entre 0 et 100000.';
        }
        if (!in_array($r['icone'], self::ICONES)) {
            $errors['icone'] = 'Choisis une icône.';
        }
        if (!isset(self::TEINTES[$r['teinte']])) {
            $errors['teinte'] = 'Choisis une couleur.';
        }
        return $errors;
    }
}
