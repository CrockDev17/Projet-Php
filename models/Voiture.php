<?php
require_once __DIR__ . '/../config/database.php';

class Voiture
{
    /**
     * Récupère toutes les voitures.
     */
    public static function getAll(): array
    {
        $pdo = getConnexion();
        $stmt = $pdo->query("SELECT * FROM voiture ORDER BY design ASC");
        return $stmt->fetchAll();
    }

    /**
     * Récupère une voiture par son id.
     */
    public static function getById(string $idvoit): ?array
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare("SELECT * FROM voiture WHERE idvoit = :idvoit");
        $stmt->execute(['idvoit' => $idvoit]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Recherche une voiture par id OU par désignation, en utilisant LIKE.
     * Le terme recherché peut correspondre partiellement à l'id ou au design.
     */
    public static function search(string $terme): array
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "SELECT * FROM voiture
             WHERE idvoit LIKE :terme1 OR design LIKE :terme2
             ORDER BY design ASC"
        );
        $motif = '%' . $terme . '%';
        $stmt->execute(['terme1' => $motif, 'terme2' => $motif]);
        return $stmt->fetchAll();
    }

    /**
     * Crée une nouvelle voiture.
     */
    public static function create(string $idvoit, string $design, int $prix, int $nombre): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "INSERT INTO voiture (idvoit, design, prix, nombre)
             VALUES (:idvoit, :design, :prix, :nombre)"
        );
        return $stmt->execute([
            'idvoit' => $idvoit,
            'design' => $design,
            'prix'   => $prix,
            'nombre' => $nombre,
        ]);
    }

    /**
     * Met à jour une voiture existante.
     */
    public static function update(string $idvoit, string $design, int $prix, int $nombre): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "UPDATE voiture SET design = :design, prix = :prix, nombre = :nombre
             WHERE idvoit = :idvoit"
        );
        return $stmt->execute([
            'idvoit' => $idvoit,
            'design' => $design,
            'prix'   => $prix,
            'nombre' => $nombre,
        ]);
    }

    /**
     * Supprime une voiture.
     */
    public static function delete(string $idvoit): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare("DELETE FROM voiture WHERE idvoit = :idvoit");
        return $stmt->execute(['idvoit' => $idvoit]);
    }

    /**
     * Vérifie si un id voiture existe déjà.
     */
    public static function exists(string $idvoit): bool
    {
        return self::getById($idvoit) !== null;
    }

    /**
     * Diminue le stock disponible d'une voiture après un achat.
     * Retourne false si le stock est insuffisant.
     */
    public static function decrementerStock(string $idvoit, int $qte): bool
    {
        $pdo = getConnexion();

        $voiture = self::getById($idvoit);
        if (!$voiture || $voiture['nombre'] < $qte) {
            return false;
        }

        $stmt = $pdo->prepare(
            "UPDATE voiture SET nombre = nombre - :qte1 WHERE idvoit = :idvoit AND nombre >= :qte2"
        );
        $stmt->execute(['qte1' => $qte, 'idvoit' => $idvoit, 'qte2' => $qte]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Ré-augmente le stock (utile en cas de suppression/annulation d'un achat).
     */
    public static function incrementerStock(string $idvoit, int $qte): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "UPDATE voiture SET nombre = nombre + :qte WHERE idvoit = :idvoit"
        );
        return $stmt->execute(['qte' => $qte, 'idvoit' => $idvoit]);
    }
}
