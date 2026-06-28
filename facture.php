<?php
require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$numAchat = trim($_GET['num'] ?? '');
$lignes = $numAchat !== '' ? Achat::getByNumAchat($numAchat) : [];

if (empty($lignes)) {
    $titrePage = 'Facture introuvable';
    require __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-danger">Facture introuvable.</div>';
    echo '<p><a href="factures.php" class="btn btn-secondary">Retour aux factures</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$client = ['nom' => $lignes[0]['nomClient'], 'contact' => $lignes[0]['contactClient']];
$date = $lignes[0]['dateAchat'];
$total = 0;
foreach ($lignes as $l) {
    $total += $l['qte'] * $l['prixVoiture'];
}

$titrePage = 'Facture ' . $numAchat;
require __DIR__ . '/includes/header.php';
?>

<div class="facture-box">
    <div class="facture-header">
        <h1>Facture N°<?= h($numAchat) ?></h1>
        <div class="num-date">Date de facturation : <?= formaterDate($date) ?></div>
    </div>

    <div class="facture-client">
        <div><strong>Nom du Client :</strong> <?= h($client['nom']) ?></div>
        <div><strong>Contact :</strong> <?= h($client['contact']) ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Quantité</th>
                <th>Prix Unitaire</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= h($l['designVoiture']) ?></td>
                    <td><?= (int) $l['qte'] ?></td>
                    <td><?= formaterMontant($l['prixVoiture']) ?></td>
                    <td><?= formaterMontant($l['qte'] * $l['prixVoiture']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" style="text-align:right">Total</td>
                <td><?= formaterMontant($total) ?></td>
            </tr>
        </tfoot>
    </table>

    <p class="facture-mention">
        Arrêté par la présente facture à la somme de <?= nombreEnLettres((int) $total) ?> ariary.
    </p>

    <div class="facture-actions">
        <a href="facture_pdf.php?num=<?= urlencode($numAchat) ?>" class="btn btn-accent">📄 Télécharger en PDF</a>
        <a href="factures.php" class="btn btn-secondary">Retour</a>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
