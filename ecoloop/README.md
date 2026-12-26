# EcoLoop (PHP + MySQL) : utilisateurs, citoyens et quartiers

Projet unique issu de la fusion de `ecoloop-main` (MVC, authentification, administration)
et de `ecoloop-mysql` (citoyens et quartiers).

## Structure

```
index.php                 contrôleur frontal (index.php?r=page)
config/database.php       connexion PDO (XAMPP : root, mot de passe vide)
helpers/functions.php     e(), csrf(), flash(), requireAdmin(), view()...
models/                   User, Citizen, District
controllers/              Auth, User, Citizen, District
views/                    auth/, user/, admin/ (users, form, citizens, districts)
assets/                   css/style.css, js/validation.js
database/ecoloop.sql      base complète : districts + users + données de démo
```

## Ce qui a été fusionné

- Une seule table `users` : un « citoyen » est un utilisateur de rôle `citoyen`
  (colonnes ajoutées : `district_id`, `reports`, `status`). La table `citizens` d'origine n'existe plus.
- Table `districts` : nom, jour de collecte, taux de recyclage.
- L'interface JS + API JSON de `ecoloop-mysql` (`app.js`, `api/`) est remplacée par des pages PHP
  du back office, protégées par `requireAdmin()` et par le jeton CSRF :
  - `?r=admin/citizens` : recherche, filtre quartier/statut, suspendre/réactiver
  - `?r=admin/districts` : statistiques par quartier
- Un compte `suspendu` ne peut plus se connecter.
- Le quartier se choisit à l'inscription et dans le formulaire admin.

## Installation

1. phpMyAdmin > Importer `database/ecoloop.sql` (ou `mysql -u root -p < database/ecoloop.sql`).
   Attention : le script supprime et recrée la base `ecoloop`.
2. Vérifier `config/database.php` (MAMP : mot de passe `root`, port 8889).
3. Copier le dossier dans `htdocs` (XAMPP) puis ouvrir http://localhost/ecoloop/
   ou lancer `php -S localhost:8000` dans le dossier.

## Comptes de démo

- Admin : admin@ecoloop.tn / Admin123
- Citoyens : sami@ecoloop.tn, amira@ecoloop.tn... / Citoyen123 (walid@ecoloop.tn est suspendu)
