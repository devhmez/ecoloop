<?php
// Modèle Collecte : toutes les requêtes SQL sur la table collecte (et les règles métier liées aux véhicules)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/pickup.php';
require_once __DIR__ . '/Vehicule.php';

class Collecte
{
    private const FROM = 'FROM collecte c LEFT JOIN vehicules v ON v.id_vehicule = c.id_vehicule';

    // Filtres lus dans l'adresse, seulement s'ils sont valides
    public static function filters(array $get): array
    {
        $type = trim($get['type'] ?? '');
        $statut = trim($get['statut'] ?? '');
        $debut = trim($get['date_debut'] ?? '');
        $fin = trim($get['date_fin'] ?? '');
        return [
            'q'          => trim($get['q'] ?? ''),
            'type'       => in_array($type, TYPES_DECHET, true) ? $type : '',
            'statut'     => in_array($statut, STATUTS_COLLECTE, true) ? $statut : '',
            'date_debut' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $debut) ? $debut : '',
            'date_fin'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) ? $fin : '',
        ];
    }

    // Construit la clause WHERE (requête préparée : aucune valeur n'est collée dans le SQL)
    private static function where(array $f, ?int $userId): array
    {
        $where = [];
        $params = [];
        if ($userId !== null) {
            $where[] = 'c.id_user = :user';
            $params[':user'] = $userId;
        }
        if ($f['q'] !== '') {
            $where[] = '(c.adresse LIKE :q1 OR c.type_dechet LIKE :q2 OR c.description LIKE :q3 OR v.matricule LIKE :q4 OR c.id_collecte = :q5)';
            $like = likePattern($f['q']);
            $params[':q1'] = $params[':q2'] = $params[':q3'] = $params[':q4'] = $like;
            $params[':q5'] = ctype_digit($f['q']) ? (int) $f['q'] : 0;
        }
        if ($f['type'] !== '') {
            $where[] = 'c.type_dechet = :type';
            $params[':type'] = $f['type'];
        }
        if ($f['statut'] !== '') {
            $where[] = 'c.statut = :statut';
            $params[':statut'] = $f['statut'];
        }
        if ($f['date_debut'] !== '') {
            $where[] = 'c.date_collecte >= :debut';
            $params[':debut'] = $f['date_debut'] . ' 00:00:00';
        }
        if ($f['date_fin'] !== '') {
            $where[] = 'c.date_collecte <= :fin';
            $params[':fin'] = $f['date_fin'] . ' 23:59:59';
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    // READ : nombre de collectes correspondant aux filtres ($userId : seulement celles d'un citoyen)
    public static function count(array $f, ?int $userId = null): int
    {
        [$clause, $params] = self::where($f, $userId);
        $st = db()->prepare('SELECT COUNT(*) ' . self::FROM . ' ' . $clause);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    // READ : une page de collectes (LIMIT et OFFSET sont des entiers calculés par le serveur)
    public static function search(array $f, int $limit, int $offset, ?int $userId = null): array
    {
        [$clause, $params] = self::where($f, $userId);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        $st = db()->prepare(
            'SELECT c.*, v.matricule ' . self::FROM . " $clause ORDER BY c.date_collecte DESC LIMIT $limit OFFSET $offset"
        );
        $st->execute($params);
        return $st->fetchAll();
    }

    // READ : une collecte avec les informations de son véhicule et l'auteur de la demande
    public static function findDetailed(int $id): ?array
    {
        $st = db()->prepare(
            'SELECT c.*, v.matricule, v.type_vehicule, v.modele, v.capacite, v.statut AS statut_vehicule, u.name AS demandeur
               FROM collecte c
               LEFT JOIN vehicules v ON v.id_vehicule = c.id_vehicule
               LEFT JOIN users u ON u.id = c.id_user
              WHERE c.id_collecte = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM collecte WHERE id_collecte = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    // READ : chiffres du tableau de bord ($userId : seulement les demandes d'un citoyen)
    public static function stats(?int $userId = null): array
    {
        $stats = ['total' => 0, 'En attente' => 0, 'En cours' => 0, 'Terminée' => 0, 'Annulée' => 0];
        $st = db()->prepare('SELECT statut, COUNT(*) AS n FROM collecte WHERE (:user IS NULL OR id_user = :user2) GROUP BY statut');
        $st->execute([':user' => $userId, ':user2' => $userId]);
        foreach ($st->fetchAll() as $row) {
            $stats[$row['statut']] = (int) $row['n'];
            $stats['total'] += (int) $row['n'];
        }
        return $stats;
    }

    // READ : prochaines collectes à traiter (en attente ou en cours)
    public static function upcoming(int $limit = 6): array
    {
        $limit = max(1, $limit);
        return db()->query(
            "SELECT c.*, v.matricule " . self::FROM . " WHERE c.statut IN ('En attente', 'En cours') ORDER BY c.date_collecte ASC LIMIT $limit"
        )->fetchAll();
    }

    // READ : collectes en attente qui n'ont pas encore de véhicule
    public static function unassigned(int $limit = 5): array
    {
        $limit = max(1, $limit);
        return db()->query(
            "SELECT id_collecte, date_collecte, adresse, type_dechet FROM collecte
              WHERE statut = 'En attente' AND id_vehicule IS NULL ORDER BY date_collecte ASC LIMIT $limit"
        )->fetchAll();
    }

    // READ : quantité (kg) des collectes terminées, par type de déchet
    public static function quantitiesByType(): array
    {
        return db()->query(
            "SELECT type_dechet, SUM(quantite) AS total FROM collecte WHERE statut = 'Terminée' GROUP BY type_dechet ORDER BY total DESC"
        )->fetchAll();
    }

    // Contrôle de saisie côté serveur : renvoie [données nettoyées, erreurs par champ]
    // $futureOnly : pour un citoyen, la date demandée ne peut pas être dans le passé
    public static function clean(array $in, bool $futureOnly = false): array
    {
        $errors = [];

        // Accepte le format du champ datetime-local et le format SQL
        $raw = trim((string) ($in['date_collecte'] ?? ''));
        $date = null;
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $d = DateTime::createFromFormat($format, $raw);
            if ($d && $d->format($format) === $raw) {
                $date = $d;
                break;
            }
        }
        if (!$date || (int) $date->format('Y') < 2000 || (int) $date->format('Y') > 2100) {
            $errors['date_collecte'] = 'Choisis une date et une heure valides.';
        } elseif ($futureOnly && $date < new DateTime('now')) {
            $errors['date_collecte'] = 'La date de collecte doit être dans le futur.';
        }

        $adresse = trim((string) ($in['adresse'] ?? ''));
        if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) {
            $errors['adresse'] = 'L\'adresse doit contenir entre 5 et 255 caractères.';
        }

        $type = trim((string) ($in['type_dechet'] ?? ''));
        if (!in_array($type, TYPES_DECHET, true)) {
            $errors['type_dechet'] = 'Choisis un type de déchet dans la liste.';
        }

        $quantite = str_replace(',', '.', trim((string) ($in['quantite'] ?? '')));
        if (!is_numeric($quantite) || (float) $quantite <= 0 || (float) $quantite > 999999) {
            $errors['quantite'] = 'La quantité doit être un nombre supérieur à 0 (en kg).';
        }

        $description = trim((string) ($in['description'] ?? ''));
        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'La description ne peut pas dépasser 2000 caractères.';
        }

        return [[
            'date_collecte' => $date ? $date->format('Y-m-d H:i:s') : $raw,
            'adresse'       => $adresse,
            'type_dechet'   => $type,
            'quantite'      => is_numeric($quantite) ? number_format((float) $quantite, 2, '.', '') : $quantite,
            'description'   => $description,
        ], $errors];
    }

    // CREATE : une nouvelle collecte est toujours « En attente » et sans véhicule
    // $userId : le citoyen qui fait la demande (null si l'administrateur la crée)
    public static function create(array $d, ?int $userId = null): int
    {
        $st = db()->prepare(
            "INSERT INTO collecte (id_vehicule, id_user, date_collecte, adresse, type_dechet, quantite, statut, description)
             VALUES (NULL, ?, ?, ?, ?, ?, 'En attente', ?)"
        );
        $st->execute([$userId, $d['date_collecte'], $d['adresse'], $d['type_dechet'], $d['quantite'], $d['description'] !== '' ? $d['description'] : null]);
        return (int) db()->lastInsertId();
    }

    // UPDATE : modifie les informations (jamais le statut ni le véhicule)
    public static function update(int $id, array $d): void
    {
        inTransaction(function (PDO $pdo) use ($id, $d) {
            $c = self::lock($pdo, $id);
            if (in_array($c['statut'], ['Terminée', 'Annulée'], true)) {
                throw new RegleMetierException('Une collecte terminée ou annulée ne peut plus être modifiée.');
            }
            $pdo->prepare('UPDATE collecte SET date_collecte = ?, adresse = ?, type_dechet = ?, quantite = ?, description = ? WHERE id_collecte = ?')
                ->execute([$d['date_collecte'], $d['adresse'], $d['type_dechet'], $d['quantite'], $d['description'] !== '' ? $d['description'] : null, $id]);
        });
    }

    // DELETE : interdit tant que la collecte est « En cours »
    public static function delete(int $id): void
    {
        inTransaction(function (PDO $pdo) use ($id) {
            $c = self::lock($pdo, $id);
            if ($c['statut'] === 'En cours') {
                throw new RegleMetierException('Une collecte en cours ne peut pas être supprimée : termine-la ou annule-la d\'abord.');
            }
            $pdo->prepare('DELETE FROM collecte WHERE id_collecte = ?')->execute([$id]);
        });
    }

    // Affecte un véhicule (ou le retire si $vehicleId est null) à une collecte « En attente »
    // Un véhicule en maintenance ou déjà en mission est refusé. Retourne le message à afficher.
    public static function assignVehicle(int $id, ?int $vehicleId): string
    {
        return inTransaction(function (PDO $pdo) use ($id, $vehicleId) {
            $c = self::lock($pdo, $id);
            if ($c['statut'] !== 'En attente') {
                throw new RegleMetierException('Le véhicule ne peut être changé que pour une collecte « En attente ».');
            }
            $update = $pdo->prepare('UPDATE collecte SET id_vehicule = ? WHERE id_collecte = ?');

            if ($vehicleId === null) {
                $update->execute([null, $id]);
                return 'Le véhicule a été retiré de la collecte n°' . $id . '.';
            }

            $v = Vehicule::lock($pdo, $vehicleId);
            if ($v['statut'] === 'Maintenance') {
                throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est en maintenance : il ne peut pas être affecté.');
            }
            if ($v['statut'] === 'En mission') {
                throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est déjà en mission : choisis un véhicule disponible.');
            }
            $update->execute([$vehicleId, $id]);

            $message = 'Le véhicule ' . $v['matricule'] . ' a été affecté à la collecte n°' . $id . '.';
            if ((float) $c['quantite'] > (float) $v['capacite']) {
                $message .= ' Attention : la quantité prévue dépasse la capacité du véhicule.';
            }
            return $message;
        });
    }

    // Change le statut d'une collecte et met à jour le véhicule dans la même transaction
    //  - En cours  : un véhicule disponible est obligatoire, il passe « En mission »
    //  - Terminée  : le véhicule redevient « Disponible » s'il n'a plus de collecte en cours
    //  - Annulée   : la collecte est détachée du véhicule, qui est libéré si besoin
    public static function changeStatus(int $id, string $newStatus): string
    {
        return inTransaction(function (PDO $pdo) use ($id, $newStatus) {
            $c = self::lock($pdo, $id);

            if (!in_array($newStatus, TRANSITIONS_COLLECTE[$c['statut']] ?? [], true)) {
                throw new RegleMetierException('Passage impossible de « ' . $c['statut'] . ' » à « ' . $newStatus . ' ».');
            }

            $vehicleId = $c['id_vehicule'] !== null ? (int) $c['id_vehicule'] : null;
            $setStatus = $pdo->prepare('UPDATE collecte SET statut = ? WHERE id_collecte = ?');

            if ($newStatus === 'En cours') {
                if ($vehicleId === null) {
                    throw new RegleMetierException('Affecte d\'abord un véhicule disponible à cette collecte.');
                }
                $v = Vehicule::lock($pdo, $vehicleId);
                if ($v['statut'] === 'Maintenance') {
                    throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est en maintenance : change de véhicule.');
                }
                if ($v['statut'] === 'En mission') {
                    throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est déjà en mission sur une autre collecte.');
                }
                $setStatus->execute(['En cours', $id]);
                $pdo->prepare("UPDATE vehicules SET statut = 'En mission' WHERE id_vehicule = ?")->execute([$vehicleId]);
                return 'Collecte n°' . $id . ' démarrée : le véhicule ' . $v['matricule'] . ' est en mission.';
            }

            if ($newStatus === 'Terminée') {
                $setStatus->execute(['Terminée', $id]);
                if ($vehicleId !== null) {
                    Vehicule::releaseIfIdle($pdo, $vehicleId);   // le lien est gardé pour l'historique
                }
                return 'Collecte n°' . $id . ' terminée.';
            }

            // Annulée : on détache le véhicule puis on le libère s'il n'est plus utilisé
            $pdo->prepare("UPDATE collecte SET statut = 'Annulée', id_vehicule = NULL WHERE id_collecte = ?")->execute([$id]);
            if ($vehicleId !== null && $c['statut'] === 'En cours') {
                Vehicule::releaseIfIdle($pdo, $vehicleId);
            }
            return 'Collecte n°' . $id . ' annulée.';
        });
    }

    // FRONT : un citoyen annule sa propre demande, tant qu'elle est « En attente »
    public static function cancelByUser(int $id, int $userId): void
    {
        inTransaction(function (PDO $pdo) use ($id, $userId) {
            $c = self::lock($pdo, $id);
            if ((int) $c['id_user'] !== $userId) {
                throw new RegleMetierException('Cette demande ne t\'appartient pas.');
            }
            if ($c['statut'] !== 'En attente') {
                throw new RegleMetierException('Seule une demande « En attente » peut être annulée. Contacte l\'administration pour les autres cas.');
            }
            $pdo->prepare("UPDATE collecte SET statut = 'Annulée', id_vehicule = NULL WHERE id_collecte = ?")->execute([$id]);
        });
    }

    // Lit une collecte en la verrouillant jusqu'à la fin de la transaction
    private static function lock(PDO $pdo, int $id): array
    {
        $st = $pdo->prepare('SELECT * FROM collecte WHERE id_collecte = ? FOR UPDATE');
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) {
            throw new RegleMetierException('Collecte introuvable.');
        }
        return $c;
    }
}
