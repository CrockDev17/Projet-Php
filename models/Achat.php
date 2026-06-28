<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Voiture.php';

class Achat
{
    /**
     * Récupère toutes les lignes d'achat, jointes au client et à la voiture.
     */
    public static function getAll(): array
    {
        $pdo = getConnexion();
        $sql = "SELECT a.*, c.nom AS nomClient, v.design AS designVoiture, v.prix AS prixVoiture
                FROM achat a
                JOIN client c  ON a.idcli  = c.idcli
                JOIN voiture v ON a.idvoit = v.idvoit
                ORDER BY a.dateAchat DESC, a.numAchat DESC";
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * Récupère toutes les lignes d'une facture (numAchat) donnée.
     */
    public static function getByNumAchat(string $numAchat): array
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "SELECT a.*, c.nom AS nomClient, c.contact AS contactClient,
                    v.design AS designVoiture, v.prix AS prixVoiture
             FROM achat a
             JOIN client c  ON a.idcli  = c.idcli
             JOIN voiture v ON a.idvoit = v.idvoit
             WHERE a.numAchat = :numAchat"
        );
        $stmt->execute(['numAchat' => $numAchat]);
        return $stmt->fetchAll();
    }

    /**
     * Liste des numéros de facture distincts (pour affichage / sélection).
     */
    public static function getNumerosFacture(): array
    {
        $pdo = getConnexion();
        $sql = "SELECT a.numAchat, MIN(a.dateAchat) AS dateAchat, c.nom AS nomClient,
                       SUM(a.qte * v.prix) AS total
                FROM achat a
                JOIN client c  ON a.idcli  = c.idcli
                JOIN voiture v ON a.idvoit = v.idvoit
                GROUP BY a.numAchat, c.nom
                ORDER BY dateAchat DESC, a.numAchat DESC";
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * Génère le prochain numéro de facture sous la forme A0001, A0002, ...
     */
    public static function genererNumAchat(): string
    {
        $pdo = getConnexion();
        $stmt = $pdo->query("SELECT numAchat FROM achat ORDER BY numAchat DESC LIMIT 1");
        $dernier = $stmt->fetchColumn();

        if (!$dernier) {
            return 'A0001';
        }

        $num = (int) substr($dernier, 1) + 1;
        return 'A' . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Crée un achat (une facture) avec une ou plusieurs lignes de voitures.
     * $lignes = [ ['idvoit' => 'V001', 'qte' => 1], ['idvoit' => 'V002', 'qte' => 2], ... ]
     *
     * Utilise une transaction : si une ligne échoue (stock insuffisant), tout est annulé.
     *
     * @return string|array Le numéro de facture créé en cas de succès, ou un tableau d'erreurs.
     */
    public static function create(string $idcli, string $date, array $lignes)
    {
        $pdo = getConnexion();
        $erreurs = [];

        // Validation préalable du stock pour toutes les lignes
        foreach ($lignes as $ligne) {
            $voiture = Voiture::getById($ligne['idvoit']);
            if (!$voiture) {
                $erreurs[] = "Voiture introuvable : " . $ligne['idvoit'];
                continue;
            }
            if ($voiture['nombre'] < $ligne['qte']) {
                $erreurs[] = "Stock insuffisant pour " . $voiture['design'] .
                             " (disponible : " . $voiture['nombre'] . ", demandé : " . $ligne['qte'] . ")";
            }
        }

        if (!empty($erreurs)) {
            return $erreurs;
        }

        $numAchat = self::genererNumAchat();

        try {
            $pdo->beginTransaction();

            $stmtInsert = $pdo->prepare(
                "INSERT INTO achat (numAchat, idcli, idvoit, dateAchat, qte)
                 VALUES (:numAchat, :idcli, :idvoit, :dateAchat, :qte)"
            );

            foreach ($lignes as $ligne) {
                $stmtInsert->execute([
                    'numAchat'  => $numAchat,
                    'idcli'     => $idcli,
                    'idvoit'    => $ligne['idvoit'],
                    'dateAchat' => $date,
                    'qte'       => $ligne['qte'],
                ]);

                // Diminue le stock de la voiture (NB du sujet)
                $ok = Voiture::decrementerStock($ligne['idvoit'], (int) $ligne['qte']);
                if (!$ok) {
                    throw new Exception("Stock insuffisant pour " . $ligne['idvoit']);
                }
            }

            $pdo->commit();
            return $numAchat;
        } catch (Exception $e) {
            $pdo->rollBack();
            return ["Erreur lors de l'enregistrement de l'achat : " . $e->getMessage()];
        }
    }

    /**
     * Met à jour la quantité d'une ligne d'achat précise, en réajustant le stock.
     */
    public static function updateLigne(string $numAchat, string $idvoit, int $nouvelleQte): bool
    {
        $pdo = getConnexion();

        $stmt = $pdo->prepare(
            "SELECT qte FROM achat WHERE numAchat = :numAchat AND idvoit = :idvoit"
        );
        $stmt->execute(['numAchat' => $numAchat, 'idvoit' => $idvoit]);
        $ancienneQte = (int) $stmt->fetchColumn();

        $diff = $nouvelleQte - $ancienneQte; // positif = on enlève plus de stock

        $voiture = Voiture::getById($idvoit);
        if ($diff > 0 && $voiture['nombre'] < $diff) {
            return false; // stock insuffisant pour l'augmentation
        }

        try {
            $pdo->beginTransaction();

            $stmtUpdate = $pdo->prepare(
                "UPDATE achat SET qte = :qte WHERE numAchat = :numAchat AND idvoit = :idvoit"
            );
            $stmtUpdate->execute([
                'qte'      => $nouvelleQte,
                'numAchat' => $numAchat,
                'idvoit'   => $idvoit,
            ]);

            if ($diff > 0) {
                Voiture::decrementerStock($idvoit, $diff);
            } elseif ($diff < 0) {
                Voiture::incrementerStock($idvoit, abs($diff));
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }

    /**
     * Supprime une ligne d'achat et restitue le stock correspondant.
     */
    public static function deleteLigne(string $numAchat, string $idvoit): bool
    {
        $pdo = getConnexion();

        $stmt = $pdo->prepare(
            "SELECT qte FROM achat WHERE numAchat = :numAchat AND idvoit = :idvoit"
        );
        $stmt->execute(['numAchat' => $numAchat, 'idvoit' => $idvoit]);
        $qte = $stmt->fetchColumn();

        if ($qte === false) {
            return false;
        }

        try {
            $pdo->beginTransaction();

            $stmtDelete = $pdo->prepare(
                "DELETE FROM achat WHERE numAchat = :numAchat AND idvoit = :idvoit"
            );
            $stmtDelete->execute(['numAchat' => $numAchat, 'idvoit' => $idvoit]);

            Voiture::incrementerStock($idvoit, (int) $qte);

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }

    /**
     * Supprime une facture entière (toutes ses lignes) et restitue le stock.
     */
    public static function deleteFacture(string $numAchat): bool
    {
        $lignes = self::getByNumAchat($numAchat);
        foreach ($lignes as $ligne) {
            self::deleteLigne($numAchat, $ligne['idvoit']);
        }
        return true;
    }

    /**
     * Recherche les achats effectués entre deux dates (incluses).
     */
    public static function searchEntreDates(string $dateDebut, string $dateFin): array
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "SELECT a.*, c.nom AS nomClient, v.design AS designVoiture, v.prix AS prixVoiture,
                    (a.qte * v.prix) AS totalLigne
             FROM achat a
             JOIN client c  ON a.idcli  = c.idcli
             JOIN voiture v ON a.idvoit = v.idvoit
             WHERE a.dateAchat BETWEEN :debut AND :fin
             ORDER BY a.dateAchat ASC, a.numAchat ASC"
        );
        $stmt->execute(['debut' => $dateDebut, 'fin' => $dateFin]);
        return $stmt->fetchAll();
    }

    /**
     * Recette totale accumulée par mois, sur les 6 derniers mois (mois courant inclus).
     * Retourne un tableau ordonné chronologiquement avec un total à 0 pour les mois sans vente.
     */
    public static function recetteParMois(): array
    {
        $pdo = getConnexion();

        $sql = "SELECT DATE_FORMAT(a.dateAchat, '%Y-%m') AS mois,
                       SUM(a.qte * v.prix) AS total
                FROM achat a
                JOIN voiture v ON a.idvoit = v.idvoit
                WHERE a.dateAchat >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
                GROUP BY mois
                ORDER BY mois ASC";
        $stmt = $pdo->query($sql);
        $resultats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // ['2026-01' => total, ...]

        // Construire les 6 derniers mois (y compris ceux à 0) pour un affichage complet
        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];

        $liste = [];
        for ($i = 5; $i >= 0; $i--) {
            $timestamp = strtotime("first day of -$i month");
            $cle = date('Y-m', $timestamp);
            $liste[] = [
                'cle'   => $cle,
                'libelle' => $moisNoms[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp),
                'total' => isset($resultats[$cle]) ? (float) $resultats[$cle] : 0.0,
            ];
        }

        return $liste;
    }
}
