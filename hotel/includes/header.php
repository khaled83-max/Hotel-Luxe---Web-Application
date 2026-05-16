<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hôtel Le Grand Palais – Luxe & Élégance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-logo">
        <span class="logo-ornament">✦</span>
        <span class="logo-text">Le Grand Palais</span>
        <span class="logo-ornament">✦</span>
    </div>
    <ul class="nav-links">
        <li><a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Accueil</a></li>
        <li><a href="chambres.php" class="<?= $current_page === 'chambres.php' ? 'active' : '' ?>">Chambres</a></li>
        <li><a href="reservation.php" class="<?= $current_page === 'reservation.php' ? 'active' : '' ?>">Réserver</a></li>
        <li><a href="reservation.php" class="btn-reserve">Réservation</a></li>
    </ul>
    <button class="nav-toggle" onclick="toggleMenu()">&#9776;</button>
</nav>
