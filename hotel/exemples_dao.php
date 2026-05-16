<?php

/**
 * Exemple d'utilisation de l'architecture DAO
 * Ce fichier montre comment utiliser les DAOs dans votre application
 */

require_once 'config.php';

// ============================================================
// EXEMPLES POUR CHAMBRES
// ============================================================

echo "=== EXEMPLES CHAMBRES ===\n\n";

// Récupère toutes les chambres disponibles
$chambres = $chambreDAO->getAllAvailable();
echo "Chambres disponibles: " . count($chambres) . "\n";

// Récupère une chambre par ID
$chambre = $chambreDAO->getById(1);
if ($chambre) {
    echo "Chambre 1: " . $chambre->nom . " - " . $chambre->prix . "€\n";
}

// Vérifie la disponibilité
$dispo = $chambreDAO->checkAvailability(1, '2026-05-20', '2026-05-25');
echo "Chambre 1 disponible du 20 au 25 mai: " . ($dispo ? 'OUI' : 'NON') . "\n";

// Calcule le prix total
$prixTotal = $chambreDAO->getPrixTotal(1, '2026-05-20', '2026-05-25');
echo "Prix total pour 5 nuits: " . $prixTotal . "€\n\n";

// ============================================================
// EXEMPLES POUR RESERVATIONS
// ============================================================

echo "=== EXEMPLES RESERVATIONS ===\n\n";

// Crée une nouvelle réservation
$reservation = new Reservation([
    'chambre_id'   => 1,
    'nom'          => 'Dupont',
    'prenom'       => 'Jean',
    'email'        => 'jean@example.com',
    'telephone'    => '123456789',
    'date_arrivee' => '2026-05-20',
    'date_depart'  => '2026-05-25',
    'nb_personnes' => 2,
    'prix_total'   => 1500,
    'statut'       => 'en_attente'
]);

// Ajoute la réservation
$reservation_id = $reservationDAO->add($reservation);
echo "Réservation créée avec l'ID: " . $reservation_id . "\n";

// Récupère une réservation
$res = $reservationDAO->getById($reservation_id);
echo "Réservation trouvée: " . $res->nom . " " . $res->prenom . "\n";

// Récupère les réservations en attente
$attente = $reservationDAO->countByStatut('en_attente');
echo "Réservations en attente: " . $attente . "\n";

// Change le statut
$reservationDAO->updateStatut($reservation_id, 'confirmee');
echo "Statut changé à 'confirmée'\n\n";

// ============================================================
// EXEMPLES POUR PAIEMENTS
// ============================================================

echo "=== EXEMPLES PAIEMENTS ===\n\n";

// Crée un nouveau paiement
$paiement = new Paiement([
    'reservation_id' => $reservation_id,
    'montant'        => 1500,
    'methode'        => 'carte',
    'reference'      => 'REF123456',
    'statut'         => 'accepte'
]);

// Ajoute le paiement
$paiement_id = $paiementDAO->add($paiement);
echo "Paiement créé avec l'ID: " . $paiement_id . "\n";

// Récupère le paiement d'une réservation
$paiementRes = $paiementDAO->getByReservationId($reservation_id);
if ($paiementRes) {
    echo "Paiement trouvé: " . $paiementRes->montant . "€ - " . $paiementRes->methode . "\n";
}

// Compte les paiements acceptés
$paiementsAcceptes = $paiementDAO->countAccepted();
echo "Paiements acceptés: " . $paiementsAcceptes . "\n\n";

// ============================================================
// CHIFFRE D'AFFAIRES
// ============================================================

echo "=== STATISTIQUES ===\n\n";

$ca = $reservationDAO->getTotalCA();
echo "Chiffre d'affaires: " . $ca . "€\n";

$totalRes = $reservationDAO->count();
echo "Total réservations: " . $totalRes . "\n";

?>
