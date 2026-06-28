<?php
require_once __DIR__ . '/models/Voiture.php';
require_once __DIR__ . '/includes/fonctions.php';

$erreurs = [];
$succes = '';
$action = $_GET['action'] ?? 'liste';
$voitureEnEdition = null;
$termeRecherche = trim($_GET['q'] ?? '');

// ---------- Traitement des soumissions de formulaire ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['ajouter'])) {
        $idvoit = trim($_POST['idvoit'] ?? '');
        $design = trim($_POST['design'] ?? '');
        $prix   = (int) ($_POST['prix'] ?? 0);
        $nombre = (int) ($_POST['nombre'] ?? 0);

        if ($idvoit === '' || $design === '') {
            $erreurs[] = "L'identifiant et la désignation sont obligatoires.";
        } elseif ($prix <= 0) {
            $erreurs[] = "Le prix doit être supérieur à 0.";
        } elseif ($nombre < 0) {
            $erreurs[] = "Le nombre en stock ne peut pas être négatif.";
        } elseif (Voiture::exists($idvoit)) {
            $erreurs[] = "Cet identifiant voiture existe déjà.";
        } else {
            Voiture::create($idvoit, $design, $prix, $nombre);
            redirigerVers('voitures.php?succes=ajout');
        }
        $action = 'ajouter';
    }

    if (isset($_POST['modifier'])) {
        $idvoit = trim($_POST['idvoit'] ?? '');
        $design = trim($_POST['design'] ?? '');
        $prix   = (int) ($_POST['prix'] ?? 0);
        $nombre = (int) ($_POST['nombre'] ?? 0);

        if ($design === '' || $prix <= 0 || $nombre < 0) {
            $erreurs[] = "Merci de vérifier les champs saisis.";
        } else {
            Voiture::update($idvoit, $design, $prix, $nombre);
            redirigerVers('voitures.php?succes=modif');
        }
        $action = 'modifier';
        $voitureEnEdition = ['idvoit' => $idvoit, 'design' => $design, 'prix' => $prix, 'nombre' => $nombre];
    }
}

if ($action === 'supprimer' && isset($_GET['id'])) {
    try {
        Voiture::delete($_GET['id']);
        redirigerVers('voitures.php?succes=suppr');
    } catch (PDOException $e) {
        redirigerVers('voitures.php?erreur=fk');
    }
}

if ($action === 'modifier' && isset($_GET['id']) && !$voitureEnEdition) {
    $voitureEnEdition = Voiture::getById($_GET['id']);
    if (!$voitureEnEdition) {
        $action = 'liste';
    }
}

if (isset($_GET['succes'])) {
    $messages = ['ajout' => 'Voiture ajoutée avec succès.', 'modif' => 'Voiture modifiée avec succès.', 'suppr' => 'Voiture supprimée avec succès.'];
    $succes = $messages[$_GET['succes']] ?? '';
}
if (isset($_GET['erreur']) && $_GET['erreur'] === 'fk') {
    $erreurs[] = "Impossible de supprimer cette voiture : elle est référencée dans des achats.";
}

// ---------- Liste ou résultat de recherche (LIKE sur id ou désignation) ----------
$voitures = ($termeRecherche !== '') ? Voiture::search($termeRecherche) : Voiture::getAll();

$titrePage = 'Voitures';
require __DIR__ . '/includes/header.php';
?>

<h1>Gestion des voitures</h1>

<?php if ($succes): ?><div class="alert alert-success"><?= h($succes) ?></div><?php endif; ?>
<?php if ($erreurs): ?>
    <div class="alert alert-danger"><ul><?php foreach ($erreurs as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<?php if ($action === 'ajouter' || $action === 'modifier'): ?>

    <div class="card">
        <h2 style="margin-top:0"><?= $action === 'ajouter' ? 'Ajouter une voiture' : 'Modifier la voiture' ?></h2>
        <form method="post" action="voitures.php">
            <div class="form-row">
                <label for="idvoit">Identifiant voiture</label>
                <input type="text" id="idvoit" name="idvoit" required
                       value="<?= h($voitureEnEdition['idvoit'] ?? '') ?>"
                       <?= $action === 'modifier' ? 'readonly' : '' ?>>
            </div>
            <div class="form-row">
                <label for="design">Désignation</label>
                <input type="text" id="design" name="design" required value="<?= h($voitureEnEdition['design'] ?? '') ?>">
            </div>
            <div class="form-row">
                <label for="prix">Prix unitaire (Ar)</label>
                <input type="number" id="prix" name="prix" min="1" required value="<?= h((string)($voitureEnEdition['prix'] ?? '')) ?>">
            </div>
            <div class="form-row">
                <label for="nombre">Nombre en stock</label>
                <input type="number" id="nombre" name="nombre" min="0" required value="<?= h((string)($voitureEnEdition['nombre'] ?? '')) ?>">
            </div>
            <button type="submit" name="<?= $action === 'ajouter' ? 'ajouter' : 'modifier' ?>" class="btn btn-primary">
                <?= $action === 'ajouter' ? 'Enregistrer' : 'Mettre à jour' ?>
            </button>
            <a href="voitures.php" class="btn btn-secondary">Annuler</a>
        </form>
    </div>

<?php else: ?>

    <div class="card">
        <form method="get" action="voitures.php" class="form-inline">
            <div class="form-row">
                <label for="q">Rechercher par id ou désignation</label>
                <input type="text" id="q" name="q" placeholder="Ex : MITSUBISHI ou V001" value="<?= h($termeRecherche) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Rechercher</button>
            <?php if ($termeRecherche !== ''): ?>
                <a href="voitures.php" class="btn btn-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <p><a href="voitures.php?action=ajouter" class="btn btn-accent">+ Ajouter une voiture</a></p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Désignation</th><th>Prix unitaire</th><th>Stock</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($voitures)): ?>
                    <tr><td colspan="5" class="empty-state">Aucune voiture trouvée.</td></tr>
                <?php else: foreach ($voitures as $v): ?>
                    <tr>
                        <td><?= h($v['idvoit']) ?></td>
                        <td><?= h($v['design']) ?></td>
                        <td><?= formaterMontant($v['prix']) ?></td>
                        <td>
                            <span class="badge <?= $v['nombre'] <= 2 ? 'badge-low' : 'badge-ok' ?>">
                                <?= (int) $v['nombre'] ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <a class="btn btn-secondary btn-sm" href="voitures.php?action=modifier&id=<?= urlencode($v['idvoit']) ?>">Modifier</a>
                            <a class="btn btn-danger btn-sm" href="voitures.php?action=supprimer&id=<?= urlencode($v['idvoit']) ?>"
                               onclick="return confirm('Supprimer cette voiture ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
