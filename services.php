<?php
/**
 * Logique métier : collectes, véhicules, et leurs statuts.
 * Toute opération qui modifie plusieurs lignes est exécutée dans une transaction,
 * avec verrouillage des lignes concernées (SELECT ... FOR UPDATE).
 *
 * Convention : « collecte active d'un véhicule » = collecte au statut « En cours ».
 * Un véhicule « Disponible » peut être planifié sur plusieurs collectes « En attente »,
 * mais il ne peut exécuter qu'une collecte « En cours » à la fois (règle 6).
 */

// ---------------------------------------------------------------
//  Outils transactionnels
// ---------------------------------------------------------------

/** Exécute $action dans une transaction : commit si OK, rollback si exception. */
function en_transaction(PDO $pdo, callable $action)
{
    $pdo->beginTransaction();
    try {
        $resultat = $action($pdo);
        $pdo->commit();
        return $resultat;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

function verrouiller_collecte(PDO $pdo, int $id): array
{
    $st = $pdo->prepare('SELECT * FROM collecte WHERE id_collecte = :id FOR UPDATE');
    $st->execute([':id' => $id]);
    $ligne = $st->fetch();
    if (!$ligne) {
        throw new RegleMetierException('Collecte introuvable.');
    }
    return $ligne;
}

function verrouiller_vehicule(PDO $pdo, int $id): array
{
    $st = $pdo->prepare('SELECT * FROM vehicules WHERE id_vehicule = :id FOR UPDATE');
    $st->execute([':id' => $id]);
    $ligne = $st->fetch();
    if (!$ligne) {
        throw new RegleMetierException('Véhicule introuvable.');
    }
    return $ligne;
}

// ---------------------------------------------------------------
//  Lectures simples
// ---------------------------------------------------------------

function collecte_trouver(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM collecte WHERE id_collecte = :id');
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

function vehicule_trouver(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM vehicules WHERE id_vehicule = :id');
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

function matricule_existe(PDO $pdo, string $matricule, ?int $sauf_id = null): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM vehicules WHERE matricule = :m AND id_vehicule <> :id');
    $st->execute([':m' => $matricule, ':id' => $sauf_id ?? 0]);
    return (int) $st->fetchColumn() > 0;
}

// ---------------------------------------------------------------
//  Collectes
// ---------------------------------------------------------------

/** Règle 1 : une nouvelle collecte est « En attente » et sans véhicule. */
function collecte_creer(PDO $pdo, array $d): int
{
    $st = $pdo->prepare(
        "INSERT INTO collecte (id_vehicule, date_collecte, adresse, type_dechet, quantite, statut, description)
         VALUES (NULL, :date, :adresse, :type, :quantite, 'En attente', :description)"
    );
    $st->execute([
        ':date'        => $d['date_collecte'],
        ':adresse'     => $d['adresse'],
        ':type'        => $d['type_dechet'],
        ':quantite'    => $d['quantite'],
        ':description' => $d['description'] !== '' ? $d['description'] : null,
    ]);
    return (int) $pdo->lastInsertId();
}

/** Modifie les informations d'une collecte (jamais le statut ni le véhicule). */
function collecte_modifier(PDO $pdo, int $id, array $d): void
{
    en_transaction($pdo, function (PDO $pdo) use ($id, $d) {
        $c = verrouiller_collecte($pdo, $id);
        if (in_array($c['statut'], ['Terminee', 'Annulee'], true)) {
            throw new RegleMetierException('Une collecte terminée ou annulée ne peut plus être modifiée.');
        }
        $st = $pdo->prepare(
            'UPDATE collecte
                SET date_collecte = :date, adresse = :adresse, type_dechet = :type,
                    quantite = :quantite, description = :description
              WHERE id_collecte = :id'
        );
        $st->execute([
            ':date'        => $d['date_collecte'],
            ':adresse'     => $d['adresse'],
            ':type'        => $d['type_dechet'],
            ':quantite'    => $d['quantite'],
            ':description' => $d['description'] !== '' ? $d['description'] : null,
            ':id'          => $id,
        ]);
    });
}

/** Supprime une collecte (interdit tant qu'elle est « En cours »). */
function collecte_supprimer(PDO $pdo, int $id): void
{
    en_transaction($pdo, function (PDO $pdo) use ($id) {
        $c = verrouiller_collecte($pdo, $id);
        if ($c['statut'] === 'En cours') {
            throw new RegleMetierException('Une collecte en cours ne peut pas être supprimée : terminez-la ou annulez-la d\'abord.');
        }
        $pdo->prepare('DELETE FROM collecte WHERE id_collecte = :id')->execute([':id' => $id]);
    });
}

/**
 * Affecte (ou retire, si $id_vehicule est null) un véhicule à une collecte « En attente ».
 * Règles 5 et 6 : refus si le véhicule est en maintenance ou en mission.
 * Retourne le message à afficher.
 */
function collecte_affecter_vehicule(PDO $pdo, int $id_collecte, ?int $id_vehicule): string
{
    return en_transaction($pdo, function (PDO $pdo) use ($id_collecte, $id_vehicule) {
        $c = verrouiller_collecte($pdo, $id_collecte);
        if ($c['statut'] !== 'En attente') {
            throw new RegleMetierException('Le véhicule ne peut être changé que pour une collecte « En attente ».');
        }

        $maj = $pdo->prepare('UPDATE collecte SET id_vehicule = :v WHERE id_collecte = :id');

        if ($id_vehicule === null) {
            $maj->execute([':v' => null, ':id' => $id_collecte]);
            return 'Le véhicule a été retiré de la collecte n°' . $id_collecte . '.';
        }

        $v = verrouiller_vehicule($pdo, $id_vehicule);
        if ($v['statut'] === 'Maintenance') {
            throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est en maintenance : il ne peut pas être affecté.');
        }
        if ($v['statut'] === 'En mission') {
            throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est déjà en mission : choisissez un véhicule disponible.');
        }

        $maj->execute([':v' => $id_vehicule, ':id' => $id_collecte]);

        $message = 'Le véhicule ' . $v['matricule'] . ' a été affecté à la collecte n°' . $id_collecte . '.';
        if ((float) $c['quantite'] > (float) $v['capacite']) {
            $message .= ' Attention : la quantité prévue dépasse la capacité du véhicule.';
        }
        return $message;
    });
}

/**
 * Remet un véhicule « Disponible » s'il est « En mission » et n'a plus de collecte « En cours » (règles 4 et 7).
 * Ne touche jamais à un véhicule en maintenance.
 */
function liberer_vehicule_si_inactif(PDO $pdo, int $id_vehicule): void
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM collecte WHERE id_vehicule = :v AND statut = 'En cours'");
    $st->execute([':v' => $id_vehicule]);
    if ((int) $st->fetchColumn() === 0) {
        $pdo->prepare("UPDATE vehicules SET statut = 'Disponible' WHERE id_vehicule = :v AND statut = 'En mission'")
            ->execute([':v' => $id_vehicule]);
    }
}

/**
 * Change le statut d'une collecte et met à jour le véhicule dans la même transaction.
 *  - En cours  : un véhicule disponible est obligatoire, il passe « En mission » (règle 3).
 *  - Terminee  : le véhicule redevient « Disponible » s'il n'a plus de collecte en cours (règle 4).
 *  - Annulee   : la collecte est détachée du véhicule, qui est libéré si besoin (règle 7).
 */
function collecte_changer_statut(PDO $pdo, int $id, string $nouveau): string
{
    return en_transaction($pdo, function (PDO $pdo) use ($id, $nouveau) {
        $c = verrouiller_collecte($pdo, $id);

        if (!in_array($nouveau, TRANSITIONS_COLLECTE[$c['statut']] ?? [], true)) {
            throw new RegleMetierException(
                'Passage impossible de « ' . LIBELLES_COLLECTE[$c['statut']] . ' » à « ' . (LIBELLES_COLLECTE[$nouveau] ?? $nouveau) . ' ».'
            );
        }

        $id_vehicule = $c['id_vehicule'] !== null ? (int) $c['id_vehicule'] : null;
        $maj = $pdo->prepare('UPDATE collecte SET statut = :s WHERE id_collecte = :id');

        if ($nouveau === 'En cours') {
            if ($id_vehicule === null) {
                throw new RegleMetierException('Affectez d\'abord un véhicule disponible à cette collecte.');
            }
            $v = verrouiller_vehicule($pdo, $id_vehicule);
            if ($v['statut'] === 'Maintenance') {
                throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est en maintenance : changez de véhicule.');
            }
            if ($v['statut'] === 'En mission') {
                throw new RegleMetierException('Le véhicule ' . $v['matricule'] . ' est déjà en mission sur une autre collecte.');
            }
            $maj->execute([':s' => 'En cours', ':id' => $id]);
            $pdo->prepare("UPDATE vehicules SET statut = 'En mission' WHERE id_vehicule = :v")->execute([':v' => $id_vehicule]);
            return 'Collecte n°' . $id . ' démarrée : le véhicule ' . $v['matricule'] . ' est en mission.';
        }

        if ($nouveau === 'Terminee') {
            $maj->execute([':s' => 'Terminee', ':id' => $id]);
            if ($id_vehicule !== null) {
                liberer_vehicule_si_inactif($pdo, $id_vehicule);   // on garde le lien pour l'historique
            }
            return 'Collecte n°' . $id . ' terminée.';
        }

        // Annulee : on détache le véhicule puis on le libère s'il n'est plus utilisé.
        $pdo->prepare("UPDATE collecte SET statut = 'Annulee', id_vehicule = NULL WHERE id_collecte = :id")->execute([':id' => $id]);
        if ($id_vehicule !== null && $c['statut'] === 'En cours') {
            liberer_vehicule_si_inactif($pdo, $id_vehicule);
        }
        return 'Collecte n°' . $id . ' annulée.';
    });
}

// ---------------------------------------------------------------
//  Véhicules
// ---------------------------------------------------------------

function vehicule_creer(PDO $pdo, array $d): int
{
    if (matricule_existe($pdo, $d['matricule'])) {
        throw new RegleMetierException('Le matricule ' . $d['matricule'] . ' existe déjà.');
    }
    // Un nouveau véhicule ne peut pas être « En mission » (statut automatique).
    $statut = $d['statut'] === 'Maintenance' ? 'Maintenance' : 'Disponible';
    try {
        $st = $pdo->prepare(
            'INSERT INTO vehicules (matricule, type_vehicule, modele, capacite, statut)
             VALUES (:m, :t, :mo, :c, :s)'
        );
        $st->execute([':m' => $d['matricule'], ':t' => $d['type_vehicule'], ':mo' => $d['modele'], ':c' => $d['capacite'], ':s' => $statut]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {      // doublon capté par l'index UNIQUE
            throw new RegleMetierException('Le matricule ' . $d['matricule'] . ' existe déjà.');
        }
        throw $ex;
    }
    return (int) $pdo->lastInsertId();
}

/**
 * Applique un changement de statut manuel (Disponible <-> Maintenance).
 * Retourne le nombre de collectes « En attente » détachées (passage en maintenance).
 */
function appliquer_statut_vehicule(PDO $pdo, array $v, string $nouveau): int
{
    if ($v['statut'] === 'En mission') {
        if ($nouveau !== 'En mission') {
            throw new RegleMetierException('Ce véhicule est en mission : terminez ou annulez sa collecte en cours avant de changer son statut.');
        }
        return 0;
    }
    if (!in_array($nouveau, ['Disponible', 'Maintenance'], true)) {
        throw new RegleMetierException('Le statut « En mission » est géré automatiquement par les collectes.');
    }

    $detaches = 0;
    if ($nouveau === 'Maintenance' && $v['statut'] !== 'Maintenance') {
        // Règle 5 : un véhicule en maintenance ne garde aucune collecte planifiée.
        $st = $pdo->prepare("UPDATE collecte SET id_vehicule = NULL WHERE id_vehicule = :v AND statut = 'En attente'");
        $st->execute([':v' => $v['id_vehicule']]);
        $detaches = $st->rowCount();
    }
    $pdo->prepare('UPDATE vehicules SET statut = :s WHERE id_vehicule = :v')
        ->execute([':s' => $nouveau, ':v' => $v['id_vehicule']]);
    return $detaches;
}

function vehicule_modifier(PDO $pdo, int $id, array $d): string
{
    return en_transaction($pdo, function (PDO $pdo) use ($id, $d) {
        $v = verrouiller_vehicule($pdo, $id);
        if (matricule_existe($pdo, $d['matricule'], $id)) {
            throw new RegleMetierException('Le matricule ' . $d['matricule'] . ' est déjà utilisé par un autre véhicule.');
        }
        $detaches = appliquer_statut_vehicule($pdo, $v, $d['statut']);

        $pdo->prepare(
            'UPDATE vehicules SET matricule = :m, type_vehicule = :t, modele = :mo, capacite = :c WHERE id_vehicule = :id'
        )->execute([':m' => $d['matricule'], ':t' => $d['type_vehicule'], ':mo' => $d['modele'], ':c' => $d['capacite'], ':id' => $id]);

        $message = 'Véhicule ' . $d['matricule'] . ' mis à jour.';
        if ($detaches > 0) {
            $message .= ' ' . $detaches . ' collecte(s) planifiée(s) ont été remises sans véhicule.';
        }
        return $message;
    });
}

function vehicule_changer_statut(PDO $pdo, int $id, string $nouveau): string
{
    return en_transaction($pdo, function (PDO $pdo) use ($id, $nouveau) {
        $v = verrouiller_vehicule($pdo, $id);
        $detaches = appliquer_statut_vehicule($pdo, $v, $nouveau);
        $message = 'Le véhicule ' . $v['matricule'] . ' est maintenant « ' . $nouveau . ' ».';
        if ($detaches > 0) {
            $message .= ' ' . $detaches . ' collecte(s) planifiée(s) ont été remises sans véhicule.';
        }
        return $message;
    });
}

/** Supprime un véhicule uniquement si aucune collecte ne le référence. */
function vehicule_supprimer(PDO $pdo, int $id): string
{
    return en_transaction($pdo, function (PDO $pdo) use ($id) {
        $v = verrouiller_vehicule($pdo, $id);
        $st = $pdo->prepare('SELECT COUNT(*) FROM collecte WHERE id_vehicule = :v');
        $st->execute([':v' => $id]);
        $nb = (int) $st->fetchColumn();
        if ($nb > 0) {
            throw new RegleMetierException('Suppression impossible : ' . $nb . ' collecte(s) référencent le véhicule ' . $v['matricule'] . '.');
        }
        $pdo->prepare('DELETE FROM vehicules WHERE id_vehicule = :v')->execute([':v' => $id]);
        return 'Véhicule ' . $v['matricule'] . ' supprimé.';
    });
}
