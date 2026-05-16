<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $action = $_POST['action'];
    $rid    = (int)$_POST['id'];

    if ($action === 'confirmer') {
        $pdo->prepare("UPDATE reservations SET statut='confirmee' WHERE id=?")->execute([$rid]);
    } elseif ($action === 'annuler') {
        $pdo->prepare("UPDATE reservations SET statut='annulee' WHERE id=?")->execute([$rid]);
    } elseif ($action === 'supprimer') {
        $pdo->prepare("DELETE FROM reservations WHERE id=?")->execute([$rid]);
    }
    header('Location: dashboard.php');
    exit;
}

// Stats
$total   = $pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$attente = $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut='en_attente'")->fetchColumn();
$confirme= $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut='confirmee'")->fetchColumn();
$ca      = $pdo->query("SELECT COALESCE(SUM(prix_total),0) FROM reservations WHERE statut='confirmee'")->fetchColumn();
$payes   = $pdo->query("SELECT COUNT(*) FROM paiements WHERE statut='accepte'")->fetchColumn();

// Liste réservations
$reservations = $pdo->query("
    SELECT r.*, c.nom AS chambre_nom
    FROM reservations r
    JOIN chambres c ON c.id = r.chambre_id
    ORDER BY r.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — Le Grand Palais</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- Nav Admin -->
<nav class="navbar" style="position:fixed;">
    <div class="nav-logo">
        <span class="logo-ornament">✦</span>
        <span class="logo-text">Le Grand Palais</span>
        <span class="logo-ornament">Admin</span>
    </div>
    <ul class="nav-links">
        <li><a href="dashboard.php" style="color:var(--gold);">Tableau de bord</a></li>
        <li><a href="reservations.php">Réservations</a></li>
        <li><a href="chambres.php">Chambres</a></li>
        <li><a href="employes.php">Employés</a></li>
        <li><a href="../index.php">Site public</a></li>
        <li><a href="logout.php" style="color:#dc3545;">Déconnexion</a></li>
    </ul>
</nav>

<div class="admin-wrap">
    <div class="admin-header">
        <div>
            <h1>Tableau de Bord</h1>
            <p style="color:var(--text-muted); font-size:13px; margin-top:6px; letter-spacing:1px;">
                Bienvenue, <?= htmlspecialchars($_SESSION['admin_user']) ?>
            </p>
        </div>
        <div style="color:var(--text-muted); font-size:12px; letter-spacing:2px;">
            <?= date('d/m/Y H:i') ?>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?= $total ?></span>
            <div class="stat-label">Total réservations</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" style="color:#ffc107;"><?= $attente ?></span>
            <div class="stat-label">En attente</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" style="color:#5cb85c;"><?= $confirme ?></span>
            <div class="stat-label">Confirmées</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" style="font-size:32px;"><?= number_format($ca, 0, ',', ' ') ?></span>
            <div class="stat-label">CA Confirmé (TND)</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" style="color:var(--gold-light);"><?= $payes ?></span>
            <div class="stat-label">Paiements reçus</div>
        </div>
    </div>

    <!-- Tableau réservations -->
    <div style="margin-bottom:20px;">
        <p class="section-eyebrow" style="margin:0; font-size:11px; letter-spacing:4px;">RÉSERVATIONS</p>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Email</th>
                    <th>Chambre</th>
                    <th>Arrivée</th>
                    <th>Départ</th>
                    <th>Pers.</th>
                    <th>Total</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr><td colspan="10" style="text-align:center; color:var(--text-muted); padding:40px;">Aucune réservation pour l'instant.</td></tr>
                <?php endif; ?>
                <?php foreach ($reservations as $r):
                    $badgeClass = match($r['statut']) {
                        'confirmee' => 'badge-confirm',
                        'annulee'   => 'badge-cancel',
                        default     => 'badge-pending',
                    };
                    $badgeLabel = match($r['statut']) {
                        'confirmee' => 'Confirmée',
                        'annulee'   => 'Annulée',
                        default     => 'En attente',
                    };
                ?>
                <tr>
                    <td style="color:var(--gold); font-family:var(--font-serif);">#<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></td>
                    <td style="color:var(--text-muted);"><?= htmlspecialchars($r['email']) ?></td>
                    <td><?= htmlspecialchars($r['chambre_nom']) ?></td>
                    <td><?= date('d/m/Y', strtotime($r['date_arrivee'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($r['date_depart'])) ?></td>
                    <td style="text-align:center;"><?= $r['nb_personnes'] ?></td>
                    <td style="font-family:var(--font-serif); color:var(--gold-light);">
                        <?= number_format($r['prix_total'], 0, ',', ' ') ?> TND
                    </td>
                    <td><span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span></td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <?php if ($r['statut'] === 'en_attente'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="confirmer">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="admin-action action-confirm">✓</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="annuler">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="admin-action action-cancel">✗</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette réservation ?')">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button type="submit" class="admin-action" style="background:rgba(100,100,100,0.2); color:var(--text-muted); border:1px solid rgba(100,100,100,0.3);">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
