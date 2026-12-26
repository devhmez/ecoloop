<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Points.php';
require_once __DIR__ . '/Recompense.php';
require_once __DIR__ . '/../helpers/reward.php';

class Echange
{
    const STATUTS = [
        'en_attente' => ['En attente', 'warn'],
        'valide'     => ['Validé', 'info'],
        'remis'      => ['Remis', 'ok'],
        'annule'     => ['Annulé', 'bad'],
    ];

    public static function byUser(int $userId): array
    {
        $st = db()->prepare('SELECT e.*, r.nom AS recompense, r.icone, r.teinte
                             FROM echanges e JOIN recompenses r ON r.id = e.recompense_id
                             WHERE e.utilisateur_id = ? ORDER BY e.date_echange DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public static function all(string $statut = ''): array
    {
        $sql = 'SELECT e.*, u.name AS citoyen, u.email, r.nom AS recompense
                FROM echanges e
                JOIN users u ON u.id = e.utilisateur_id
                JOIN recompenses r ON r.id = e.recompense_id';
        $params = [];
        if ($statut !== '') {
            $sql .= ' WHERE e.statut = ?';
            $params[] = $statut;
        }
        $st = db()->prepare($sql . ' ORDER BY e.date_echange DESC');
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM echanges WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function check(?array $recompense, int $points): string
    {
        if ($recompense === null || $recompense['actif'] == 0) {
            return "Cette récompense n'est plus disponible.";
        }
        if ($recompense['stock'] < 1) {
            return 'Cette récompense est en rupture de stock.';
        }
        if ($points < $recompense['cout_points']) {
            return 'Tu n\'as pas assez de points.';
        }
        return '';
    }

    public static function create(int $userId, array $recompense): string
    {
        $code = 'ECO-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo = db();
        $pdo->beginTransaction();

        $st = $pdo->prepare('INSERT INTO echanges (code, utilisateur_id, recompense_id, points_depenses) VALUES (?, ?, ?, ?)');
        $st->execute([$code, $userId, $recompense['id'], $recompense['cout_points']]);

        $st = $pdo->prepare('UPDATE recompenses SET stock = stock - 1 WHERE id = ?');
        $st->execute([$recompense['id']]);

        Points::add($userId, -$recompense['cout_points'], 'depense', 'Échange : ' . $recompense['nom']);

        $pdo->commit();
        return $code;
    }

    public static function setStatut(int $id, string $statut): void
    {
        $st = db()->prepare('UPDATE echanges SET statut = ? WHERE id = ?');
        $st->execute([$statut, $id]);
    }

    public static function cancel(array $echange): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        self::setStatut($echange['id'], 'annule');

        $st = $pdo->prepare('UPDATE recompenses SET stock = stock + 1 WHERE id = ?');
        $st->execute([$echange['recompense_id']]);

        Points::add($echange['utilisateur_id'], $echange['points_depenses'], 'remboursement', 'Remboursement échange ' . $echange['code']);
        $pdo->commit();
    }

    public static function countPending(): int
    {
        return (int) db()->query("SELECT COUNT(*) FROM echanges WHERE statut = 'en_attente'")->fetchColumn();
    }
}
