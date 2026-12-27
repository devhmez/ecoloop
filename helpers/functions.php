<?php
require_once __DIR__ . '/icons.php';

function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function initials(string $name): string
{
    $letters = '';
    foreach (array_slice(explode(' ', trim($name)), 0, 2) as $word) {
        $letters .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return $letters;
}

function redirect(string $route): never
{
    header('Location: index.php?r=' . $route);
    exit;
}

function flash(?string $message = null, string $type = 'ok'): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
        return null;
    }
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function flashType(): string
{
    $type = $_SESSION['flash_type'] ?? 'ok';
    unset($_SESSION['flash_type']);
    return $type;
}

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
    $user = User::find(currentUser()['id']);
    if ($user === null || $user['status'] === 'suspendu') {
        unset($_SESSION['user']);
        flash("Ton compte n'est plus actif.", 'error');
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

function requireRole(string $role): void
{
    requireLogin();
    if (currentUser()['role'] !== $role) {
        http_response_code(403);
        exit('Accès réservé : ' . $role . '.');
    }
}

function view(string $file, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../views/layout/header.php';
    require __DIR__ . '/../views/' . $file . '.php';
    require __DIR__ . '/../views/layout/footer.php';
}
function shortName(string $name): string
{
    $parts = explode(' ', trim($name));
    return count($parts) > 1 ? $parts[0] . ' ' . mb_strtoupper(mb_substr($parts[1], 0, 1)) . '.' : $parts[0];
}

function navLink(string $route, string $label, string $prefix = ''): string
{
    $page = $_GET['r'] ?? '';
    if ($prefix === '') {
        $prefix = $route;
    }
    $class = str_starts_with($page, $prefix) ? 'active' : '';
    return '<a class="' . $class . '" href="index.php?r=' . $route . '">' . $label . '</a>';
}

function stars(int $note): string
{
    return str_repeat('★', $note) . str_repeat('☆', 5 - $note);
}

function formatPoints($number): string
{
    return number_format((int) $number, 0, ',', ' ');
}
