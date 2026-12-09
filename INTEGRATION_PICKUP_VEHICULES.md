# Intégration du module Collectes (Pickup) et Véhicules dans EcoLoop

## 1. Analyse du projet principal
- PHP 8.1+ (le code utilise `never`), MySQL, PDO, sans framework. Architecture **MVC** : contrôleur frontal `index.php?r=...`, `controllers/`, `models/` (classes statiques), `views/` + layout, `helpers/functions.php`.
- Base `ecoloop` (config/database.php : localhost / root / mot de passe vide), table `users` (rôles `admin` et `citoyen`).
- Session : `$_SESSION['user'] = [id, name, role]`, `requireLogin()`, `requireAdmin()`, CSRF `csrf()` / `checkCsrf()`, messages `flash()`.
- Règle du projet : **pas de validation HTML5**, contrôle de saisie en JavaScript (`data-rules` + `validation.js`) et revérifié côté serveur. Mon module respecte cette règle.
- Point d'attention : `database/ecoloop.sql` commence par `DROP DATABASE IF EXISTS ecoloop`. Il n'est **pas modifié** et ne doit pas être réimporté sur une base contenant des données. Le module a son propre script de migration non destructif.

## 2. Ce qui a été fait
Le module autonome (dossier A, avec ses pages `admin/…`) n'a pas été copié tel quel : sa logique métier a été **réécrite dans l'architecture MVC d'EcoLoop** et réutilise le design, la session, la connexion `db()`, les helpers et les formulaires du projet.

### Fichiers créés
| Fichier | Rôle |
|---|---|
| `helpers/pickup.php` | listes de valeurs, badges, formats, pagination, transactions, `requirePost()` |
| `models/Vehicule.php`, `models/Collecte.php` | requêtes SQL préparées, validation, règles métier, transactions |
| `controllers/DashboardController.php`, `CollecteController.php`, `VehiculeController.php` | back office |
| `controllers/PickupController.php` | front office (demandes des citoyens) |
| `views/admin/dashboard.php` | tableau de bord (statistiques MySQL) |
| `views/admin/collectes/{index,form,show,assign}.php` | gestion des collectes |
| `views/admin/vehicules/{index,form}.php` | gestion des véhicules |
| `views/pickups/{index,form,show}.php` | front office |
| `views/partials/{collecte_fields,collecte_filters}.php` | parties communes |
| `database/migration_pickup_vehicules.sql` | migration sûre (voir §4) |
| `database/donnees_test_pickup_vehicules.sql` | données de test, facultatif |

