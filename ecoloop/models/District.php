<?php
require_once __DIR__ . '/../config/database.php';

class District
{
    const DAYS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    public static function all(): array
    {
        return db()->query('SELECT id, name FROM districts ORDER BY name')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT id, name, collection_day, recycling_rate FROM districts WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function exists(int $id): bool
    {
        return self::find($id) !== null;
    }

    public static function withStats(int $id = 0): array
    {
        $sql = "SELECT d.id, d.name, d.collection_day, d.recycling_rate,
                       COUNT(c.id) AS citizens,
                       COALESCE(SUM(c.points), 0) AS points,
                       COALESCE(SUM(c.reports), 0) AS reports,
                       (SELECT AVG(a.note) FROM avis a WHERE a.district_id = d.id AND a.status = 'visible') AS avg_note
                FROM districts d
                LEFT JOIN citoyens c ON c.district_id = d.id"
             . ($id > 0 ? ' WHERE d.id = ?' : '')
             . ' GROUP BY d.id, d.name, d.collection_day, d.recycling_rate ORDER BY d.name';
        $st = db()->prepare($sql);
        $st->execute($id > 0 ? [$id] : []);
        return $st->fetchAll();
    }

    public static function create(string $name, string $day, int $rate): void
    {
        $st = db()->prepare('INSERT INTO districts (name, collection_day, recycling_rate) VALUES (?, ?, ?)');
        $st->execute([$name, $day, $rate]);
    }

    public static function update(int $id, string $name, string $day, int $rate): void
    {
        $st = db()->prepare('UPDATE districts SET name = ?, collection_day = ?, recycling_rate = ? WHERE id = ?');
        $st->execute([$name, $day, $rate, $id]);
    }

    public static function delete(int $id): void
    {
        $st = db()->prepare('DELETE FROM districts WHERE id = ?');
        $st->execute([$id]);
    }

    public static function validate(string $name, string $day, string $rate, ?int $ignoreId = null): array
    {
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        } else {
            $st = db()->prepare('SELECT id FROM districts WHERE name = ?');
            $st->execute([$name]);
            $other = $st->fetchColumn();
            if ($other !== false && (int) $other !== $ignoreId) {
                $errors['name'] = 'Ce quartier existe déjà.';
            }
        }
        if (!in_array($day, self::DAYS, true)) {
            $errors['collection_day'] = 'Jour de collecte invalide.';
        }
        if (!preg_match('/^\d+$/', $rate) || (int) $rate > 100) {
            $errors['recycling_rate'] = 'Un nombre entier entre 0 et 100.';
        }
        return $errors;
    }
}