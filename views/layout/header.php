<?php
$role = currentUser()['role'] ?? 'visiteur';
$isAdminPage = str_starts_with($_GET['r'] ?? '', 'admin');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EcoLoop</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
</head>
<body>
<header class="nav">
    <a class="logo" href="index.php"><span class="logo-mark">♻</span> EcoLoop</a>
    <button class="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="main-nav">☰</button>

    <?php if (!$isAdminPage): ?>
        <nav id="main-nav">
            <?php if ($role === 'chauffeur'): ?>
                <?= navLink('driver', 'Mes missions') ?>
            <?php elseif ($role !== 'visiteur'): ?>
                <?= navLink('scanner', 'Scanner') ?>
                <?= navLink('report', 'Signaler') ?>
                <?= navLink('pickups', 'Collectes') ?>
                <?= navLink('recompenses', 'Récompenses') ?>
            <?php endif; ?>
            <?= navLink('centres', 'Centres') ?>
            <?= navLink('districts', 'Quartiers', 'district') ?>
            <?php if ($role === 'citoyen'): ?>
                <?= navLink('reviews', 'Avis', 'review') ?>
            <?php endif; ?>
            <?= navLink('ranking', 'Classement') ?>
            <?php if ($role === 'admin'): ?>
                <?= navLink('admin/dashboard', 'Administration') ?>
            <?php endif; ?>
            <?php if ($role === 'visiteur'): ?>
                <?= navLink('login', 'Connexion') ?>
                <a class="btn" href="index.php?r=register">Inscription</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if (currentUser()): ?>
        <div class="nav-user">
            <a class="me" href="index.php?r=profile" title="Mon profil"><span class="avatar"><?= e(initials(currentUser()['name'])) ?></span><span class="me-name"><?= e(currentUser()['name']) ?></span></a>
            <form method="post" action="index.php?r=logout" class="inline">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <button class="link">Déconnexion</button>
            </form>
        </div>
    <?php endif; ?>
</header>

<div class="layout">
<?php if ($isAdminPage): ?>
    <nav id="main-nav" class="sidebar">
        <a href="index.php?r=scanner">← Voir le site</a>
        <?= navLink('admin/dashboard', 'Tableau de bord') ?>
        <span>Utilisateurs</span>
        <?= navLink('admin/users', 'Comptes') ?>
        <?= navLink('admin/citizens', 'Citoyens') ?>
        <?= navLink('admin/districts', 'Quartiers', 'admin/district') ?>
        <?= navLink('admin/reviews', 'Avis', 'admin/review') ?>
        <span>Tri et recyclage</span>
        <?= navLink('admin/scans', 'Scans', 'admin/scan') ?>
        <?= navLink('admin/materiaux', 'Matériaux', 'admin/materiau') ?>
        <?= navLink('admin/centres', 'Centres', 'admin/centre') ?>
        <span>Signalements</span>
        <?= navLink('admin/reports', 'Signalements', 'admin/report') ?>
        <?= navLink('admin/categories', 'Catégories', 'admin/categor') ?>
        <span>Collectes</span>
        <?= navLink('admin/collectes', 'Collectes') ?>
        <?= navLink('admin/vehicules', 'Véhicules') ?>
        <span>Récompenses</span>
        <?= navLink('admin/recompenses', 'Catalogue', 'admin/recompense') ?>
        <?= navLink('admin/echanges', 'Échanges') ?>
    </nav>
<?php endif; ?>
<main>
    <?php if ($message = flash()): ?>
        <p class="flash <?= e(flashType()) ?>" role="status"><?= e($message) ?></p>
    <?php endif; ?>
