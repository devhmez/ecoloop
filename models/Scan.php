<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Points.php';

class Scan
{
    public static function create(int $userId, array $materiau, string $objet, int $confiance): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->prepare('INSERT INTO scan (user_id, materiau_id, objet, confiance, points) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$userId, $materiau['id'], $objet, $confiance, $materiau['points']]);
        Points::add($userId, (int) $materiau['points'], 'gain', 'Scan : ' . $objet);
        $pdo->commit();
    }

    public static function byUser(int $userId): array
    {
        $st = db()->prepare('SELECT s.*, m.nom AS materiau, m.couleur, m.poubelle
                             FROM scan s JOIN materiau m ON m.id = s.materiau_id
                             WHERE s.user_id = ? ORDER BY s.created_at DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public static function all(int $materiauId = 0): array
    {
        $sql = 'SELECT s.*, u.name AS citoyen, m.nom AS materiau, m.couleur
                FROM scan s
                JOIN users u ON u.id = s.user_id
                JOIN materiau m ON m.id = s.materiau_id';
        $params = [];
        if ($materiauId > 0) {
            $sql .= ' WHERE s.materiau_id = ?';
            $params[] = $materiauId;
        }
        $st = db()->prepare($sql . ' ORDER BY s.created_at DESC');
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT s.*, u.name AS citoyen
                             FROM scan s JOIN users u ON u.id = s.user_id
                             WHERE s.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function update(array $scan, array $materiau, string $objet): void
    {
        $difference = (int) $materiau['points'] - (int) $scan['points'];
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->prepare('UPDATE scan SET materiau_id = ?, objet = ?, points = ? WHERE id = ?');
        $st->execute([$materiau['id'], $objet, $materiau['points'], $scan['id']]);
        if ($difference !== 0) {
            Points::add((int) $scan['user_id'], $difference, 'correction', 'Scan corrigé : ' . $objet);
        }
        $pdo->commit();
    }

    public static function delete(int $id): void
    {
        $pdo = db();
        $st = $pdo->prepare('SELECT user_id, objet, points FROM scan WHERE id = ?');
        $st->execute([$id]);
        $scan = $st->fetch();
        if (!$scan) {
            return;
        }
        $pdo->beginTransaction();
        Points::add((int) $scan['user_id'], -(int) $scan['points'], 'correction', 'Scan supprimé : ' . $scan['objet']);
        $st = $pdo->prepare('DELETE FROM scan WHERE id = ?');
        $st->execute([$id]);
        $pdo->commit();
    }
}
