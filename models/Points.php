<?php
require_once __DIR__ . '/../config/database.php';

class Points
{
    const SIGNALEMENT = 25;
    const COLLECTE = 60;

    public static function add(int $userId, int $points, string $type, string $description): void
    {
        $st = db()->prepare('UPDATE users SET points = GREATEST(points + ?, 0) WHERE id = ?');
        $st->execute([$points, $userId]);

        $st = db()->prepare('INSERT INTO historique_points (utilisateur_id, type, points, description) VALUES (?, ?, ?, ?)');
        $st->execute([$userId, $type, $points, $description]);
    }

    public static function exists(int $userId, string $description): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM historique_points WHERE utilisateur_id = ? AND description = ?');
        $st->execute([$userId, $description]);
        return $st->fetchColumn() > 0;
    }

    public static function history(int $userId): array
    {
        $st = db()->prepare('SELECT * FROM historique_points WHERE utilisateur_id = ? ORDER BY date_operation DESC, id DESC LIMIT 20');
        $st->execute([$userId]);
        return $st->fetchAll();
    }
}
