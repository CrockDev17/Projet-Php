<?php
require_once __DIR__ . '/models/Client.php';
require_once __DIR__ . '/models/Voiture.php';
require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$nbClients = count(Client::getAll());
$voitures  = Voiture::getAll();
$nbVoituresModeles = count($voitures);
$stockTotal = array_sum(array_column($voitures, 'nombre'));
$nbFactures = count(Achat::getNumerosFacture());

$recette = Achat::recetteParMois();
$recetteMoisCourant = end($recette)['total'];

$titrePage = 'Accueil';
require __DIR__ . '/includes/header.php';
?>

<h1>Tableau de bord</h1>

<div class="grid-cards">
    <div class="stat-card">
        <div class="stat-label">Clients enregistrés</div>
        <div class="stat-value"><?= $nbClients ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Modèles de voiture</div>
        <div class="stat-value"><?= $nbVoituresModeles ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Voitures en stock</div>
        <div class="stat-value"><?= $stockTotal ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Factures émises</div>
        <div class="stat-value"><?= $nbFactures ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Recette du mois en cours</div>
        <div class="stat-value"><?= formaterMontant($recetteMoisCourant) ?></div>
    </div>
</div>

<div class="card">
    <h2 style="margin-top:0">Accès rapide</h2>
    <p>
        <a class="btn btn-primary" href="achats.php?action=ajouter">+ Nouvel achat</a>
        <a class="btn btn-secondary" href="clients.php">Gérer les clients</a>
        <a class="btn btn-secondary" href="voitures.php">Gérer les voitures</a>
        <a class="btn btn-secondary" href="factures.php">Voir les factures</a>
    </p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
