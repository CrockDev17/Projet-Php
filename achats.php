<?php
require_once __DIR__ . '/models/Client.php';
require_once __DIR__ . '/models/Voiture.php';
require_once __DIR__ . '/models/Achat.php';
require_once __DIR__ . '/includes/fonctions.php';

$erreurs = [];
$succes = '';
$action = $_GET['action'] ?? 'liste';

// ---------- Ajout d'un nouvel achat (facture) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer_achat'])) {
    $idcli = trim($_POST['idcli'] ?? '');
    $date  = trim($_POST['dateAchat'] ?? '');
    $idvoitListe = $_POST['idvoit'] ?? [];
    $qteListe    = $_POST['qte'] ?? [];

    $lignes = [];
    foreach ($idvoitListe as $i => $idvoit) {
        $idvoit = trim($idvoit);
        $qte = (int) ($qteListe[$i] ?? 0);
        if ($idvoit !== '' && $qte > 0) {
            $lignes[] = ['idvoit' => $idvoit, 'qte' => $qte];
        }
    }

    if ($idcli === '' || $date === '') {
        $erreurs[] = "Le client et la date sont obligatoires.";
    } elseif (empty($lignes)) {
        $erreurs[] = "Veuillez ajouter au moins une ligne de voiture avec une quantité valide.";
    } else {
        $resultat = Achat::create($idcli, $date, $lignes);
        if (is_string($resultat)) {
            redirigerVers('facture.php?num=' . urlencode($resultat));
        } else {
            $erreurs = $resultat;
        }
    }
    $action = 'ajouter';
}

if ($action === 'supprimer' && isset($_GET['num'])) {
    Achat::deleteFacture($_GET['num']);
    redirigerVers('achats.php?succes=suppr');
}

if (isset($_GET['succes'])) {
    $messages = ['suppr' => 'Facture supprimée et stock restitué.'];
    $succes = $messages[$_GET['succes']] ?? '';
}

$voitures = Voiture::getAll();
$clients = Client::getAll();
$factures = Achat::getNumerosFacture();

$titrePage = 'Achats';
require __DIR__ . '/includes/header.php';
?>

<h1>Gestion des achats</h1>

<?php if ($succes): ?><div class="alert alert-success"><?= h($succes) ?></div><?php endif; ?>
<?php if ($erreurs): ?>
    <div class="alert alert-danger"><ul><?php foreach ($erreurs as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<?php if ($action === 'ajouter'): ?>

    <div class="card">
        <h2 style="margin-top:0">Nouvel achat</h2>

        <?php if (empty($clients)): ?>
            <p>Vous devez d'abord <a href="clients.php?action=ajouter">créer un client</a>.</p>
        <?php elseif (empty($voitures)): ?>
            <p>Vous devez d'abord <a href="voitures.php?action=ajouter">créer une voiture</a>.</p>
        <?php else: ?>

        <form method="post" action="achats.php?action=ajouter" id="form-achat">
            <div class="form-inline">
                <div class="form-row">
                    <label for="idcli">Client</label>
                    <select id="idcli" name="idcli" required>
                        <option value="">-- Choisir un client --</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?= h($c['idcli']) ?>" <?= ($_POST['idcli'] ?? '') === $c['idcli'] ? 'selected' : '' ?>>
                                <?= h($c['nom']) ?> (<?= h($c['idcli']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="dateAchat">Date de l'achat</label>
                    <input type="date" id="dateAchat" name="dateAchat" required
                           value="<?= h($_POST['dateAchat'] ?? date('Y-m-d')) ?>">
                </div>
            </div>

            <h2>Voitures achetées</h2>
            <div id="lignes-conteneur">
                <!-- Les lignes sont injectées par JS, une ligne de départ ci-dessous -->
            </div>
            <button type="button" id="btn-ajouter-ligne" class="btn btn-secondary btn-sm">+ Ajouter une voiture</button>

            <div style="margin-top:1.5rem">
                <button type="submit" name="enregistrer_achat" class="btn btn-primary">Enregistrer l'achat</button>
                <a href="achats.php" class="btn btn-secondary">Annuler</a>
            </div>
        </form>

        <script>
        const voitures = <?= json_encode($voitures, JSON_UNESCAPED_UNICODE) ?>;
        const conteneur = document.getElementById('lignes-conteneur');
        let compteur = 0;

        function creerLigne() {
            const idx = compteur++;
            const div = document.createElement('div');
            div.className = 'repeater-row';
            div.dataset.idx = idx;

            const optionsHtml = voitures.map(v =>
                `<option value="${v.idvoit}">${v.design} — stock: ${v.nombre} — ${Number(v.prix).toLocaleString('fr-FR')} Ar</option>`
            ).join('');

            div.innerHTML = `
                <div class="form-row">
                    <label>Voiture</label>
                    <select name="idvoit[]" required>
                        <option value="">-- Choisir --</option>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="form-row">
                    <label>Quantité</label>
                    <input type="number" name="qte[]" min="1" value="1" required>
                </div>
                <button type="button" class="link-btn btn-retirer">Retirer</button>
            `;

            div.querySelector('.btn-retirer').addEventListener('click', () => {
                if (conteneur.children.length > 1) {
                    div.remove();
                } else {
                    alert("Au moins une ligne est requise.");
                }
            });

            conteneur.appendChild(div);
        }

        document.getElementById('btn-ajouter-ligne').addEventListener('click', creerLigne);

        // Une ligne de départ
        creerLigne();
        </script>

        <?php endif; ?>
    </div>

<?php else: ?>

    <p><a href="achats.php?action=ajouter" class="btn btn-accent">+ Nouvel achat</a></p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>N° Facture</th><th>Date</th><th>Client</th><th>Total</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($factures)): ?>
                    <tr><td colspan="5" class="empty-state">Aucun achat enregistré.</td></tr>
                <?php else: foreach ($factures as $f): ?>
                    <tr>
                        <td><?= h($f['numAchat']) ?></td>
                        <td><?= formaterDate($f['dateAchat']) ?></td>
                        <td><?= h($f['nomClient']) ?></td>
                        <td><?= formaterMontant($f['total']) ?></td>
                        <td class="actions-cell">
                            <a class="btn btn-secondary btn-sm" href="facture.php?num=<?= urlencode($f['numAchat']) ?>">Voir facture</a>
                            <a class="btn btn-danger btn-sm" href="achats.php?action=supprimer&num=<?= urlencode($f['numAchat']) ?>"
                               onclick="return confirm('Supprimer cette facture et restituer le stock ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
