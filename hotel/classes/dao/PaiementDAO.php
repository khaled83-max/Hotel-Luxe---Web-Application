<?php

require_once __DIR__ . '/BaseDAO.php';
require_once __DIR__ . '/../models/Paiement.php';

/**
 * DAO pour la gestion des Paiements
 */
class PaiementDAO extends BaseDAO {
    protected $table = 'paiements';

    /**
     * Récupère un paiement par réservation ID
     */
    public function getByReservationId($reservation_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE reservation_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$reservation_id]);
        $data = $stmt->fetch();
        return $data ? new Paiement($data) : null;
    }

    /**
     * Récupère tous les paiements d'une réservation
     */
    public function getAllByReservationId($reservation_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE reservation_id = ? ORDER BY created_at DESC");
        $stmt->execute([$reservation_id]);
        return $stmt->fetchAll();
    }

    /**
     * Récupère les paiements acceptés
     */
    public function getAccepted() {
        $stmt = $this->pdo->query("SELECT * FROM {$this->table} WHERE statut = 'accepte' ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    /**
     * Ajoute un nouveau paiement
     */
    public function add(Paiement $paiement) {
        $sql = "INSERT INTO {$this->table} (reservation_id, montant, methode, reference, statut) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            $paiement->reservation_id,
            $paiement->montant,
            $paiement->methode,
            $paiement->reference,
            $paiement->statut
        ]);
        
        return $this->pdo->lastInsertId();
    }

    /**
     * Met à jour un paiement
     */
    public function update(Paiement $paiement) {
        $sql = "UPDATE {$this->table} SET reservation_id=?, montant=?, methode=?, reference=?, statut=? WHERE id=?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $paiement->reservation_id,
            $paiement->montant,
            $paiement->methode,
            $paiement->reference,
            $paiement->statut,
            $paiement->id
        ]);
    }

    /**
     * Change le statut d'un paiement
     */
    public function updateStatut($id, $statut) {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET statut=? WHERE id=?");
        return $stmt->execute([$statut, $id]);
    }

    /**
     * Compte les paiements acceptés
     */
    public function countAccepted() {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM {$this->table} WHERE statut='accepte'");
        return $stmt->fetchColumn();
    }

    /**
     * Récupère une réservation avec ses paiements
     */
    public function getReservationWithPaiements($reservation_id) {
        $sql = "SELECT r.*, c.nom AS chambre_nom, p.montant, p.methode, p.reference, p.created_at AS paid_at
                FROM reservations r
                JOIN chambres c ON c.id = r.chambre_id
                LEFT JOIN {$this->table} p ON p.reservation_id = r.id
                WHERE r.id = ?
                ORDER BY p.created_at DESC LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$reservation_id]);
        return $stmt->fetch();
    }
}
?>
