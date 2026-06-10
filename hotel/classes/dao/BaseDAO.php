<?php

/**
 * Classe abstraite BaseDAO
 * Contient les méthodes communes pour tous les DAOs de notre projet qui les autres sous claasse vont heritont //    C'est un pattern de conception (pas une technologie), une façon d'organiser son code.
*Isoler tout le code SQL dans des classes dédiées, séparées du reste de l'application. //  DAO = Data Access Object
 */
abstract class BaseDAO {
    protected $pdo;
    protected $table;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère tous les enregistrements
     */
    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM {$this->table}");
        return $stmt->fetchAll();
    }

    /**
     * Récupère un enregistrement par ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Compte les enregistrements selon une condition
     */
    public function count($condition = "") {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        if ($condition) {
            $sql .= " WHERE {$condition}";
        }
        return $this->pdo->query($sql)->fetchColumn();
    }

    /**
     * Supprime un enregistrement par ID
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Exécute une requête personnalisée
     */
    protected function executeQuery($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
?>
