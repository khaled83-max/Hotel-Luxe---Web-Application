<?php

require_once __DIR__ . '/BaseDAO.php';
require_once __DIR__ . '/../models/Reservation.php';

/**
 * DAO pour la gestion des Reservations
 */
class ReservationDAO extends BaseDAO {
    protected $table = 'reservations';

    /**
     * Récupère une réservation avec les infos de la chambre
     */
    public function getWithChambre($id) {
        $sql = "SELECT r.*, c.nom AS chambre_nom, c.prix AS chambre_prix 
                FROM {$this->table} r
                JOIN chambres c ON c.id = r.chambre_id
                WHERE r.id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Récupère toutes les réservations avec les infos des chambres
     */
    public function getAllWithChambre() {
        $sql = "SELECT r.*, c.nom AS chambre_nom 
                FROM {$this->table} r
                JOIN chambres c ON c.id = r.chambre_id
                ORDER BY r.created_at DESC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Récupère les réservations par statut
     */
    public function getByStatut($statut) {
        $sql = "SELECT r.*, c.nom AS chambre_nom 
                FROM {$this->table} r
                JOIN chambres c ON c.id = r.chambre_id
                WHERE r.statut = ?
                ORDER BY r.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$statut]);
        return $stmt->fetchAll();
    }

    /**
     * Ajoute une nouvelle réservation
     */
    public function add(Reservation $reservation) {
        $sql = "INSERT INTO {$this->table} 
                (chambre_id, nom, prenom, email, telephone, date_arrivee, date_depart, nb_personnes, prix_total, statut, message) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            $reservation->chambre_id,
            $reservation->nom,
            $reservation->prenom,
            $reservation->email,
            $reservation->telephone,
            $reservation->date_arrivee,
            $reservation->date_depart,
            $reservation->nb_personnes,
            $reservation->prix_total,
            $reservation->statut,
            $reservation->message
        ]);
        
        return $this->pdo->lastInsertId();
    }

    /**
     * Met à jour une réservation
     */
    public function update(Reservation $reservation) {
        $sql = "UPDATE {$this->table} 
                SET chambre_id=?, nom=?, prenom=?, email=?, telephone=?, date_arrivee=?, date_depart=?, 
                    nb_personnes=?, prix_total=?, statut=?, message=? 
                WHERE id=?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $reservation->chambre_id,
            $reservation->nom,
            $reservation->prenom,
            $reservation->email,
            $reservation->telephone,
            $reservation->date_arrivee,
            $reservation->date_depart,
            $reservation->nb_personnes,
            $reservation->prix_total,
            $reservation->statut,
            $reservation->message,
            $reservation->id
        ]);
    }

    /**
     * Récupère une réservation par ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        return $data ? new Reservation($data) : null;
    }

    /**
     * Change le statut d'une réservation
     */
    public function updateStatut($id, $statut) {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET statut=? WHERE id=?");
        return $stmt->execute([$statut, $id]);
    }

    /**
     * Compte les réservations par statut
     */
    public function countByStatut($statut) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$this->table} WHERE statut=?");
        $stmt->execute([$statut]);
        return $stmt->fetchColumn();
    }

    /**
     * Récupère le chiffre d'affaires des réservations confirmées
     */
    public function getTotalCA() {
        $stmt = $this->pdo->query("SELECT COALESCE(SUM(prix_total),0) FROM {$this->table} WHERE statut='confirmee'");
        return $stmt->fetchColumn();
    }
}
?>
