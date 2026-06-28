<?php
/**
 * Génère la facture au format PDF en utilisant dompdf.
 *
 * Pré-requis : exécuter `composer install` à la racine du projet
 * pour installer la librairie dompdf/dompdf (voir composer.json et README.md).
 */

require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$autoload = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    die(
        "La librairie dompdf n'est pas installée.<br>" .
        "Exécutez la commande suivante dans le dossier du projet :<br>" .
        "<code>composer require dompdf/dompdf</code><br>" .
        "Voir le fichier README.md pour plus de détails."
    );
}
require_once $autoload;

use Dompdf\Dompdf;
use Dompdf\Options;

$numAchat = trim($_GET['num'] ?? '');
$lignes = $numAchat !== '' ? Achat::getByNumAchat($numAchat) : [];

if (empty($lignes)) {
    http_response_code(404);
    die("Facture introuvable.");
}

$client = ['nom' => $lignes[0]['nomClient'], 'contact' => $lignes[0]['contactClient']];
$date = $lignes[0]['dateAchat'];
$total = 0;
foreach ($lignes as $l) {
    $total += $l['qte'] * $l['prixVoiture'];
}

// ---------- Construction du HTML de la facture (mise en page sobre, adaptée à dompdf) ----------
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 13px; }
    .header { text-align: center; border-bottom: 2px solid #1b3a57; padding-bottom: 12px; margin-bottom: 20px; }
    .header h1 { margin: 0; color: #1b3a57; font-size: 20px; }
    .header .sous-titre { color: #6b7280; font-size: 12px; margin-top: 4px; }
    .client-info { margin-bottom: 20px; }
    .client-info strong { color: #1b3a57; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #1b3a57; color: #fff; text-align: left; padding: 8px 10px; font-size: 11px; text-transform: uppercase; }
    td { padding: 7px 10px; border-bottom: 1px solid #e0e4e8; }
    tfoot td { font-weight: bold; font-size: 14px; border-top: 2px solid #1b3a57; }
    .mention { margin-top: 24px; font-style: italic; color: #6b7280; font-size: 12px; }
    .text-right { text-align: right; }
</style>
</head>
<body>
    <div class="header">
        <h1>Facture N&deg;<?= h($numAchat) ?></h1>
        <div class="sous-titre">Date de facturation : <?= formaterDate($date) ?></div>
    </div>

    <div class="client-info">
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
                <td colspan="3" class="text-right">Total</td>
                <td><?= formaterMontant($total) ?></td>
            </tr>
        </tfoot>
    </table>

    <p class="mention">
        Arrêté par la présente facture à la somme de <?= nombreEnLettres((int) $total) ?> ariary.
    </p>
</body>
</html>
<?php
$html = ob_get_clean();

// ---------- Génération du PDF ----------
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream('facture_' . $numAchat . '.pdf', ['Attachment' => false]);
