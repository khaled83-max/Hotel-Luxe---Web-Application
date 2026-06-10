<?php
require_once __DIR__ . '/config.php';

// Fonction pour envoyer un email de confirmation
function sendReservationEmail($type, $client_email, $client_name, $chambre_nom, $date_arrivee, $date_depart, $prix_total, $reservation_id) {
    // Configuration at runtime for PHP's mail() function
    if (defined('SMTP_HOST')) {
        ini_set('SMTP', SMTP_HOST);
    }
    if (defined('SMTP_PORT')) {
        ini_set('smtp_port', SMTP_PORT);
    }
    
    $subject = '';
    $message = '';
    
    if ($type === 'confirmed') {
        $subject = '✅ Votre réservation a été confirmée — Le Grand Palais';
        $message = "
        <html>
            <head>
                <meta charset='utf-8'>
                <style>
                    body { font-family: Arial, sans-serif; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #c9a84c 0%, #8b7520 100%); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                    .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                    .detail { margin: 15px 0; padding: 10px; background: white; border-left: 4px solid #c9a84c; }
                    .detail-label { font-weight: bold; color: #666; }
                    .footer { background: #333; color: white; padding: 20px; text-align: center; border-radius: 0 0 8px 8px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>✦ Le Grand Palais ✦</h2>
                        <p>Votre réservation est confirmée !</p>
                    </div>
                    <div class='content'>
                        <p>Bonjour <strong>{$client_name}</strong>,</p>
                        <p>Nous sommes heureux de vous confirmer votre réservation au Grand Palais.</p>
                        
                        <div class='detail'>
                            <div class='detail-label'>Réservation #" . str_pad($reservation_id, 4, '0', STR_PAD_LEFT) . "</div>
                            <p>Chambre: <strong>{$chambre_nom}</strong></p>
                        </div>
                        
                        <div class='detail'>
                            <div class='detail-label'>Dates de séjour</div>
                            <p>Arrivée: " . date('d/m/Y', strtotime($date_arrivee)) . "<br>
                               Départ: " . date('d/m/Y', strtotime($date_depart)) . "</p>
                        </div>
                        
                        <div class='detail'>
                            <div class='detail-label'>Montant total</div>
                            <p style='font-size: 20px; color: #c9a84c;'>" . number_format($prix_total, 2, ',', ' ') . " TND</p>
                        </div>
                        
                        <p style='margin-top: 30px;'>Nous vous remercions de votre confiance et nous attendons avec impatience votre arrivée.</p>
                        <p>Pour toute question, contactez-nous au +216 71 000 000</p>
                    </div>
                    <div class='footer'>
                        <p>&copy; 2026 Hôtel Le Grand Palais. Tous droits réservés.</p>
                    </div>
                </div>
            </body>
        </html>";
    } elseif ($type === 'rejected') {
        $subject = '❌ Votre réservation a été refusée — Le Grand Palais';
        $message = "
        <html>
            <head>
                <meta charset='utf-8'>
                <style>
                    body { font-family: Arial, sans-serif; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #dc3545 0%, #a02834 100%); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                    .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                    .detail { margin: 15px 0; padding: 10px; background: white; border-left: 4px solid #dc3545; }
                    .footer { background: #333; color: white; padding: 20px; text-align: center; border-radius: 0 0 8px 8px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>✦ Le Grand Palais ✦</h2>
                        <p>Concernant votre réservation</p>
                    </div>
                    <div class='content'>
                        <p>Bonjour <strong>{$client_name}</strong>,</p>
                        <p>Nous regrettons de vous informer que votre réservation n'a pas pu être confirmée.</p>
                        
                        <div class='detail'>
                            <p><strong>Réservation #" . str_pad($reservation_id, 4, '0', STR_PAD_LEFT) . "</strong></p>
                            <p>Chambre: <strong>{$chambre_nom}</strong><br>
                               Dates: " . date('d/m/Y', strtotime($date_arrivee)) . " - " . date('d/m/Y', strtotime($date_depart)) . "</p>
                        </div>
                        
                        <p>Nous vous proposons de consulter notre site et de choisir d'autres dates ou une autre chambre.</p>
                        <p>Pour toute question, n'hésitez pas à nous contacter au +216 71 000 000</p>
                    </div>
                    <div class='footer'>
                        <p>&copy; 2026 Hôtel Le Grand Palais. Tous droits réservés.</p>
                    </div>
                </div>
            </body>
        </html>";
    }
    
    // Headers pour email HTML
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: contact@legrandpalais.tn" . "\r\n";
    
    // Envoyer l'email
    return mail($client_email, $subject, $message, $headers);
}
?>
