<?php

require_once __DIR__ . '/BaseDAO.php';
require_once __DIR__ . '/../models/Chambre.php';

/**
 * DAO pour la gestion des Chambres
 */
class ChambreDAO extends BaseDAO {
    protected $table = 'chambres';

    /**
     * Récupère toutes les chambres disponibles   chambres disponibles triées par prix
     */
    public function getAllAvailable() {
        $stmt = $this->pdo->query("SELECT * FROM {$this->table} WHERE disponible = 1 ORDER BY prix ASC");
        return $stmt->fetchAll();
    }

    /**
     * Récupère une chambre par ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        return $data ? new Chambre($data) : null;
    }

    /**
     * Récupère les chambres par type     filtre par type (simple, double, suite…)
     */    
    public function getByType($type) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE type = ? AND disponible = 1 ORDER BY prix ASC");
        $stmt->execute([$type]);
        return $stmt->fetchAll();
    }

    /**
     * Ajoute une nouvelle chambre    INSERT via un objet Chambre
     */
    public function add(Chambre $chambre) {
        $sql = "INSERT INTO {$this->table} (nom, type, description, prix, capacite, disponible, amenities) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $chambre->nom,
            $chambre->type,
            $chambre->description,
            $chambre->prix,
            $chambre->capacite,
            $chambre->disponible,
            $chambre->amenities
        ]);
    }

    /**
     * Met à jour une chambre       UPDATE via un objet Chambre
     */
    public function update(Chambre $chambre) {
        $sql = "UPDATE {$this->table} SET nom=?, type=?, description=?, prix=?, capacite=?, disponible=?, amenities=? WHERE id=?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $chambre->nom,
            $chambre->type,
            $chambre->description,
            $chambre->prix,
            $chambre->capacite,
            $chambre->disponible,
            $chambre->amenities,
            $chambre->id
        ]);
    }

    /**
     * Vérifie la disponibilité d'une chambre
     */
    public function checkAvailability($chambre_id, $date_arrivee, $date_depart) {
        $sql = "SELECT COUNT(*) FROM reservations 
                WHERE chambre_id = ? 
                AND statut IN ('en_attente', 'confirmee')
                AND (
                    (date_arrivee <= ? AND date_depart > ?)
                    OR (date_arrivee < ? AND date_depart >= ?)
                    OR (date_arrivee >= ? AND date_depart <= ?)
                )";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$chambre_id, $date_depart, $date_arrivee, $date_depart, $date_arrivee, $date_arrivee, $date_depart]);
        return $stmt->fetchColumn() == 0;
    }

    /**
     * Récupère le prix total d'une réservation      calcule prix × nombre de nuits via DateTime::diff()
     */
    public function getPrixTotal($chambre_id, $date_arrivee, $date_depart) {
        $stmt = $this->pdo->prepare("SELECT prix FROM {$this->table} WHERE id = ?");
        $stmt->execute([$chambre_id]);
        $prix = $stmt->fetchColumn();
        
        $debut = new DateTime($date_arrivee);
        $fin   = new DateTime($date_depart);
        $nuits = $debut->diff($fin)->days;
        
        return $prix * $nuits;
    }
}
?>
