<?php

/**
 * Fichier d'initialisation de l'application
 * Charge la connexion BD et tous les DAOs
 */

// Charge la classe Database
require_once __DIR__ . '/classes/Database.php';

// Charge les modèles
require_once __DIR__ . '/classes/models/Chambre.php';
require_once __DIR__ . '/classes/models/Reservation.php';
require_once __DIR__ . '/classes/models/Paiement.php';

// Charge les DAOs
require_once __DIR__ . '/classes/dao/BaseDAO.php';
require_once __DIR__ . '/classes/dao/ChambreDAO.php';
require_once __DIR__ . '/classes/dao/ReservationDAO.php';
require_once __DIR__ . '/classes/dao/PaiementDAO.php';
require_once __DIR__ . '/classes/dao/UserDAO.php';

// Récupère la connexion PDO
$pdo = Database::getInstance();

// Initialise les DAOs
$chambreDAO = new ChambreDAO($pdo);
$reservationDAO = new ReservationDAO($pdo);
$paiementDAO = new PaiementDAO($pdo);
$userDAO = new UserDAO($pdo);

?>
