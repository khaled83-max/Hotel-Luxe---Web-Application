<?php
require_once 'includes/db.php';

$id  = isset($_GET['id'])  ? (int)$_GET['id']         : 0;
$ref = isset($_GET['ref']) ? htmlspecialchars($_GET['ref']) : '';

if (!$id) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare("
    SELECT r.*, c.nom AS chambre_nom, p.montant, p.methode, p.reference, p.created_at AS paid_at
    FROM reservations r
    JOIN chambres c ON c.id = r.chambre_id
    JOIN paiements p ON p.reservation_id = r.id
    WHERE r.id = ? AND p.statut = 'accepte'
    ORDER BY p.created_at DESC LIMIT 1
");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) { header('Location: index.php'); exit; }

$nuits = (new DateTime($data['date_arrivee']))->diff(new DateTime($data['date_depart']))->days;
$methodes = ['carte' => '💳 Carte Bancaire', 'virement' => '🏦 Virement', 'especes' => '💵 À l\'arrivée'];
?>
<?php require_once 'includes/header.php'; ?>

<div class="confirmation-wrap">
    <div class="confirmation-card fade-in" style="max-width:680px;">

        <!-- Icône succès animée -->
        <div style="
            width: 80px; height: 80px;
            border-radius: 50%;
            background: rgba(40,167,69,0.15);
            border: 2px solid #5cb85c;
            display: flex; align-items: center; justify-content: center;
            font-size: 36px;
            margin: 0 auto 24px;
            animation: pulseGreen 1.5s ease infinite;
        ">✓</div>

        <p style="font-size:10px;letter-spacing:5px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;">Paiement Accepté</p>
        <h1 style="font-family:var(--font-serif);font-size:42px;color:var(--cream-light);margin-bottom:8px;">Merci !</h1>
        <div class="ornament">✦ ✦ ✦</div>

        <p style="color:var(--text-muted);font-size:14px;margin-bottom:6px;">
            Votre réservation est <strong style="color:#5cb85c;">confirmée</strong> et votre paiement a été traité avec succès.
        </p>
        <p style="color:var(--text-muted);font-size:13px;">
            Une confirmation a été envoyée à <strong style="color:var(--cream);"><?= htmlspecialchars($data['email']) ?></strong>
        </p>

        <!-- Détails -->
        <div class="confirmation-details">
            <div class="detail-row">
                <span class="detail-label">Référence paiement</span>
                <span class="detail-value" style="color:var(--gold-light);font-size:15px;letter-spacing:2px;">
                    <?= $data['reference'] ?>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Réservation</span>
                <span class="detail-value">#<?= str_pad($data['id'], 6, '0', STR_PAD_LEFT) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Client</span>
                <span class="detail-value"><?= htmlspecialchars($data['prenom'] . ' ' . $data['nom']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Chambre</span>
                <span class="detail-value"><?= htmlspecialchars($data['chambre_nom']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Arrivée</span>
                <span class="detail-value"><?= (new DateTime($data['date_arrivee']))->format('d/m/Y') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Départ</span>
                <span class="detail-value"><?= (new DateTime($data['date_depart']))->format('d/m/Y') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Durée</span>
                <span class="detail-value"><?= $nuits ?> nuit<?= $nuits > 1 ? 's' : '' ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Méthode</span>
                <span class="detail-value"><?= $methodes[$data['methode']] ?? $data['methode'] ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Montant réglé</span>
                <span class="detail-value" style="color:#5cb85c;font-size:22px;">
                    <?= number_format($data['montant'], 0, ',', ' ') ?> TND
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Date paiement</span>
                <span class="detail-value" style="font-size:14px;font-family:var(--font-sans);">
                    <?= (new DateTime($data['paid_at']))->format('d/m/Y à H:i') ?>
                </span>
            </div>
        </div>

        <!-- Boutons -->
        <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
            <a href="index.php" class="btn-secondary" style="padding:12px 32px;display:inline-block;">Retour à l'accueil</a>
            <button onclick="window.print()" class="btn-primary" style="padding:12px 32px;border:none;cursor:pointer;font-family:var(--font-sans);font-size:11px;letter-spacing:3px;text-transform:uppercase;">
                🖨 Imprimer le reçu
            </button>
        </div>
    </div>
</div>

<style>
@keyframes pulseGreen {
    0%, 100% { box-shadow: 0 0 0 0 rgba(92,184,92,0.3); }
    50%       { box-shadow: 0 0 0 12px rgba(92,184,92,0); }
}
@media print {
    .navbar, .footer, a.btn-secondary, button { display: none !important; }
    body { background: white !important; color: black !important; }
    .confirmation-card { border: 1px solid #ccc !important; }
}
</style>

<?php require_once 'includes/footer.php'; ?>
