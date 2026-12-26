<?php
require_once __DIR__ . '/../config/database.php';

class Badge
{
    public static function byUser(int $userId): array
    {
        $st = db()->prepare('SELECT b.*, COALESCE(ub.progression, 0) AS progression
                             FROM badges b
                             LEFT JOIN utilisateurs_badges ub ON ub.badge_id = b.id AND ub.utilisateur_id = ?
                             ORDER BY b.id');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public static function refresh(int $userId): void
    {
        $collectes = "FROM collecte WHERE id_user = ? AND statut = 'Terminée'";
        $regles = [
            1 => ['SELECT COUNT(*) FROM scan WHERE user_id = ?', 1],
            2 => ["SELECT COUNT(*) $collectes", 10],
            3 => ["SELECT COALESCE(SUM(quantite), 0) $collectes AND type_dechet = 'Verre'", 5],
            4 => ["SELECT COUNT(*) $collectes AND HOUR(date_collecte) < 10", 5],
            5 => ["SELECT COALESCE(SUM(quantite), 0) $collectes", 50],
            6 => ["SELECT COUNT(*) FROM signalement WHERE user_id = ? AND status = 'Resolved'", 5],
        ];
        foreach ($regles as $badgeId => $regle) {
            $st = db()->prepare($regle[0]);
            $st->execute([$userId]);
            $progression = min(100, (int) ($st->fetchColumn() / $regle[1] * 100));

            $st = db()->prepare('REPLACE INTO utilisateurs_badges (utilisateur_id, badge_id, progression) VALUES (?, ?, ?)');
            $st->execute([$userId, $badgeId, $progression]);
        }
    }
}
