<?php
require_once __DIR__ . '/models/Client.php';
require_once __DIR__ . '/includes/fonctions.php';

$erreurs = [];
$succes = '';
$action = $_GET['action'] ?? 'liste';
$clientEnEdition = null;

// ---------- Traitement des soumissions de formulaire ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['ajouter'])) {
        $idcli   = trim($_POST['idcli'] ?? '');
        $nom     = trim($_POST['nom'] ?? '');
        $contact = trim($_POST['contact'] ?? '');

        if ($idcli === '' || $nom === '' || $contact === '') {
            $erreurs[] = "Tous les champs sont obligatoires.";
        } elseif (Client::exists($idcli)) {
            $erreurs[] = "Cet identifiant client existe déjà.";
        } else {
            Client::create($idcli, $nom, $contact);
            redirigerVers('clients.php?succes=ajout');
        }
        $action = 'ajouter';
    }

    if (isset($_POST['modifier'])) {
        $idcli   = trim($_POST['idcli'] ?? '');
        $nom     = trim($_POST['nom'] ?? '');
        $contact = trim($_POST['contact'] ?? '');

        if ($nom === '' || $contact === '') {
            $erreurs[] = "Tous les champs sont obligatoires.";
        } else {
            Client::update($idcli, $nom, $contact);
            redirigerVers('clients.php?succes=modif');
        }
        $action = 'modifier';
        $clientEnEdition = ['idcli' => $idcli, 'nom' => $nom, 'contact' => $contact];
    }
}

if ($action === 'supprimer' && isset($_GET['id'])) {
    try {
        Client::delete($_GET['id']);
        redirigerVers('clients.php?succes=suppr');
    } catch (PDOException $e) {
        redirigerVers('clients.php?erreur=fk');
    }
}

if ($action === 'modifier' && isset($_GET['id']) && !$clientEnEdition) {
    $clientEnEdition = Client::getById($_GET['id']);
    if (!$clientEnEdition) {
        $action = 'liste';
    }
}

if (isset($_GET['succes'])) {
    $messages = ['ajout' => 'Client ajouté avec succès.', 'modif' => 'Client modifié avec succès.', 'suppr' => 'Client supprimé avec succès.'];
    $succes = $messages[$_GET['succes']] ?? '';
}
if (isset($_GET['erreur']) && $_GET['erreur'] === 'fk') {
    $erreurs[] = "Impossible de supprimer ce client : il possède des achats enregistrés.";
}

$clients = Client::getAll();
$titrePage = 'Clients';
require __DIR__ . '/includes/header.php';
?>

<h1>Gestion des clients</h1>

<?php if ($succes): ?><div class="alert alert-success"><?= h($succes) ?></div><?php endif; ?>
<?php if ($erreurs): ?>
    <div class="alert alert-danger">
        <ul><?php foreach ($erreurs as $e) echo '<li>' . h($e) . '</li>'; ?></ul>
    </div>
<?php endif; ?>

<?php if ($action === 'ajouter' || $action === 'modifier'): ?>

    <div class="card">
        <h2 style="margin-top:0"><?= $action === 'ajouter' ? 'Ajouter un client' : 'Modifier le client' ?></h2>
        <form method="post" action="clients.php">
            <div class="form-row">
                <label for="idcli">Identifiant client</label>
                <input type="text" id="idcli" name="idcli" required
                    value="<?= h($clientEnEdition['idcli'] ?? '') ?>"
                    <?= $action === 'modifier' ? 'readonly' : '' ?>>
            </div>
            <div class="form-row">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" required value="<?= h($clientEnEdition['nom'] ?? '') ?>">
            </div>
            <div class="form-row">
                <label for="contact">Contact</label>
                <input type="text" id="contact" name="contact" required value="<?= h($clientEnEdition['contact'] ?? '') ?>">
            </div>
            <button type="submit" name="<?= $action === 'ajouter' ? 'ajouter' : 'modifier' ?>" class="btn btn-primary">
                <?= $action === 'ajouter' ? 'Enregistrer' : 'Mettre à jour' ?>
            </button>
            <a href="clients.php" class="btn btn-secondary">Annuler</a>
        </form>
    </div>

<?php else: ?>

    <p><a href="clients.php?action=ajouter" class="btn btn-accent">+ Ajouter un client</a></p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Contact</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clients)): ?>
                    <tr>
                        <td colspan="4" class="empty-state">Aucun client enregistré.</td>
                    </tr>
                    <?php else: foreach ($clients as $c): ?>
                        <tr>
                            <td><?= h($c['idcli']) ?></td>
                            <td><?= h($c['nom']) ?></td>
                            <td><?= h($c['contact']) ?></td>
                            <td class="actions-cell">
                                <a class="btn btn-secondary btn-sm" href="clients.php?action=modifier&id=<?= urlencode($c['idcli']) ?>">Modifier</a>
                                <a class="btn btn-danger btn-sm" href="clients.php?action=supprimer&id=<?= urlencode($c['idcli']) ?>"
                                    onclick="return confirm('Supprimer ce client ?');">Supprimer</a>
                            </td>
                        </tr>
                <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>