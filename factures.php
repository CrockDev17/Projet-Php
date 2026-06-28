<?php
require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$factures = Achat::getNumerosFacture();
$titrePage = 'Factures';
require __DIR__ . '/includes/header.php';
?>

<h1>Liste des factures</h1>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>N° Facture</th><th>Date</th><th>Client</th><th>Total</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php if (empty($factures)): ?>
                <tr><td colspan="5" class="empty-state">Aucune facture émise pour le moment.</td></tr>
            <?php else: foreach ($factures as $f): ?>
                <tr>
                    <td><?= h($f['numAchat']) ?></td>
                    <td><?= formaterDate($f['dateAchat']) ?></td>
                    <td><?= h($f['nomClient']) ?></td>
                    <td><?= formaterMontant($f['total']) ?></td>
                    <td class="actions-cell">
                        <a class="btn btn-primary btn-sm" href="facture.php?num=<?= urlencode($f['numAchat']) ?>">Voir</a>
                        <a class="btn btn-accent btn-sm" href="facture_pdf.php?num=<?= urlencode($f['numAchat']) ?>">PDF</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
