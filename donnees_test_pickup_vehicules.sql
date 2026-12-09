-- ============================================================================
--  EcoLoop : DONNÉES DE TEST (facultatif) pour le module Collectes et Véhicules
--  À importer APRÈS migration_pickup_vehicules.sql.
--  N'insère rien si les tables vehicules ou collecte contiennent déjà des lignes.
--  Les demandes de test sont rattachées aux citoyens de démonstration
--  sami@ecoloop.tn et lina@ecoloop.tn s'ils existent (sinon id_user reste NULL).
-- ============================================================================

USE ecoloop;

SET @deja := (SELECT COUNT(*) FROM vehicules) + (SELECT COUNT(*) FROM collecte);
SET @sami := (SELECT id FROM users WHERE email = 'sami@ecoloop.tn' LIMIT 1);
SET @lina := (SELECT id FROM users WHERE email = 'lina@ecoloop.tn' LIMIT 1);

INSERT INTO vehicules (id_vehicule, matricule, type_vehicule, modele, capacite, statut)
SELECT * FROM (
    SELECT 1 AS id_vehicule, '210 TUN 1458' AS matricule, 'Camion' AS type_vehicule, 'Mercedes Atego 1524' AS modele, 3000.00 AS capacite, 'En mission' AS statut
    UNION ALL SELECT 2, '187 TUN 9032', 'Camion',         'Iveco Eurocargo', 2500.00, 'Disponible'
    UNION ALL SELECT 3, '224 TUN 3310', 'Camionnette',    'Renault Master',   900.00, 'En mission'
    UNION ALL SELECT 4, '165 TUN 7821', 'Camionnette',    'Peugeot Boxer',   1000.00, 'Maintenance'
    UNION ALL SELECT 5, '203 TUN 5564', 'Benne tasseuse', 'Volvo FE',        6000.00, 'Disponible'
    UNION ALL SELECT 6, '198 TUN 2476', 'Utilitaire',     'Citroën Jumpy',    600.00, 'Disponible'
) AS t
WHERE @deja = 0;

INSERT INTO collecte (id_collecte, id_vehicule, id_user, date_collecte, adresse, type_dechet, quantite, statut, description)
SELECT * FROM (
    SELECT 1 AS id_collecte, 1 AS id_vehicule, @sami AS id_user, TIMESTAMP(CURDATE(), '11:00:00') AS date_collecte, '12 Rue Ibn Khaldoun, Ariana' AS adresse, 'Plastique' AS type_dechet, 420.00 AS quantite, 'En cours' AS statut, 'Collecte hebdomadaire du quartier.' AS description
    UNION ALL SELECT 2, 2, @lina, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '09:00:00'),  'Rue de Marseille, Lac 1, Tunis',     'Papier',       300.00, 'En attente', 'Cartons de bureaux, accès par le parking.'
    UNION ALL SELECT 3, 2, @sami, TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '14:00:00'),  'Avenue Habib Bourguiba, Ariana',     'Verre',        650.00, 'En attente', 'Les sacs sont près du portail.'
    UNION ALL SELECT 4, 1, @sami, TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '09:00:00'),  'Rue Ibn Khaldoun, Ariana',            'Papier',       280.00, 'Terminée',   NULL
    UNION ALL SELECT 5, 3, @lina, TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '09:00:00'), 'Rue de la Liberté, Manouba',          'Électronique', 150.00, 'Terminée',   'Écrans et petits appareils.'
    UNION ALL SELECT 6, 3, NULL,  TIMESTAMP(CURDATE(), '09:00:00'),                   'Rue de Marseille, Lac 1, Tunis',       'Organique',    500.00, 'En cours',   'Déchets de marché.'
    UNION ALL SELECT 7, NULL, @sami, TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '14:00:00'), 'Rue Habib Bourguiba, Ariana',        'Papier',       200.00, 'En attente', NULL
    UNION ALL SELECT 8, NULL, @lina, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '09:00:00'), 'Avenue Taieb Mhiri, La Marsa',       'Verre',        350.00, 'En attente', 'Bouteilles d''un restaurant.'
    UNION ALL SELECT 9, NULL, @sami, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:00:00'), 'Rue de Carthage, Tunis',             'Plastique',    120.00, 'Annulée',    'Annulée à la demande du client.'
    UNION ALL SELECT 10, 5, NULL, TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '08:00:00'), 'Zone industrielle, Ben Arous',         'Métal',       2200.00, 'Terminée',   'Ferraille d''atelier.'
    UNION ALL SELECT 11, NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'), 'Rue du Lac Biwa, Les Berges du Lac', 'Métal',       480.00, 'En attente', NULL
) AS t
WHERE @deja = 0;
