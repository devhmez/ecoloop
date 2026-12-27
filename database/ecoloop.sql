DROP DATABASE IF EXISTS ecoloop;
CREATE DATABASE ecoloop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecoloop;
SET NAMES utf8mb4;

CREATE TABLE districts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    collection_day VARCHAR(12) NOT NULL,
    recycling_rate TINYINT UNSIGNED NOT NULL DEFAULT 0
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'citoyen',
    status VARCHAR(10) NOT NULL DEFAULT 'actif',
    district_id INT NULL,
    points INT NOT NULL DEFAULT 0,
    reset_token VARCHAR(64) NULL,
    reset_expires DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL
);

INSERT INTO districts (id, name, collection_day, recycling_rate) VALUES
(1, 'Ariana', 'Lundi', 74),
(2, 'Ben Arous', 'Mardi', 58),
(3, 'Carthage', 'Mercredi', 81),
(4, 'El Menzah', 'Jeudi', 69),
(5, 'La Marsa', 'Vendredi', 77),
(6, 'Les Berges du Lac', 'Samedi', 85);

INSERT INTO users (name, email, password, role) VALUES
('Admin EcoLoop', 'admin@ecoloop.tn', '$2y$12$6y4xCyCXuh/9Xbi7wyF6YuEiCju4ibKW5MYY0Tfdqgj3KzwR7diWW', 'admin');

