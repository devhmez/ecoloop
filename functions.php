<?php
/**
 * Constantes métier et fonctions utilitaires (affichage, sécurité, sessions).
 */

/** Erreur « règle métier » : son message peut être affiché tel quel à l'administrateur. */
class RegleMetierException extends RuntimeException {}

// ---------- Listes de valeurs autorisées ----------
const STATUTS_COLLECTE  = ['En attente', 'En cours', 'Terminee', 'Annulee'];
const STATUTS_VEHICULE  = ['Disponible', 'En mission', 'Maintenance'];
const TYPES_DECHET      = ['Plastique', 'Papier', 'Verre', 'Métal', 'Organique', 'Électronique', 'Autre'];
const TYPES_VEHICULE    = ['Camion', 'Camionnette', 'Benne tasseuse', 'Utilitaire'];

// Libellés affichés (la base garde « Terminee » / « Annulee » sans accent).
const LIBELLES_COLLECTE = ['En attente' => 'En attente', 'En cours' => 'En cours', 'Terminee' => 'Terminée', 'Annulee' => 'Annulée'];
const BADGE_COLLECTE    = ['En attente' => 'info', 'En cours' => 'warn', 'Terminee' => 'ok', 'Annulee' => 'bad'];
const BADGE_VEHICULE    = ['Disponible' => 'ok', 'En mission' => 'warn', 'Maintenance' => 'bad'];

// Transitions de statut autorisées pour une collecte.
const TRANSITIONS_COLLECTE = [
    'En attente' => ['En cours', 'Annulee'],
    'En cours'   => ['Terminee', 'Annulee'],
    'Terminee'   => [],
    'Annulee'    => [],
];

// ---------- Affichage ----------
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lien(string $chemin = ''): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

function rediriger(string $chemin): void
{
    header('Location: ' . lien($chemin));
    exit;
}

function badge_collecte(string $statut): string
{
    $classe  = BADGE_COLLECTE[$statut] ?? '';
    $libelle = LIBELLES_COLLECTE[$statut] ?? $statut;
    return '<span class="badge ' . $classe . '">' . e($libelle) . '</span>';
}

function badge_vehicule(string $statut): string
{
    return '<span class="badge ' . (BADGE_VEHICULE[$statut] ?? '') . '">' . e($statut) . '</span>';
}

function fmt_date(?string $date): string
{
    $t = $date ? strtotime($date) : false;
    return $t ? date('d/m/Y H:i', $t) : '—';
}

function fmt_nombre($n): string
{
    return number_format((float) $n, 2, ',', ' ');
}

/** Convertit une date SQL en valeur pour <input type="datetime-local">. */
function pour_input_datetime(string $date): string
{
    $t = strtotime($date);
    return $t ? date('Y-m-d\TH:i', $t) : '';
}

/** Génère les <option> d'un <select>. $libelles : tableau valeur => texte (optionnel). */
function options(array $valeurs, string $selection = '', array $libelles = []): string
{
    $html = '';
    foreach ($valeurs as $v) {
        $texte = $libelles[$v] ?? $v;
        $html .= '<option value="' . e($v) . '"' . ($v === $selection ? ' selected' : '') . '>' . e($texte) . '</option>';
    }
    return $html;
}

/** Lit un paramètre GET texte, nettoyé. */
function get_texte(string $cle): string
{
    return trim((string) ($_GET[$cle] ?? ''));
}

/** Prépare un motif LIKE en échappant % et _. */
function motif_like(string $texte): string
{
    return '%' . addcslashes($texte, '%_\\') . '%';
}

// ---------- Pagination ----------
function calculer_pagination(int $total, int $parPage = PAR_PAGE): array
{
    $pages  = max(1, (int) ceil($total / $parPage));
    $page   = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $parPage, 'limite' => $parPage];
}

function rendre_pagination(int $pages, int $page): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $q = $_GET;
        $q['page'] = $i;
        $html .= '<a class="' . ($i === $page ? 'on' : '') . '" href="?' . e(http_build_query($q)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

// ---------- Messages flash (succès / erreur) ----------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];   // type : ok | bad | warn
}

function flash_recuperer(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Affiche une exception : message métier tel quel, sinon message générique (détail dans les logs). */
function signaler_exception(Throwable $t): void
{
    if ($t instanceof RegleMetierException) {
        flash('bad', $t->getMessage());
        return;
    }
    error_log('EcoLoop - ' . $t->getMessage());
    flash('bad', 'Une erreur technique est survenue. Réessayez ou contactez l\'administrateur.');
}

// ---------- Sécurité ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function est_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Arrête la requête si le jeton CSRF est absent ou faux. */
function verifier_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}

/** Pour les pages qui ne font que traiter un POST (suppression, changement de statut...). */
function exiger_post(): void
{
    if (!est_post()) {
        http_response_code(405);
        exit('Méthode non autorisée.');
    }
    verifier_csrf();
}

/**
 * Réserve l'accès aux administrateurs.
 * >>> À ADAPTER : remplacez $_SESSION['user']['role'] par les clés de session
 * >>> utilisées par le reste de votre projet EcoLoop.
 */
function exiger_admin(): void
{
    if (empty($_SESSION['user']) && ECOLOOP_DEMO_ADMIN) {
        $_SESSION['user'] = ['id' => 1, 'nom' => 'Admin EcoLoop', 'role' => 'admin'];
    }
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        header('Location: ' . lien('login.php'));
        exit;
    }
}
