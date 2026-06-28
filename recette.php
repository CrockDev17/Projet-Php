<?php
require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$recette = Achat::recetteParMois();
$totalPeriode = array_sum(array_column($recette, 'total'));
$maxTotal = max(array_column($recette, 'total'));
if ($maxTotal <= 0) {
    $maxTotal = 1; // éviter une division par zéro pour le graphique
}

$titrePage = 'Recette par mois';
require __DIR__ . '/includes/header.php';
?>

<h1>Recette totale accumulée par mois (6 derniers mois)</h1>

<div class="grid-cards">
    <div class="stat-card">
        <div class="stat-label">Total sur les 6 derniers mois</div>
        <div class="stat-value"><?= formaterMontant($totalPeriode) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Moyenne mensuelle</div>
        <div class="stat-value"><?= formaterMontant($totalPeriode / 6) ?></div>
    </div>
</div>

<div class="card">
    <h2 style="margin-top:0">Évolution mensuelle</h2>
    <div style="display:flex; align-items:flex-end; gap:1.5rem; height:220px; padding:1rem 0 0;">
        <?php foreach ($recette as $r): ?>
            <?php $hauteur = max(4, round(($r['total'] / $maxTotal) * 180)); ?>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%;">
                <div style="font-size:0.78rem; color:#6b7280; margin-bottom:4px; text-align:center;">
                    <?= $r['total'] > 0 ? formaterMontant($r['total']) : '—' ?>
                </div>
                <div style="width:100%; max-width:60px; height:<?= $hauteur ?>px; background:linear-gradient(180deg, #2c5a82, #1b3a57); border-radius:6px 6px 0 0;"></div>
                <div style="font-size:0.82rem; margin-top:8px; color:#1f2937; font-weight:600; text-align:center;">
                    <?= h($r['libelle']) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Mois</th>
                <th>Recette totale</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recette as $r): ?>
                <tr>
                    <td><?= h($r['libelle']) ?></td>
                    <td><?= formaterMontant($r['total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>