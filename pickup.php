<?php
// Aides du module Collectes (Pickup) et Véhicules : listes de valeurs, affichage, transactions

// Erreur « règle métier » : son message peut être montré tel quel à l'utilisateur
class RegleMetierException extends RuntimeException
{
}

// Valeurs autorisées (les mêmes que dans la base de données)
const STATUTS_COLLECTE = ['En attente', 'En cours', 'Terminée', 'Annulée'];
const STATUTS_VEHICULE = ['Disponible', 'En mission', 'Maintenance'];
const TYPES_DECHET = ['Plastique', 'Papier', 'Verre', 'Métal', 'Organique', 'Électronique', 'Autre'];
const TYPES_VEHICULE = ['Camion', 'Camionnette', 'Benne tasseuse', 'Utilitaire'];

// Couleur du badge selon le statut (classes définies dans style.css)
const BADGE_COLLECTE = ['En attente' => 'info', 'En cours' => 'warn', 'Terminée' => 'ok', 'Annulée' => 'bad'];
const BADGE_VEHICULE = ['Disponible' => 'ok', 'En mission' => 'warn', 'Maintenance' => 'bad'];

// Changements de statut permis pour une collecte
const TRANSITIONS_COLLECTE = [
    'En attente' => ['En cours', 'Annulée'],
    'En cours'   => ['Terminée', 'Annulée'],
    'Terminée'   => [],
    'Annulée'    => [],
];

function badgeCollecte(string $statut): string
{
    return '<span class="badge ' . (BADGE_COLLECTE[$statut] ?? '') . '">' . e($statut) . '</span>';
}

function badgeVehicule(string $statut): string
{
    return '<span class="badge ' . (BADGE_VEHICULE[$statut] ?? '') . '">' . e($statut) . '</span>';
}

function formatDate(?string $date): string
{
    $time = $date ? strtotime($date) : false;
    return $time ? date('d/m/Y H:i', $time) : '—';
}

function formatNumber($number): string
{
    return number_format((float) $number, 2, ',', ' ');
}

// Date SQL -> valeur d'un champ <input type="datetime-local">
function inputDatetime(?string $date): string
{
    $time = $date ? strtotime($date) : false;
    return $time ? date('Y-m-d\TH:i', $time) : '';
}

// Génère les <option> d'une liste déroulante
function selectOptions(array $values, ?string $selected = null): string
{
    $html = '';
    foreach ($values as $value) {
        $html .= '<option value="' . e($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . e($value) . '</option>';
    }
    return $html;
}

// Motif LIKE : on protège % et _ pour que la recherche reste littérale
function likePattern(string $text): string
{
    return '%' . addcslashes($text, '%_\\') . '%';
}

// Pagination : calcule la page courante à partir de ?page=
function paginate(int $total, int $perPage = 10): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage];
}

function paginationLinks(int $pages, int $page): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $query = $_GET;
        $query['page'] = $i;
        $html .= '<a class="' . ($i === $page ? 'on' : '') . '" href="index.php?' . e(http_build_query($query)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

// Exécute $action dans une transaction : validée si tout va bien, annulée au moindre problème
function inTransaction(callable $action)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $action($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

// Message métier -> affiché tel quel ; autre erreur -> message général (détail dans le journal PHP)
function flashException(Throwable $t): void
{
    if ($t instanceof RegleMetierException) {
        flash($t->getMessage(), 'error');
        return;
    }
    error_log('EcoLoop : ' . $t->getMessage());
    flash('Une erreur technique est survenue. Réessaie dans un instant.', 'error');
}

// Exige une requête POST (les actions sensibles ne passent jamais par un simple lien)
function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non autorisée.');
    }
    checkCsrf();
}
