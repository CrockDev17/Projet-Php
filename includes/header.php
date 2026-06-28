<?php
$pageActuelle = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($titrePage) ? h($titrePage) . ' — ' : '' ?>Gestion Vente Voiture</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="logo">🚗 Gestion Vente Voiture</a>
        <nav>
            <a href="index.php" class="<?= $pageActuelle === 'index.php' ? 'active' : '' ?>">Accueil</a>
            <a href="clients.php" class="<?= $pageActuelle === 'clients.php' ? 'active' : '' ?>">Clients</a>
            <a href="voitures.php" class="<?= $pageActuelle === 'voitures.php' ? 'active' : '' ?>">Voitures</a>
            <a href="achats.php" class="<?= $pageActuelle === 'achats.php' ? 'active' : '' ?>">Achats</a>
            <a href="factures.php" class="<?= $pageActuelle === 'factures.php' ? 'active' : '' ?>">Factures</a>
            <a href="recherche_achats.php" class="<?= $pageActuelle === 'recherche_achats.php' ? 'active' : '' ?>">Recherche</a>
            <a href="recette.php" class="<?= $pageActuelle === 'recette.php' ? 'active' : '' ?>">Recette</a>
        </nav>
    </div>
</header>
<main class="container">