INSERT INTO users (name, email, password, role, status, district_id, points, created_at) VALUES
('Sami Ben Ali',    'sami@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 320, '2026-01-05 10:00:00'),
('Lina Trabelsi',   'lina@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     5,  45, '2026-01-12 10:00:00'),
('Amira Ben Salah', 'amira@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 850, '2026-02-10 10:00:00'),
('Sana Khelifi',    'sana@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     6, 1240, '2026-01-20 10:00:00'),
('Mehdi Bouzid',    'mehdi@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 1105, '2026-01-25 10:00:00'),
('Ines Trabelsi',   'ines@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     5, 790, '2026-03-08 10:00:00'),
('Karim Ayari',     'karim@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     4, 745, '2026-03-15 10:00:00'),
('Lina Mejri',      'linam@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     3, 620, '2026-04-02 10:00:00'),
('Walid Sassi',     'walid@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'suspendu',  2, 410, '2026-04-18 10:00:00'),
('Yasmine Gharbi',  'yasmine@ecoloop.tn','$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 365, '2026-05-06 10:00:00'),
('Omar Daoud',      'omar@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     4, 280, '2026-06-09 10:00:00'),
('Rim Chaabane',    'rim@ecoloop.tn',    '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     5, 150, '2026-09-14 10:00:00');

INSERT INTO users (id, name, email, password, role) VALUES
(20, 'Hedi Mansour', 'chauffeur@ecoloop.tn', '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'chauffeur'),
(21, 'Nizar Jlassi', 'chauffeur2@ecoloop.tn', '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'chauffeur');

CREATE TABLE avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    district_id INT NOT NULL,
    note TINYINT NOT NULL,
    commentaire VARCHAR(500) NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'visible',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, district_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE CASCADE
);

INSERT INTO avis (user_id, district_id, note, commentaire, status, created_at) VALUES
(4, 1, 5, 'La collecte passe toujours à l''heure, le quartier est propre.', 'visible', NOW() - INTERVAL 9 DAY),
(6, 1, 4, 'Bon service, mais il manque une poubelle verte près du marché.', 'visible', NOW() - INTERVAL 5 DAY),
(7, 5, 4, 'Les camions passent régulièrement et les agents sont polis.', 'visible', NOW() - INTERVAL 4 DAY),
(5, 6, 5, 'Très propre au bord du lac, merci aux équipes.', 'visible', NOW() - INTERVAL 3 DAY),
(8, 4, 2, 'Le camion n''est pas passé deux jeudis de suite.', 'visible', NOW() - INTERVAL 2 DAY),
(9, 3, 3, 'Vélos à moitié prix, appelez-moi vite !', 'masque', NOW() - INTERVAL 1 DAY);

CREATE TABLE materiau (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(40) NOT NULL UNIQUE,
    poubelle VARCHAR(40) NOT NULL,
    couleur CHAR(7) NOT NULL,
    points INT NOT NULL DEFAULT 0,
    mots_cles VARCHAR(500) NOT NULL,
    conseil VARCHAR(255) NOT NULL
);

CREATE TABLE scan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    materiau_id INT NOT NULL,
    objet VARCHAR(120) NOT NULL,
    confiance TINYINT NOT NULL,
    points INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (materiau_id) REFERENCES materiau(id)
);

INSERT INTO materiau (nom, poubelle, couleur, points, mots_cles, conseil) VALUES
('Plastique', 'Poubelle jaune', '#f2b705', 5, 'plastic, water bottle, pop bottle, soda bottle, water jug, pill bottle, packet, plastic bag, lotion, sunscreen, bucket', 'Vide la bouteille et écrase-la avant de la jeter.'),
('Verre', 'Poubelle verte', '#27ae60', 4, 'wine bottle, beer bottle, beer glass, goblet, vase, jar, perfume, whiskey jug, red wine', 'Pas besoin de laver le verre, enlève juste le bouchon.'),
('Métal', 'Poubelle grise', '#7f8c8d', 6, 'can, tin, milk can, can opener, frying pan, wok, ladle, spatula, padlock, nail, screw', 'Les canettes et boîtes de conserve se recyclent à l''infini.'),
('Papier et carton', 'Poubelle bleue', '#2d7dd2', 3, 'carton, envelope, paper, book jacket, comic book, menu, newspaper, crossword, toilet tissue, paper towel, binder', 'Aplatis les cartons pour gagner de la place.'),
('Organique', 'Composteur', '#8d6e63', 2, 'banana, orange, lemon, granny smith, apple, strawberry, pineapple, pomegranate, fig, corn, broccoli, cauliflower, cabbage, mushroom, cucumber, bell pepper, pizza, bagel, french loaf, pretzel', 'Les restes de fruits et légumes deviennent du compost.'),
('Électronique', 'Point de collecte DEEE', '#8e44ad', 8, 'cellular telephone, cellphone, ipod, remote control, mouse, computer keyboard, laptop, notebook computer, hand-held computer, modem, hard disc, joystick', 'Ne le jette jamais à la poubelle : dépose-le dans un point de collecte.');

INSERT INTO scan (user_id, materiau_id, objet, confiance, points, created_at) VALUES
(2, 1, 'water bottle', 91, 5, NOW() - INTERVAL 3 DAY),
(2, 4, 'carton', 78, 3, NOW() - INTERVAL 2 DAY),
(3, 2, 'wine bottle', 85, 4, NOW() - INTERVAL 1 DAY),
(2, 3, 'can opener', 64, 6, NOW() - INTERVAL 5 HOUR);

CREATE TABLE categorie_dechet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(40) NOT NULL UNIQUE,
    couleur CHAR(7) NOT NULL,
    icone VARCHAR(20) NOT NULL DEFAULT 'recycle',
    description VARCHAR(200) NOT NULL DEFAULT ''
);

INSERT INTO categorie_dechet (id, nom, couleur, icone, description) VALUES
(1, 'Plastique', '#3B82F6', 'bottle', 'Bouteilles, sacs et emballages en plastique.'),
(2, 'Papier', '#E59A12', 'file', 'Journaux, cartons et emballages en papier.'),
(3, 'Verre', '#12A89A', 'glass', 'Bouteilles, bocaux et verre cassé.'),
(4, 'Métal', '#8393A7', 'can', 'Canettes, boîtes de conserve et ferraille.'),
(5, 'Organique', '#6DB33F', 'leaf', 'Restes alimentaires et déchets verts.'),
(6, 'Électronique', '#8B5CF6', 'laptop', 'Appareils, câbles, piles et batteries.'),
(7, 'Encombrants', '#D2553A', 'recycle', 'Meubles, matelas et gros objets.');

CREATE TABLE centre (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    adresse VARCHAR(255) NOT NULL,
    ville VARCHAR(80) NOT NULL,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    horaires VARCHAR(80) NOT NULL,
    telephone VARCHAR(20) NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE centre_categorie (
    centre_id INT NOT NULL,
    categorie_id INT NOT NULL,
    PRIMARY KEY (centre_id, categorie_id),
    FOREIGN KEY (centre_id) REFERENCES centre(id) ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categorie_dechet(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO centre (nom, adresse, ville, latitude, longitude, horaires, telephone, actif) VALUES
('EcoPoint Ariana Centre', 'Avenue Habib Bourguiba', 'Ariana', 36.866000, 10.165000, 'Lun-Sam 08:00-18:00', '+216 00 000 001', 1),
('Lac Green Hub', 'Rue du Lac Biwa', 'Les Berges du Lac', 36.833000, 10.233000, 'Tous les jours 09:00-20:00', '+216 00 000 002', 1),
('Menzah Recycle Station', 'Avenue Taieb Mhiri', 'El Menzah', 36.843000, 10.176000, 'Lun-Ven 07:30-17:00', '+216 00 000 003', 1),
('Marsa Glass & Paper Depot', 'Rue Hedi Chaker', 'La Marsa', 36.878000, 10.325000, 'Mar-Dim 08:00-16:00', '+216 00 000 004', 1),
('Ben Arous E-Waste Lab', 'Zone industrielle', 'Ben Arous', 36.753000, 10.219000, 'Lun-Sam 09:00-17:00', '+216 00 000 005', 0),
('Carthage Compost Garden', 'Route de la Goulette', 'Carthage', 36.853000, 10.323000, 'Mer-Sam 08:00-14:00', '+216 00 000 006', 1);

INSERT INTO centre_categorie (centre_id, categorie_id)
SELECT c.id, m.categorie_id FROM centre c JOIN (
    SELECT 'EcoPoint Ariana Centre' AS nom, 1 AS categorie_id UNION ALL
    SELECT 'EcoPoint Ariana Centre', 2 UNION ALL
    SELECT 'EcoPoint Ariana Centre', 3 UNION ALL
    SELECT 'EcoPoint Ariana Centre', 4 UNION ALL
    SELECT 'Lac Green Hub', 1 UNION ALL
    SELECT 'Lac Green Hub', 3 UNION ALL
    SELECT 'Lac Green Hub', 4 UNION ALL
    SELECT 'Lac Green Hub', 6 UNION ALL
    SELECT 'Menzah Recycle Station', 2 UNION ALL
    SELECT 'Menzah Recycle Station', 1 UNION ALL
    SELECT 'Menzah Recycle Station', 4 UNION ALL
    SELECT 'Marsa Glass & Paper Depot', 3 UNION ALL
    SELECT 'Marsa Glass & Paper Depot', 2 UNION ALL
    SELECT 'Ben Arous E-Waste Lab', 6 UNION ALL
    SELECT 'Ben Arous E-Waste Lab', 4 UNION ALL
    SELECT 'Ben Arous E-Waste Lab', 7 UNION ALL
    SELECT 'Carthage Compost Garden', 5
) m ON m.nom = c.nom;

CREATE TABLE signalement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    driver_id INT NULL,
    categorie_id INT NOT NULL,
    location VARCHAR(160) NOT NULL,
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    description TEXT NOT NULL,
    preference VARCHAR(40) NOT NULL,
    status ENUM('Pending','In review','Assigned','Resolved') NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (categorie_id) REFERENCES categorie_dechet(id)
) AUTO_INCREMENT = 2001;

INSERT INTO signalement (user_id, driver_id, categorie_id, location, latitude, longitude, description, preference, status, created_at) VALUES
(4, 20, 1, 'Avenue Habib Bourguiba, Ariana', 36.862500, 10.195600, 'Conteneur plein depuis trois jours, les sacs débordent sur le trottoir.', 'Collecte sous 48 h', 'Resolved', NOW() - INTERVAL 12 DAY),
(5, 20, 3, 'Rue du Lac Biwa, Les Berges du Lac', 36.833000, 10.233000, 'Bouteilles en verre cassées à côté de l''arrêt de bus.', 'Collecte spéciale', 'Assigned', NOW() - INTERVAL 4 DAY),
(6, NULL, 2, 'Rue Ibn Khaldoun, Ariana', NULL, NULL, 'Cartons abandonnés devant un magasin fermé.', 'Collecte planifiée', 'In review', NOW() - INTERVAL 3 DAY),
(2, NULL, 5, 'Marché central, Ariana', 36.866000, 10.165000, 'Déchets de marché laissés sur place, mauvaise odeur.', 'Collecte sous 48 h', 'Pending', NOW() - INTERVAL 1 DAY),
(3, NULL, 6, 'Avenue Taieb Mhiri, La Marsa', 36.878000, 10.325000, 'Ancien téléviseur déposé à côté des poubelles.', 'Collecte spéciale', 'Pending', NOW() - INTERVAL 6 HOUR),
(8, 21, 4, 'Avenue Taieb Mhiri, El Menzah', 36.843000, 10.176000, 'Barres de fer rouillées près de l''école.', 'Collecte spéciale', 'Assigned', NOW() - INTERVAL 2 DAY);

CREATE TABLE vehicules (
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

CREATE TABLE collecte (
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

INSERT INTO vehicules (id_vehicule, matricule, type_vehicule, modele, capacite, statut) VALUES
(1, '210 TUN 1458', 'Camion', 'Mercedes Atego 1524', 3000, 'En mission'),
(2, '187 TUN 9032', 'Camion', 'Iveco Eurocargo', 2500, 'Disponible'),
(3, '224 TUN 3310', 'Camionnette', 'Renault Master', 900, 'En mission'),
(4, '165 TUN 7821', 'Camionnette', 'Peugeot Boxer', 1000, 'Maintenance'),
(5, '203 TUN 5564', 'Benne tasseuse', 'Volvo FE', 6000, 'Disponible'),
(6, '198 TUN 2476', 'Utilitaire', 'Citroën Jumpy', 600, 'Disponible');

INSERT INTO collecte (id_collecte, id_vehicule, id_user, date_collecte, adresse, type_dechet, quantite, statut, description) VALUES
(1, 1, 2, TIMESTAMP(CURDATE(), '11:00:00'), '12 Rue Ibn Khaldoun, Ariana', 'Plastique', 420, 'En cours', 'Collecte hebdomadaire du quartier.'),
(2, 2, 3, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '09:00:00'), 'Rue de Marseille, Lac 1, Tunis', 'Papier', 300, 'En attente', 'Cartons de bureaux, accès par le parking.'),
(3, 2, 2, TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '14:00:00'), 'Avenue Habib Bourguiba, Ariana', 'Verre', 650, 'En attente', 'Les sacs sont près du portail.'),
(4, 1, 2, TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '09:00:00'), 'Rue Ibn Khaldoun, Ariana', 'Papier', 280, 'Terminée', NULL),
(5, 3, 3, TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '09:00:00'), 'Rue de la Liberté, Manouba', 'Électronique', 150, 'Terminée', 'Écrans et petits appareils.'),
(6, 3, NULL, TIMESTAMP(CURDATE(), '09:00:00'), 'Rue de Marseille, Lac 1, Tunis', 'Organique', 500, 'En cours', 'Déchets de marché.'),
(7, NULL, 2, TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '14:00:00'), 'Rue Habib Bourguiba, Ariana', 'Papier', 200, 'En attente', NULL),
(8, NULL, 3, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '09:00:00'), 'Avenue Taieb Mhiri, La Marsa', 'Verre', 350, 'En attente', 'Bouteilles d''un restaurant.'),
(9, NULL, 2, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:00:00'), 'Rue de Carthage, Tunis', 'Plastique', 120, 'Annulée', 'Annulée à la demande du client.'),
(10, 5, NULL, TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '08:00:00'), 'Zone industrielle, Ben Arous', 'Métal', 2200, 'Terminée', 'Ferraille d''atelier.'),
(11, NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'), 'Rue du Lac Biwa, Les Berges du Lac', 'Métal', 480, 'En attente', NULL);

CREATE TABLE categories_recompenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE recompenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    cout_points INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    icone VARCHAR(20) NOT NULL DEFAULT 'gift',
    teinte ENUM('a','b','c') NOT NULL DEFAULT 'a',
    categorie_id INT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories_recompenses(id) ON DELETE SET NULL
);

CREATE TABLE echanges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    utilisateur_id INT NOT NULL,
    recompense_id INT NOT NULL,
    points_depenses INT UNSIGNED NOT NULL,
    statut ENUM('en_attente','valide','remis','annule') NOT NULL DEFAULT 'en_attente',
    date_echange DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recompense_id) REFERENCES recompenses(id),
    INDEX idx_echange_statut (statut)
);

CREATE TABLE historique_points (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    type ENUM('gain','depense','remboursement','correction') NOT NULL,
    points INT NOT NULL,
    description VARCHAR(200) NOT NULL,
    date_operation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_historique_user (utilisateur_id, date_operation)
);

CREATE TABLE badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(80) NOT NULL,
    description VARCHAR(200) NOT NULL,
    icone VARCHAR(20) NOT NULL DEFAULT 'award'
);

CREATE TABLE utilisateurs_badges (
    utilisateur_id INT NOT NULL,
    badge_id INT NOT NULL,
    progression TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (utilisateur_id, badge_id),
    FOREIGN KEY (utilisateur_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
);

INSERT INTO categories_recompenses (id, nom) VALUES (1, 'Accessoires'), (2, 'Maison & jardin'), (3, 'Bons d''achat'), (4, 'Énergie');

INSERT INTO recompenses (id, nom, description, cout_points, stock, icone, teinte, categorie_id) VALUES
(1, 'Sac tote en coton bio', 'Un sac réutilisable solide pour le marché.', 350, 120, 'gift', 'a', 1),
(2, 'Set de couverts en bambou', 'Fourchette, couteau, cuillère et pochette de voyage.', 450, 85, 'leaf', 'b', 1),
(3, 'Gourde en inox réutilisable', 'Gourde isotherme de 500 ml, garde le froid.', 600, 64, 'droplet', 'c', 1),
(4, 'Kit de compostage maison', 'Bac, mélange et fiche explicative.', 900, 31, 'recycle', 'a', 2),
(5, 'Bon d''achat · 20 TND', 'Valable chez les magasins partenaires.', 1200, 200, 'star', 'b', 3),
(6, 'Chargeur solaire pour téléphone', 'Panneau de poche avec sortie USB.', 1500, 18, 'zap', 'c', 4);

INSERT INTO badges (id, titre, description, icone) VALUES
(1, 'Premier scan', 'Tu as scanné ton premier déchet', 'scan'),
(2, 'Dix collectes', '10 collectes terminées', 'truck'),
(3, 'Gardien du verre', '5 kg de verre collectés', 'glass'),
(4, 'Lève-tôt', '5 collectes avant 10 h', 'clock'),
(5, 'Club des 50 kg', '50 kg collectés au total', 'award'),
(6, 'Citoyen vigilant', '5 signalements résolus', 'flag');

INSERT INTO echanges (id, code, utilisateur_id, recompense_id, points_depenses, statut, date_echange) VALUES
(1, 'ECO-DEMO01', 4, 2, 450, 'remis', NOW() - INTERVAL 20 DAY),
(2, 'ECO-DEMO02', 5, 1, 350, 'en_attente', NOW() - INTERVAL 1 DAY);

INSERT INTO historique_points (utilisateur_id, type, points, description, date_operation)
SELECT user_id, 'gain', points, CONCAT('Scan : ', objet), created_at FROM scan;
INSERT INTO historique_points (utilisateur_id, type, points, description, date_operation)
SELECT user_id, 'gain', 25, CONCAT('Signalement R-', id, ' résolu'), created_at + INTERVAL 1 DAY FROM signalement WHERE status = 'Resolved';
INSERT INTO historique_points (utilisateur_id, type, points, description, date_operation)
SELECT id_user, 'gain', 60, CONCAT('Collecte n°', id_collecte, ' terminée'), date_collecte FROM collecte WHERE statut = 'Terminée' AND id_user IS NOT NULL;
INSERT INTO historique_points (utilisateur_id, type, points, description, date_operation)
SELECT e.utilisateur_id, 'depense', -e.points_depenses, CONCAT('Échange : ', r.nom), e.date_echange FROM echanges e JOIN recompenses r ON r.id = e.recompense_id;
INSERT INTO historique_points (utilisateur_id, type, points, description, date_operation)
SELECT u.id, 'gain', u.points - COALESCE(SUM(h.points), 0), 'Points de départ', u.created_at
FROM users u LEFT JOIN historique_points h ON h.utilisateur_id = u.id
WHERE u.role = 'citoyen' GROUP BY u.id, u.points, u.created_at HAVING u.points <> COALESCE(SUM(h.points), 0);
