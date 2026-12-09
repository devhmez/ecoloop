
DROP DATABASE IF EXISTS ecoloop;
CREATE DATABASE ecoloop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecoloop;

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
    status VARCHAR(10) NOT NULL DEFAULT 'actif',      -- 'actif' ou 'suspendu' (un compte suspendu ne peut pas se connecter)
    district_id INT NULL,
    points INT NOT NULL DEFAULT 0,
    reports INT NOT NULL DEFAULT 0,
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

-- Compte administrateur de démonstration : admin@ecoloop.tn / Admin123
INSERT INTO users (name, email, password, role) VALUES
('Admin EcoLoop', 'admin@ecoloop.tn', '$2y$12$6y4xCyCXuh/9Xbi7wyF6YuEiCju4ibKW5MYY0Tfdqgj3KzwR7diWW', 'admin');

-- Citoyens de démonstration (mot de passe : Citoyen123)
INSERT INTO users (name, email, password, role, status, district_id, points, reports, created_at) VALUES
('Sami Ben Ali',    'sami@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 120,  0, '2026-01-05 10:00:00'),
('Lina Trabelsi',   'lina@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     5,  45,  0, '2026-01-12 10:00:00'),
('Amira Ben Salah', 'amira@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 850,  3, '2026-02-10 10:00:00'),
('Sana Khelifi',    'sana@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     6, 1240, 7, '2026-01-20 10:00:00'),
('Mehdi Bouzid',    'mehdi@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 1105, 5, '2026-01-25 10:00:00'),
('Ines Trabelsi',   'ines@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     5, 790,  2, '2026-03-08 10:00:00'),
('Karim Ayari',     'karim@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     4, 745,  4, '2026-03-15 10:00:00'),
('Lina Mejri',      'linam@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     3, 620,  1, '2026-04-02 10:00:00'),
('Walid Sassi',     'walid@ecoloop.tn',  '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'suspendu',  2, 410,  6, '2026-04-18 10:00:00'),
('Yasmine Gharbi',  'yasmine@ecoloop.tn','$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     1, 365,  0, '2026-05-06 10:00:00'),
('Omar Daoud',      'omar@ecoloop.tn',   '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     4, 280,  2, '2026-06-09 10:00:00'),
('Rim Chaabane',    'rim@ecoloop.tn',    '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 'actif',     5, 150,  1, '2026-09-14 10:00:00');
