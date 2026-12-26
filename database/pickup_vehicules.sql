-- ============================================================================
--  EcoLoop : MIGRATION du module Collectes (Pickup) et Véhicules
--  Ajoute les tables `vehicules` et `collecte` à la base `ecoloop` EXISTANTE.
--
--  * Ne supprime rien : aucun DROP, aucun TRUNCATE, aucun DELETE.
--  * Ne touche pas à la table `users` ni aux données des autres modules.
--  * Peut être exécutée plusieurs fois sans danger (idempotente).
--  * Prérequis : la base `ecoloop` et la table `users` existent déjà
--    (importées depuis database/ecoloop.sql, ou déjà en place chez toi).
--
--  Mode d'emploi : phpMyAdmin > base « ecoloop » > Importer > ce fichier.
-- ============================================================================

USE ecoloop;

-- ----------------------------------------------------------------------------
--  1) Table vehicules
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vehicules (
    id_vehicule   INT AUTO_INCREMENT PRIMARY KEY,
    matricule     VARCHAR(20)   NOT NULL,
    type_vehicule VARCHAR(50)   NOT NULL,
    modele        VARCHAR(100)  NOT NULL,
    capacite      DECIMAL(10,2) NOT NULL COMMENT 'Capacité en kg',
    statut        ENUM('Disponible','En mission','Maintenance') NOT NULL DEFAULT 'Disponible',
    UNIQUE KEY uq_vehicules_matricule (matricule),
    KEY idx_vehicules_statut (statut),
    KEY idx_vehicules_type (type_vehicule)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  2) Table collecte  (relation One-to-Many : un véhicule, plusieurs collectes)
--     id_vehicule peut être NULL : une collecte existe sans véhicule au départ.
--     id_user : citoyen qui a fait la demande (NULL si créée par l'administration).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS collecte (
    id_collecte   INT AUTO_INCREMENT PRIMARY KEY,
    id_vehicule   INT NULL DEFAULT NULL,
    id_user       INT NULL DEFAULT NULL,
    date_collecte DATETIME      NOT NULL,
    adresse       VARCHAR(255)  NOT NULL,
    type_dechet   VARCHAR(50)   NOT NULL,
    quantite      DECIMAL(10,2) NOT NULL COMMENT 'Quantité estimée en kg',
    statut        ENUM('En attente','En cours','Terminée','Annulée') NOT NULL DEFAULT 'En attente',
    description   TEXT NULL,
    KEY idx_collecte_vehicule (id_vehicule),
    KEY idx_collecte_user (id_user),
    KEY idx_collecte_date (date_collecte),
    KEY idx_collecte_statut (statut),
    CONSTRAINT fk_collecte_vehicule FOREIGN KEY (id_vehicule)
        REFERENCES vehicules (id_vehicule) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_collecte_user FOREIGN KEY (id_user)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  3) Si la table `collecte` existait déjà (ancienne version du module) :
--     a) ajouter la colonne id_user si elle manque ;
--     b) passer les statuts « Terminee » / « Annulee » à « Terminée » / « Annulée ».
--     Les données existantes sont conservées.
-- ----------------------------------------------------------------------------
SET @a := (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'collecte' AND COLUMN_NAME = 'id_user');
SET @sql := IF(@a = 0,
    'ALTER TABLE collecte ADD COLUMN id_user INT NULL DEFAULT NULL AFTER id_vehicule, ADD KEY idx_collecte_user (id_user), ADD CONSTRAINT fk_collecte_user FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE',
    'DO 0');
PREPARE etape FROM @sql;
EXECUTE etape;
DEALLOCATE PREPARE etape;

ALTER TABLE collecte MODIFY statut VARCHAR(20) NOT NULL DEFAULT 'En attente';
UPDATE collecte SET statut = 'Terminée' WHERE statut = 'Terminee';
UPDATE collecte SET statut = 'Annulée'  WHERE statut = 'Annulee';
ALTER TABLE collecte MODIFY statut ENUM('En attente','En cours','Terminée','Annulée') NOT NULL DEFAULT 'En attente';

-- Fin de la migration.
