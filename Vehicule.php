<?php
// Modèle Vehicule : toutes les requêtes SQL sur la table vehicules
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/pickup.php';

class Vehicule
{
    // Filtres lus dans l'adresse (?q=...&type=...&statut=...), seulement s'ils sont valides
    public static function filters(array $get): array
    {
        $type = trim($get['type'] ?? '');
        $statut = trim($get['statut'] ?? '');
        return [
            'q'      => trim($get['q'] ?? ''),
            'type'   => in_array($type, TYPES_VEHICULE, true) ? $type : '',
            'statut' => in_array($statut, STATUTS_VEHICULE, true) ? $statut : '',
        ];
    }

    // READ : liste avec recherche (matricule, modèle) et filtres (type, statut)
    // nb_collectes : toutes les collectes liées (bloque la suppression)
    // nb_planifiees : collectes « En attente » ; nb_en_cours : collectes « En cours »
    public static function search(array $f): array
    {
        $where = [];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(v.matricule LIKE :q1 OR v.modele LIKE :q2)';
            $params[':q1'] = $params[':q2'] = likePattern($f['q']);
        }
        if ($f['type'] !== '') {
            $where[] = 'v.type_vehicule = :type';
            $params[':type'] = $f['type'];
        }
        if ($f['statut'] !== '') {
            $where[] = 'v.statut = :statut';
            $params[':statut'] = $f['statut'];
        }
        $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $st = db()->prepare(
            "SELECT v.*,
                (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule) AS nb_collectes,
                (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule AND c.statut = 'En attente') AS nb_planifiees,
                (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule AND c.statut = 'En cours') AS nb_en_cours
               FROM vehicules v $clause ORDER BY v.matricule"
        );
        $st->execute($params);
        return $st->fetchAll();
    }

    // READ : chiffres du tableau de bord
    public static function stats(): array
    {
        $stats = ['total' => 0, 'Disponible' => 0, 'En mission' => 0, 'Maintenance' => 0];
        foreach (db()->query('SELECT statut, COUNT(*) AS n FROM vehicules GROUP BY statut') as $row) {
            $stats[$row['statut']] = (int) $row['n'];
            $stats['total'] += (int) $row['n'];
        }
        return $stats;
    }

    // READ : tous les véhicules (liste d'affectation), les disponibles en premier
    public static function allForAssignment(): array
    {
        return db()->query(
            "SELECT v.*,
                (SELECT COUNT(*) FROM collecte c WHERE c.id_vehicule = v.id_vehicule AND c.statut = 'En attente') AS nb_planifiees
               FROM vehicules v ORDER BY v.statut = 'Disponible' DESC, v.matricule"
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM vehicules WHERE id_vehicule = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function matriculeExists(string $matricule, ?int $ignoreId = null): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM vehicules WHERE matricule = ? AND id_vehicule <> ?');
        $st->execute([$matricule, $ignoreId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    // Contrôle de saisie côté serveur : renvoie [données nettoyées, erreurs par champ]
    public static function clean(array $in, ?int $ignoreId = null): array
    {
        $errors = [];

        $matricule = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) ($in['matricule'] ?? ''))));
        if (!preg_match('/^[\p{L}0-9 \-]{3,20}$/u', $matricule)) {
            $errors['matricule'] = '3 à 20 caractères : lettres, chiffres, espaces ou tirets (ex. 210 TUN 1458).';
        } elseif (self::matriculeExists($matricule, $ignoreId)) {
            $errors['matricule'] = 'Ce matricule existe déjà.';
        }

        $type = trim((string) ($in['type_vehicule'] ?? ''));
        if (!in_array($type, TYPES_VEHICULE, true)) {
            $errors['type_vehicule'] = 'Choisis un type de véhicule dans la liste.';
        }

        $modele = trim((string) ($in['modele'] ?? ''));
        if (mb_strlen($modele) < 2 || mb_strlen($modele) > 100) {
            $errors['modele'] = 'Le modèle doit contenir entre 2 et 100 caractères.';
        }

        $capacite = str_replace(',', '.', trim((string) ($in['capacite'] ?? '')));
        if (!is_numeric($capacite) || (float) $capacite <= 0 || (float) $capacite > 100000) {
            $errors['capacite'] = 'La capacité doit être un nombre entre 0 et 100 000 kg.';
        }

        $statut = trim((string) ($in['statut'] ?? 'Disponible'));
        if (!in_array($statut, STATUTS_VEHICULE, true)) {
            $errors['statut'] = 'Statut invalide.';
        }

        return [[
            'matricule'     => $matricule,
            'type_vehicule' => $type,
            'modele'        => $modele,
            'capacite'      => is_numeric($capacite) ? number_format((float) $capacite, 2, '.', '') : $capacite,
            'statut'        => $statut,
        ], $errors];
    }

    // CREATE : un nouveau véhicule ne peut pas être « En mission » (statut automatique)
    public static function create(array $d): int
    {
        $statut = $d['statut'] === 'Maintenance' ? 'Maintenance' : 'Disponible';
        try {
            $st = db()->prepare('INSERT INTO vehicules (matricule, type_vehicule, modele, capacite, statut) VALUES (?, ?, ?, ?, ?)');
            $st->execute([$d['matricule'], $d['type_vehicule'], $d['modele'], $d['capacite'], $statut]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {   // doublon attrapé par l'index UNIQUE
                throw new RegleMetierException('Le matricule ' . $d['matricule'] . ' existe déjà.');
            }
            throw $ex;
        }
        return (int) db()->lastInsertId();
    }

    // UPDATE : modifie les informations et, si besoin, le statut (dans une seule transaction)
    public static function update(int $id, array $d): string
    {
        return inTransaction(function (PDO $pdo) use ($id, $d) {
            $v = self::lock($pdo, $id);
            if (self::matriculeExists($d['matricule'], $id)) {
                throw new RegleMetierException('Le matricule ' . $d['matricule'] . ' est déjà utilisé par un autre véhicule.');
            }
            $detached = self::applyStatus($pdo, $v, $d['statut']);
            $pdo->prepare('UPDATE vehicules SET matricule = ?, type_vehicule = ?, modele = ?, capacite = ? WHERE id_vehicule = ?')
                ->execute([$d['matricule'], $d['type_vehicule'], $d['modele'], $d['capacite'], $id]);
            $message = 'Véhicule ' . $d['matricule'] . ' mis à jour.';
            if ($detached > 0) {
                $message .= ' ' . $detached . ' collecte(s) planifiée(s) ont été remises sans véhicule.';
            }
            return $message;
        });
    }

    // UPDATE : bascule rapide Disponible <-> Maintenance
    public static function changeStatus(int $id, string $newStatus): string
    {
        return inTransaction(function (PDO $pdo) use ($id, $newStatus) {
            $v = self::lock($pdo, $id);
            $detached = self::applyStatus($pdo, $v, $newStatus);
            $message = 'Le véhicule ' . $v['matricule'] . ' est maintenant « ' . $newStatus . ' ».';
            if ($detached > 0) {
                $message .= ' ' . $detached . ' collecte(s) planifiée(s) ont été remises sans véhicule.';
            }
            return $message;
        });
    }

    // DELETE : seulement si aucune collecte ne référence le véhicule
    public static function delete(int $id): string
    {
        return inTransaction(function (PDO $pdo) use ($id) {
            $v = self::lock($pdo, $id);
            $st = $pdo->prepare('SELECT COUNT(*) FROM collecte WHERE id_vehicule = ?');
            $st->execute([$id]);
            $nb = (int) $st->fetchColumn();
            if ($nb > 0) {
                throw new RegleMetierException('Suppression impossible : ' . $nb . ' collecte(s) référencent le véhicule ' . $v['matricule'] . '.');
            }
            $pdo->prepare('DELETE FROM vehicules WHERE id_vehicule = ?')->execute([$id]);
            return 'Véhicule ' . $v['matricule'] . ' supprimé.';
        });
    }

    // Lit un véhicule en le verrouillant jusqu'à la fin de la transaction
    public static function lock(PDO $pdo, int $id): array
    {
        $st = $pdo->prepare('SELECT * FROM vehicules WHERE id_vehicule = ? FOR UPDATE');
        $st->execute([$id]);
        $v = $st->fetch();
        if (!$v) {
            throw new RegleMetierException('Véhicule introuvable.');
        }
        return $v;
    }

    // Remet le véhicule « Disponible » s'il est « En mission » et n'a plus de collecte « En cours »
    // (ne touche jamais à un véhicule en maintenance)
    public static function releaseIfIdle(PDO $pdo, int $id): void
    {
        $st = $pdo->prepare("SELECT COUNT(*) FROM collecte WHERE id_vehicule = ? AND statut = 'En cours'");
        $st->execute([$id]);
        if ((int) $st->fetchColumn() === 0) {
            $pdo->prepare("UPDATE vehicules SET statut = 'Disponible' WHERE id_vehicule = ? AND statut = 'En mission'")->execute([$id]);
        }
    }

    // Applique un changement de statut manuel (Disponible <-> Maintenance).
    // Retourne le nombre de collectes « En attente » détachées (passage en maintenance).
    private static function applyStatus(PDO $pdo, array $v, string $newStatus): int
    {
        if ($v['statut'] === 'En mission') {
            if ($newStatus !== 'En mission') {
                throw new RegleMetierException('Ce véhicule est en mission : termine ou annule sa collecte en cours avant de changer son statut.');
            }
            return 0;
        }
        if (!in_array($newStatus, ['Disponible', 'Maintenance'], true)) {
            throw new RegleMetierException('Le statut « En mission » est géré automatiquement par les collectes.');
        }
        $detached = 0;
        if ($newStatus === 'Maintenance' && $v['statut'] !== 'Maintenance') {
            // Un véhicule en maintenance ne garde aucune collecte planifiée
            $st = $pdo->prepare("UPDATE collecte SET id_vehicule = NULL WHERE id_vehicule = ? AND statut = 'En attente'");
            $st->execute([$v['id_vehicule']]);
            $detached = $st->rowCount();
        }
        $pdo->prepare('UPDATE vehicules SET statut = ? WHERE id_vehicule = ?')->execute([$newStatus, $v['id_vehicule']]);
        return $detached;
    }
}
