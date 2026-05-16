<?php
require_once 'includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chambre_id   = (int)($_POST['chambre_id'] ?? 0);
    $date_arrivee = trim($_POST['date_arrivee'] ?? '');
    $date_depart  = trim($_POST['date_depart'] ?? '');

    if (!$chambre_id || !$date_arrivee || !$date_depart) {
        echo json_encode(['available' => false, 'message' => 'Paramètres manquants']);
        exit;
    }

    // Vérifier les chevauchements de réservation
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM reservations 
        WHERE chambre_id = ? 
        AND statut IN ('en_attente', 'confirmee')
        AND (
            (date_arrivee < ? AND date_depart > ?)
        )
    ");
    $stmt->execute([$chambre_id, $date_depart, $date_arrivee]);
    $conflict = $stmt->fetchColumn() > 0;

    if ($conflict) {
        echo json_encode([
            'available' => false,
            'message' => '❌ Cette chambre n\'est pas disponible pour ces dates.'
        ]);
    } else {
        echo json_encode([
            'available' => true,
            'message' => '✅ Chambre disponible pour ces dates !'
        ]);
    }
} else {
    echo json_encode(['error' => 'Méthode non autorisée']);
}
?>