### Fichiers modifiés (changements minimes, rien de supprimé)
| Fichier | Modification |
|---|---|
| `index.php` | 4 `require`, 4 contrôleurs, 15 routes ajoutées ; routes existantes inchangées |
| `views/layout/header.php` | liens de menu (Tableau de bord, Collectes, Véhicules pour l'admin ; Mes collectes pour tous), lien actif mis en évidence, bouton ☰ mobile, message flash coloré selon son type |
| `helpers/functions.php` | `flash()` accepte un 2e paramètre facultatif (`'ok'` par défaut, `'warn'`, `'error'`) + fonction `flashType()`. Les appels existants fonctionnent comme avant |
| `assets/css/style.css` | **refonte du design en thème vert** (menu vert foncé, cartes, tableaux, formulaires, badges, responsive). Toutes les classes existantes sont conservées ; l'ancienne version est dans l'historique de livraison |
| `views/layout/footer.php` | vrai pied de page + chargement de `app.js` |
| `assets/js/app.js` (nouveau) | menu mobile ☰ et disparition automatique des messages de succès |
| `assets/js/validation.js` | 2 règles ajoutées (`positive`, `datetime`) ; règles existantes inchangées |

## 3. Routes
Back office (admin) : `admin/dashboard`, `admin/collectes`, `admin/collectes/show|form|assign|status|delete`, `admin/vehicules`, `admin/vehicules/form|status|delete`.
Front office (connecté) : `pickups`, `pickups/new`, `pickups/show`, `pickups/cancel`.

## 4. Base de données
Seules deux tables sont ajoutées : `vehicules` et `collecte` (One-to-Many, `collecte.id_vehicule` nullable, `ON DELETE RESTRICT`). Statuts en base : `En attente / En cours / Terminée / Annulée` et `Disponible / En mission / Maintenance` (ENUM).

**Un écart assumé par rapport à ta liste de colonnes : `collecte.id_user` (INT NULL, clé étrangère vers `users.id`, `ON DELETE SET NULL`).** Sans elle, impossible de savoir à quel citoyen appartient une demande : le front office ne pourrait ni afficher « mes demandes » ni empêcher un citoyen d'annuler la demande d'un autre. Ce n'est pas une troisième table et toutes tes colonnes sont conservées. Si ton enseignant l'interdit, il faut renoncer au suivi « par utilisateur » du front office.

`migration_pickup_vehicules.sql` : `USE ecoloop;` puis `CREATE TABLE IF NOT EXISTS`, ajout conditionnel de `id_user`, normalisation éventuelle des anciens statuts `Terminee/Annulee`. Aucun `DROP`, `TRUNCATE` ni `DELETE` ; `users` n'est pas touchée ; peut être relancée sans risque.

## 5. Règles métier (models/Collecte.php et models/Vehicule.php)
1. Nouvelle collecte : « En attente », sans véhicule.
2. Affectation : collecte « En attente » et véhicule « Disponible » uniquement ; maintenance et mission refusées.
3. « En cours » : véhicule obligatoire, il passe « En mission » ; refus s'il l'est déjà ou en maintenance.
4. « Terminée » : le véhicule redevient « Disponible » s'il n'a plus de collecte « En cours » (le lien est gardé pour l'historique).
5. « Annulée » : la collecte est détachée du véhicule, qui est libéré si besoin.
6. Mise en maintenance : les collectes « En attente » du véhicule repassent sans véhicule ; impossible si le véhicule est en mission.
7. Suppression d'un véhicule : refusée tant qu'une collecte le référence. Suppression d'une collecte : refusée si « En cours ».
8. Toutes les opérations multi-lignes : transaction + `SELECT … FOR UPDATE`.

Interprétation : « collecte active » = « En cours ». Un véhicule « Disponible » peut être planifié sur plusieurs collectes « En attente », mais n'en exécute qu'une « En cours » à la fois.
Front office : un citoyen ne voit que ses demandes, la date doit être dans le futur, et il ne peut annuler que ses demandes « En attente ».

## 6. Lancer le projet avec XAMPP
1. Décompresse l'archive et place le dossier `ecoloop` dans `C:\xampp\htdocs\`.
2. XAMPP : démarre **Apache** et **MySQL**.
3. phpMyAdmin (http://localhost/phpmyadmin) :
   - **Base `ecoloop` déjà présente avec tes utilisateurs** : ne réimporte PAS `ecoloop.sql`. Ouvre la base `ecoloop` > **Importer** > `database/migration_pickup_vehicules.sql`.
   - **Aucune base `ecoloop` encore** : importe d'abord `database/ecoloop.sql`, puis la migration.
   - Facultatif : importe ensuite `database/donnees_test_pickup_vehicules.sql` pour avoir des données de démonstration.
4. Ouvre http://localhost/ecoloop/index.php

Comptes existants du projet (définis dans `ecoloop.sql`) : admin `admin@ecoloop.tn` / `Admin123` ; citoyens `sami@ecoloop.tn` et `lina@ecoloop.tn` / `Citoyen123`.

## 7. Tests
**Aucun test d'exécution n'a pu être fait pendant la rédaction** : PHP et MySQL ne sont pas disponibles dans l'environnement de travail. Vérifications réellement effectuées : équilibre des accolades/parenthèses des 36 fichiers PHP, syntaxe JavaScript de `validation.js`, existence de toutes les fonctions et méthodes appelées, correspondance routes ↔ contrôleurs ↔ vues, liens internes et redirections. Relecture manuelle de la logique SQL.

À dérouler sur ta machine (coche chaque ligne) :
- [ ] Connexion admin, puis menu : Tableau de bord, Collectes, Véhicules s'affichent
- [ ] Tableau de bord : les chiffres correspondent à phpMyAdmin
- [ ] Véhicules : ajouter, modifier, rechercher, filtrer, supprimer un véhicule sans collecte
- [ ] Véhicules : supprimer un véhicule lié à une collecte → refusé avec message
- [ ] Collectes : ajouter (statut « En attente », sans véhicule), modifier, rechercher, filtrer date/type/statut
- [ ] Affecter un véhicule disponible → OK ; un véhicule en maintenance ou en mission → grisé/refusé
- [ ] Démarrer sans véhicule → refusé ; avec véhicule → véhicule « En mission »
- [ ] Terminer → véhicule « Disponible » ; Annuler une collecte en cours → véhicule libéré
- [ ] Mettre en maintenance un véhicule planifié → ses collectes « En attente » perdent le véhicule
- [ ] Connexion citoyen : « Demander une collecte » (date passée refusée), voir « Mes collectes », annuler une demande « En attente »
- [ ] Un citoyen ne voit pas les demandes d'un autre (`index.php?r=pickups/show&id=…`)
- [ ] Les pages Utilisateurs, Profil, Connexion fonctionnent toujours comme avant
