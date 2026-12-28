# EcoLoop

Application web de tri et de recyclage : on prend un déchet en photo, EcoLoop indique le bon bac et donne des points à échanger contre des récompenses.

Projet Technologies Web, classe 2A12, ESPRIT 2026/2027, équipe **Vertex**.

PHP 8 et MySQL, architecture MVC sans framework, PDO.

## Aperçu

Scanner, côté citoyen :

![Scanner EcoLoop](docs/scanner.png)

Gestion des utilisateurs, côté administrateur :

![Administration EcoLoop](docs/admin.png)

## Modules

Chaque module a une partie citoyen et une partie administrateur.

| Module | Responsable | Ce qu'il fait |
|---|---|---|
| Utilisateurs | Hamza Dellai | Inscription, connexion, profil, mot de passe oublié, gestion des comptes |
| Scanner IA | Hamza Dellai | Reconnaissance d'un déchet par photo ou caméra, bac conseillé, historique des scans |
| Citoyens et quartiers | Ahmed Cherif | Classement, quartiers, espace citoyen, avis |
| Centres de recyclage | Joumayna Samoud | Recherche par matière, carte, centre le plus proche, export CSV |
| Signalements | Emer Ben Smida | Signalement sur une carte, affectation à un chauffeur, suivi, catégories de déchets |
| Collectes et véhicules | Firas Sliti | Demande de collecte, affectation d'un véhicule, suivi |
| Récompenses et échanges | Ahmed Yassine Mhamdi | Catalogue, échange de points, stock, badges |

Points gagnés : de 2 à 8 par scan selon la matière, 25 pour un signalement résolu, 60 pour une collecte terminée.

## Installation

Il faut PHP 8.2 ou plus et MySQL (XAMPP ou MAMP).

1. Télécharger le projet dans le dossier `htdocs` :

   ```bash
   git clone https://github.com/devhmez/ecoloop.git
   ```

2. Démarrer Apache et MySQL.
3. Dans phpMyAdmin, importer `database/ecoloop.sql`. Attention : ce script supprime puis recrée la base `ecoloop`.
4. Avec XAMPP, rien à changer. Avec MAMP, mettre `root` dans `DB_PASS` (fichier `config/database.php`).
5. Ouvrir `http://localhost/ecoloop/` (XAMPP) ou `http://localhost:8888/ecoloop/` (MAMP).

Le scanner fonctionne sans Internet. Les cartes ont besoin d'une connexion.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@ecoloop.tn` | `Admin123` |
| Citoyen | `sami@ecoloop.tn` | `Citoyen123` |
| Chauffeur | `chauffeur@ecoloop.tn` | `Citoyen123` |

## Structure

```
index.php      contrôleur frontal, toutes les routes : index.php?r=<page>
config/        connexion PDO
controllers/   logique de chaque page
models/        requêtes SQL
views/         pages HTML
helpers/       fonctions communes
assets/        CSS, JavaScript et modèle de reconnaissance d'images
database/      script SQL avec les données de démonstration
docs/          captures d'écran
```

## Sécurité

- Mots de passe hachés
- Requêtes préparées avec PDO
- Contrôle de saisie en JavaScript puis en PHP
- Jeton CSRF sur les formulaires
- Accès aux pages selon le rôle

## Bibliothèques

[TensorFlow.js](https://www.tensorflow.org/js) et MobileNet pour le scanner, [Leaflet](https://leafletjs.com) et [OpenStreetMap](https://www.openstreetmap.org) pour les cartes.
