<?php
// Petites fonctions utilisées partout dans le site
require_once __DIR__ . '/icons.php';

// Protège un texte avant de l'afficher dans le HTML (contre le XSS)
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Initiales d'un nom pour l'avatar : "Sami Ben Ali" -> "SB"
function initials(string $name): string
{
    $letters = '';
    foreach (array_slice(explode(' ', trim($name)), 0, 2) as $word) {
        $letters .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return $letters;
}

// Adresse d'une page : url('admin.report', ['id' => 'R-2001']) -> index.php?r=admin.report&id=R-2001
function url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(['r' => $route] + $params);
}

// Envoie le navigateur vers une autre page du site
function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

// Garde un message pour la page suivante, ou le récupère une seule fois
function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

// Jeton CSRF : prouve que le formulaire vient bien de notre site
function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function checkCsrf(): void
{
    if (!hash_equals(csrf(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Requête invalide.');
    }
}

// Utilisateur connecté (ou null si personne n'est connecté)
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    if (currentUser() === null) {
        flash("Connecte-toi d'abord.");
        redirect('login');
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (currentUser()['role'] !== 'admin') {
        http_response_code(403);
        exit("Accès réservé à l'administrateur.");
    }
}

// Seul le rôle indiqué peut entrer (ex. requireRole('chauffeur'))
function requireRole(string $role): void
{
    requireLogin();
    if (currentUser()['role'] !== $role) {
        http_response_code(403);
        exit("Accès réservé : $role.");
    }
}

// Affiche une vue entre l'en-tête et le pied de page
function view(string $file, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../views/layout/header.php';
    require __DIR__ . '/../views/' . $file . '.php';
    require __DIR__ . '/../views/layout/footer.php';
}

// ---- Signalements (Waste Report) : pages qui ont leur propre mise en page (gabarit EcoLoop) ----

// Affiche une vue SANS le layout de l'équipe : la vue inclut elle-même son en-tête et son pied de page
function render(string $path, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../views/' . $path . '.php';
}

function logo(int $size = 38, bool $light = false): string
{
    $word = $light ? '<span class="logo-word" style="color:#fff">Eco<span style="color:#A8E063">Loop</span></span>'
                   : '<span class="logo-word">Eco<span style="color:var(--accent-text)">Loop</span></span>';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" role="img" aria-label="EcoLoop logo">'
        . '<rect width="48" height="48" rx="14" fill="#123D35"/>'
        . '<path d="M24 6A18 18 0 0 1 39.6 15" fill="none" stroke="#A8E063" stroke-width="3.6" stroke-linecap="round"/>'
        . '<polygon points="42.1,19.3 43.1,13 36.1,17" fill="#A8E063"/>'
        . '<path d="M24 42A18 18 0 0 1 8.4 33" fill="none" stroke="#2D8C74" stroke-width="3.6" stroke-linecap="round"/>'
        . '<polygon points="5.9,28.7 4.9,35 11.9,31" fill="#2D8C74"/>'
        . '<path d="M17 31c0-9 5-14 14-15 0 9-4 15-12 15-1 0-2 0-2 0z" fill="#A8E063"/>'
        . '<path d="M17.5 30.5 26 22" stroke="#123D35" stroke-width="1.6" stroke-linecap="round" fill="none"/></svg>' . $word;
}

function status_badge(string $status): string
{
    $kind = ['Pending' => 'warn', 'In review' => 'info', 'Assigned' => 'info', 'Resolved' => 'ok'][$status] ?? 'mute';
    return '<span class="badge b-' . $kind . '"><i></i>' . e($status) . '</span>';
}

// $c = un signalement (cat, cat_color, cat_icon) ou une catégorie (nom, couleur, icone)
function cat_badge(array $c, bool $small = false): string
{
    $label = $c['cat'] ?? $c['nom'];
    $color = $c['cat_color'] ?? $c['couleur'];
    $ic    = $c['cat_icon'] ?? $c['icone'];
    return '<span class="cat' . ($small ? ' cat-sm' : '') . '" style="--c:' . e($color) . '">'
        . icon($ic, $small ? 14 : 16) . ' ' . e($label) . '</span>';
}
