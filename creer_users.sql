-- ============================================================================
--  EcoLoop : crée la table `users` si elle n'existe pas (SANS toucher au reste)
--  À utiliser quand la base `ecoloop` existe déjà mais n'a pas la table `users`.
--  Aucun DROP, aucun DELETE : les tables et données existantes sont conservées.
--  Les comptes de démonstration ne sont ajoutés que s'ils n'existent pas déjà.
--  Ordre d'import : 1) ce fichier  2) migration_pickup_vehicules.sql
-- ============================================================================

USE ecoloop;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'citoyen',
    points INT NOT NULL DEFAULT 0,
    reset_token VARCHAR(64) NULL,
    reset_expires DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Comptes de démonstration : admin@ecoloop.tn / Admin123 ; citoyens : Citoyen123
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Admin EcoLoop', 'admin@ecoloop.tn', '$2y$12$6y4xCyCXuh/9Xbi7wyF6YuEiCju4ibKW5MYY0Tfdqgj3KzwR7diWW', 'admin');

INSERT IGNORE INTO users (name, email, password, role, points) VALUES
('Sami Ben Ali', 'sami@ecoloop.tn', '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 120),
('Lina Trabelsi', 'lina@ecoloop.tn', '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'citoyen', 45);
