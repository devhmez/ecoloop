<?php
// Menu actif : on compare la route courante au début de chaque lien
$route = $_GET['r'] ?? '';
$active = function (string ...$prefixes) use ($route): string {
    foreach ($prefixes as $prefix) {
        if ($route === $prefix || strpos($route, $prefix . '/') === 0) {
            return ' class="active"';
        }
    }
    return '';
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c3b2b">
    <title>EcoLoop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="nav">
    <a class="logo" href="index.php"><span class="logo-mark">♻</span> EcoLoop</a>
    <button class="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="main-nav">☰</button>
    <nav id="main-nav">
        <?php if (currentUser()): ?>
            <?php if (currentUser()['role'] === 'admin'): ?>
                <a href="index.php?r=admin/dashboard"<?= $active('admin/dashboard') ?>>Tableau de bord</a>
                <a href="index.php?r=admin/collectes"<?= $active('admin/collectes') ?>>Collectes</a>
                <a href="index.php?r=admin/vehicules"<?= $active('admin/vehicules') ?>>Véhicules</a>
                <a href="index.php?r=admin/users"<?= $active('admin/users', 'admin/form', 'admin/delete') ?>>Utilisateurs</a>
            <?php endif; ?>
            <a href="index.php?r=pickups"<?= $active('pickups') ?>>Mes collectes</a>
            <a href="index.php?r=profile"<?= $active('profile', 'password') ?>>Mon profil</a>
            <form method="post" action="index.php?r=logout" class="inline">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <button class="link">Déconnexion</button>
            </form>
            <span class="me"><span class="avatar"><?= e(initials(currentUser()['name'])) ?></span><span class="me-name"><?= e(currentUser()['name']) ?></span></span>
        <?php else: ?>
            <a href="index.php?r=login"<?= $active('login') ?>>Connexion</a>
            <a class="btn" href="index.php?r=register">Inscription</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php if ($message = flash()): ?>
        <p class="flash <?= e(flashType()) ?>" role="status"><?= e($message) ?></p>
    <?php endif; ?>
