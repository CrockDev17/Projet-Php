<?php
require_once __DIR__ . '/../config/database.php';

class Client
{
    /**
     * Récupère tous les clients, triés par nom.
     */
    public static function getAll(): array
    {
        $pdo = getConnexion();
        $stmt = $pdo->query("SELECT * FROM client ORDER BY nom ASC");
        return $stmt->fetchAll();
    }

    /**
     * Récupère un client par son id.
     */
    public static function getById(string $idcli): ?array
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare("SELECT * FROM client WHERE idcli = :idcli");
        $stmt->execute(['idcli' => $idcli]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Crée un nouveau client.
     */
    public static function create(string $idcli, string $nom, string $contact): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "INSERT INTO client (idcli, nom, contact) VALUES (:idcli, :nom, :contact)"
        );
        return $stmt->execute([
            'idcli'   => $idcli,
            'nom'     => $nom,
            'contact' => $contact,
        ]);
    }

    /**
     * Met à jour un client existant.
     */
    public static function update(string $idcli, string $nom, string $contact): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare(
            "UPDATE client SET nom = :nom, contact = :contact WHERE idcli = :idcli"
        );
        return $stmt->execute([
            'idcli'   => $idcli,
            'nom'     => $nom,
            'contact' => $contact,
        ]);
    }

    /**
     * Supprime un client (impossible s'il a des achats, à cause de la FK RESTRICT).
     */
    public static function delete(string $idcli): bool
    {
        $pdo = getConnexion();
        $stmt = $pdo->prepare("DELETE FROM client WHERE idcli = :idcli");
        return $stmt->execute(['idcli' => $idcli]);
    }

    /**
     * Vérifie si un id client existe déjà.
     */
    public static function exists(string $idcli): bool
    {
        return self::getById($idcli) !== null;
    }
}
