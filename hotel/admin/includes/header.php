<?php
$admin_page_title = $admin_page_title ?? 'Administration';
$admin_active     = $admin_active ?? '';

$admin_nav_active = function (string $page) use ($admin_active): string {
    return $page === $admin_active ? ' active' : '';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($admin_page_title) ?> — Le Grand Palais</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

<nav class="navbar admin-navbar">
    <div class="nav-logo">
        <span class="logo-ornament">✦</span>
        <span class="logo-text">Le Grand Palais</span>
        <span class="logo-ornament">Administration</span>
    </div>
    <ul class="nav-links">
        <li><a href="dashboard.php" class="nav-admin-link<?= $admin_nav_active('dashboard') ?>">Tableau de bord</a></li>
        <li><a href="reservations.php" class="nav-admin-link<?= $admin_nav_active('reservations') ?>">Réservations</a></li>
        <li><a href="chambres.php" class="nav-admin-link<?= $admin_nav_active('chambres') ?>">Chambres</a></li>
        <li><a href="employes.php" class="nav-admin-link<?= $admin_nav_active('employes') ?>">Employés</a></li>
        <li><a href="../index.php" class="nav-admin-link">Site public</a></li>
        <li><a href="logout.php" class="nav-admin-link nav-admin-logout">Déconnexion</a></li>
    </ul>
</nav>
