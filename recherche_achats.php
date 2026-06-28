<?php
require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$dateDebut = trim($_GET['debut'] ?? '');
$dateFin   = trim($_GET['fin'] ?? '');
$resultats = [];
$erreurs = [];
$aRecherche = false;

if ($dateDebut !== '' && $dateFin !== '') {
    $aRecherche = true;
    if ($dateDebut > $dateFin) {
        $erreurs[] = "La date de début doit être antérieure ou égale à la date de fin.";
    } else {
        $resultats = Achat::searchEntreDates($dateDebut, $dateFin);
    }
}

$totalPeriode = array_sum(array_column($resultats, 'totalLigne'));

$titrePage = 'Recherche d\'achats';
require __DIR__ . '/includes/header.php';
?>

<h1>Recherche d'achats entre deux dates</h1>

<div class="card">
    <form method="get" action="recherche_achats.php" class="form-inline">
        <div class="form-row">
            <label for="debut">Date de début</label>
            <input type="date" id="debut" name="debut" required value="<?= h($dateDebut) ?>">
        </div>
        <div class="form-row">
            <label for="fin">Date de fin</label>
            <input type="date" id="fin" name="fin" required value="<?= h($dateFin) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <?php if ($aRecherche): ?>
            <a href="recherche_achats.php" class="btn btn-secondary">Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($erreurs): ?>
    <div class="alert alert-danger"><ul><?php foreach ($erreurs as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<?php if ($aRecherche && empty($erreurs)): ?>

    <div class="grid-cards">
        <div class="stat-card">
            <div class="stat-label">Lignes d'achat trouvées</div>
            <div class="stat-value"><?= count($resultats) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total de la période</div>
            <div class="stat-value"><?= formaterMontant($totalPeriode) ?></div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>N° Facture</th><th>Date</th><th>Client</th><th>Voiture</th><th>Qté</th><th>Total ligne</th></tr>
            </thead>
            <tbody>
                <?php if (empty($resultats)): ?>
                    <tr><td colspan="6" class="empty-state">Aucun achat trouvé sur cette période.</td></tr>
                <?php else: foreach ($resultats as $r): ?>
                    <tr>
                        <td><a href="facture.php?num=<?= urlencode($r['numAchat']) ?>"><?= h($r['numAchat']) ?></a></td>
                        <td><?= formaterDate($r['dateAchat']) ?></td>
                        <td><?= h($r['nomClient']) ?></td>
                        <td><?= h($r['designVoiture']) ?></td>
                        <td><?= (int) $r['qte'] ?></td>
                        <td><?= formaterMontant($r['totalLigne']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
