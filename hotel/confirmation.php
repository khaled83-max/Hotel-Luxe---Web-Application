<?php
require_once 'includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, c.nom AS chambre_nom, c.type AS chambre_type, c.prix AS chambre_prix
    FROM reservations r
    JOIN chambres c ON c.id = r.chambre_id
    WHERE r.id = ?
");
$stmt->execute([$id]);
$res = $stmt->fetch();

if (!$res) {
    header('Location: index.php');
    exit;
}

$nuits = (new DateTime($res['date_arrivee']))->diff(new DateTime($res['date_depart']))->days;
?>
<?php require_once 'includes/header.php'; ?>

<div class="confirmation-wrap">
    <div class="confirmation-card fade-in">
        <span class="confirmation-icon">✦</span>
        <h1>Réservation Confirmée</h1>
        <div class="ornament">✦ ✦ ✦</div>
        <p>Merci, <strong><?= htmlspecialchars($res['prenom'] . ' ' . $res['nom']) ?></strong>.</p>
        <p>Votre demande de réservation a bien été enregistrée.<br>
           Nous vous contacterons à <strong><?= htmlspecialchars($res['email']) ?></strong> sous 24h.</p>

        <div class="confirmation-details">
            <div class="detail-row">
                <span class="detail-label">Référence</span>
                <span class="detail-value">#<?= str_pad($res['id'], 6, '0', STR_PAD_LEFT) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Chambre</span>
                <span class="detail-value"><?= htmlspecialchars($res['chambre_nom']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Arrivée</span>
                <span class="detail-value">
                    <?= (new DateTime($res['date_arrivee']))->format('d/m/Y') ?>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Départ</span>
                <span class="detail-value">
                    <?= (new DateTime($res['date_depart']))->format('d/m/Y') ?>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Durée</span>
                <span class="detail-value"><?= $nuits ?> nuit<?= $nuits > 1 ? 's' : '' ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Personnes</span>
                <span class="detail-value"><?= $res['nb_personnes'] ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Total estimé</span>
                <span class="detail-value" style="color:var(--gold-light); font-size:20px;">
                    <?= number_format($res['prix_total'], 0, ',', ' ') ?> TND
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Statut</span>
                <span class="badge badge-pending">En attente</span>
            </div>
        </div>

        <div style="display:flex; gap:16px; justify-content:center; flex-wrap:wrap;">
            <a href="index.php"     class="btn-secondary" style="padding:12px 32px; display:inline-block;">Retour à l'accueil</a>
            <a href="paiement.php?id=<?= $res['id'] ?>" class="btn-primary" style="padding:12px 32px; display:inline-block;">💳 Procéder au Paiement</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
