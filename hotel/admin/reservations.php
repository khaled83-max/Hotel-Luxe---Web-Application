<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/send_emails.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ── Actions POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $action = $_POST['action'];
    $rid    = (int)$_POST['id'];

    // Récupérer les infos de la réservation pour l'email
    $reservInfo = $pdo->prepare("
        SELECT r.*, c.nom AS chambre_nom, c.prix
        FROM reservations r
        JOIN chambres c ON c.id = r.chambre_id
        WHERE r.id = ?
    ");
    $reservInfo->execute([$rid]);
    $resInfo = $reservInfo->fetch();

    switch ($action) {
        case 'confirmer':
            $pdo->prepare("UPDATE reservations SET statut='confirmee' WHERE id=?")->execute([$rid]);
            // Créer un paiement en attente si pas encore de paiement
            $exists = $pdo->prepare("SELECT id FROM paiements WHERE reservation_id=?");
            $exists->execute([$rid]);
            if (!$exists->fetch()) {
                $montant = $pdo->prepare("SELECT prix_total FROM reservations WHERE id=?");
                $montant->execute([$rid]);
                $m = $montant->fetchColumn();
                $ref = 'ADM-' . strtoupper(substr(md5(uniqid()), 0, 8));
                $pdo->prepare("INSERT INTO paiements (reservation_id, montant, methode, statut, reference) VALUES (?,?,'especes','en_attente',?)")
                    ->execute([$rid, $m, $ref]);
            }
            // Envoyer email de confirmation
            if ($resInfo) {
                sendReservationEmail('confirmed', 
                    $resInfo['email'], 
                    $resInfo['prenom'] . ' ' . $resInfo['nom'],
                    $resInfo['chambre_nom'],
                    $resInfo['date_arrivee'],
                    $resInfo['date_depart'],
                    $resInfo['prix_total'],
                    $rid
                );
            }
            break;
        case 'annuler':
            $pdo->prepare("UPDATE reservations SET statut='annulee' WHERE id=?")->execute([$rid]);
            $pdo->prepare("UPDATE paiements SET statut='refuse' WHERE reservation_id=?")->execute([$rid]);
            // Envoyer email de refus
            if ($resInfo) {
                sendReservationEmail('rejected',
                    $resInfo['email'],
                    $resInfo['prenom'] . ' ' . $resInfo['nom'],
                    $resInfo['chambre_nom'],
                    $resInfo['date_arrivee'],
                    $resInfo['date_depart'],
                    $resInfo['prix_total'],
                    $rid
                );
            }
            break;
        case 'paiement_accepte':
            $pdo->prepare("UPDATE paiements SET statut='accepte' WHERE reservation_id=?")->execute([$rid]);
            $pdo->prepare("UPDATE reservations SET statut='confirmee' WHERE id=?")->execute([$rid]);
            break;
        case 'paiement_refuse':
            $pdo->prepare("UPDATE paiements SET statut='refuse' WHERE reservation_id=?")->execute([$rid]);
            break;
        case 'supprimer':
            $pdo->prepare("DELETE FROM reservations WHERE id=?")->execute([$rid]);
            break;
    }
    header('Location: reservations.php?ok=' . $action);
    exit;
}

// ── Filtre ──
$filtre  = $_GET['filtre'] ?? 'tous';
$search  = trim($_GET['search'] ?? '');
$allowed = ['tous','en_attente','confirmee','annulee'];
if (!in_array($filtre, $allowed)) $filtre = 'tous';

$where  = [];
$params = [];
if ($filtre !== 'tous') { $where[] = "r.statut = ?"; $params[] = $filtre; }
if ($search) {
    $where[] = "(r.nom LIKE ? OR r.prenom LIKE ? OR r.email LIKE ? OR c.nom LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$reservations = $pdo->prepare("
    SELECT r.*, c.nom AS chambre_nom, c.type AS chambre_type,
           p.statut AS paiement_statut, p.methode AS paiement_methode,
           p.reference AS paiement_ref, p.montant AS paiement_montant
    FROM reservations r
    JOIN chambres c ON c.id = r.chambre_id
    LEFT JOIN paiements p ON p.reservation_id = r.id
    $whereSQL
    ORDER BY r.created_at DESC
");
$reservations->execute($params);
$reservations = $reservations->fetchAll();

// ── Stats ──
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(statut='en_attente') AS attente,
        SUM(statut='confirmee')  AS confirmee,
        SUM(statut='annulee')    AS annulee,
        COALESCE(SUM(CASE WHEN statut='confirmee' THEN prix_total END),0) AS ca
    FROM reservations
")->fetch();
$payes = $pdo->query("SELECT COUNT(*) FROM paiements WHERE statut='accepte'")->fetchColumn();

$messages = [
    'confirmer'        => '✅ Réservation confirmée.',
    'annuler'          => '❌ Réservation annulée.',
    'paiement_accepte' => '💳 Paiement accepté.',
    'paiement_refuse'  => '🚫 Paiement refusé.',
    'supprimer'        => '🗑 Réservation supprimée.',
];
$ok_msg = isset($_GET['ok'], $messages[$_GET['ok']]) ? $messages[$_GET['ok']] : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Réservations — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-nav {
            position: fixed; top:0; left:0; right:0; z-index:1000;
            background: rgba(10,10,10,0.97);
            border-bottom: 1px solid rgba(201,168,76,0.25);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; height: 64px;
        }
        .admin-nav .logo { font-family: var(--font-serif); font-size:18px; color:var(--gold-light); letter-spacing:3px; }
        .admin-nav-links { display:flex; gap:6px; }
        .nav-item {
            padding: 8px 16px; font-size:11px; letter-spacing:2px; text-transform:uppercase;
            color: var(--text-muted); border: 1px solid transparent;
            transition: var(--transition); text-decoration:none;
        }
        .nav-item:hover  { color:var(--gold); border-color:rgba(201,168,76,0.3); }
        .nav-item.active { color:var(--gold); border-color:rgba(201,168,76,0.5); background:rgba(201,168,76,0.05); }
        .nav-item.danger { color:#dc3545; }
        .nav-item.danger:hover { border-color:rgba(220,53,69,0.4); background:rgba(220,53,69,0.05); }

        .page-wrap { max-width:1400px; margin:0 auto; padding:84px 32px 60px; }

        .stat-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:16px; margin-bottom:40px; }
        .stat-box { background:var(--dark-card); border:var(--border-gold); padding:20px 24px; }
        .stat-num { font-family:var(--font-serif); font-size:40px; display:block; line-height:1; margin-bottom:6px; }
        .stat-lbl { font-size:10px; letter-spacing:3px; text-transform:uppercase; color:var(--text-muted); }

        .toolbar { display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:24px; }
        .filter-tab {
            padding:8px 18px; font-size:11px; letter-spacing:2px; text-transform:uppercase;
            background:transparent; border:1px solid rgba(201,168,76,0.25); color:var(--text-muted);
            cursor:pointer; transition:var(--transition); font-family:var(--font-sans);
        }
        .filter-tab:hover  { color:var(--cream); border-color:rgba(201,168,76,0.5); }
        .filter-tab.active { background:var(--gold); color:var(--black); border-color:var(--gold); }
        .search-box {
            margin-left:auto; background:rgba(255,255,255,0.03); border:var(--border-gold);
            color:var(--cream); font-family:var(--font-sans); font-size:13px;
            padding:8px 16px; outline:none; width:240px; transition:var(--transition);
        }
        .search-box:focus { border-color:var(--gold); background:rgba(201,168,76,0.05); }
        .search-box::placeholder { color:var(--text-muted); }

        .table-wrap { background:var(--dark-card); border:var(--border-gold); overflow:auto; }
        table { width:100%; border-collapse:collapse; font-size:13px; }
        th { padding:14px 16px; text-align:left; font-size:10px; letter-spacing:3px; text-transform:uppercase; color:var(--gold); border-bottom:var(--border-gold); white-space:nowrap; }
        td { padding:14px 16px; border-bottom:1px solid rgba(201,168,76,0.07); color:var(--cream); vertical-align:middle; }
        tr:hover td { background:rgba(201,168,76,0.03); }
        tr:last-child td { border-bottom:none; }

        .badge { display:inline-block; padding:4px 10px; font-size:10px; letter-spacing:2px; text-transform:uppercase; }
        .b-wait    { background:rgba(255,193,7,0.12);  color:#ffc107; border:1px solid rgba(255,193,7,0.3); }
        .b-ok      { background:rgba(40,167,69,0.12);  color:#5cb85c; border:1px solid rgba(40,167,69,0.3); }
        .b-no      { background:rgba(220,53,69,0.12);  color:#dc3545; border:1px solid rgba(220,53,69,0.3); }
        .b-pay-ok  { background:rgba(40,167,69,0.12);  color:#5cb85c; border:1px solid rgba(40,167,69,0.3); }
        .b-pay-no  { background:rgba(220,53,69,0.12);  color:#dc3545; border:1px solid rgba(220,53,69,0.3); }
        .b-pay-wait{ background:rgba(201,168,76,0.12); color:var(--gold); border:1px solid rgba(201,168,76,0.3); }
        .b-none    { background:rgba(100,100,100,0.1); color:var(--text-muted); border:1px solid rgba(100,100,100,0.2); }

        .acts { display:flex; gap:5px; flex-wrap:wrap; }
        .act {
            padding:5px 11px; font-size:10px; letter-spacing:1px; text-transform:uppercase;
            cursor:pointer; border:none; font-family:var(--font-sans); transition:var(--transition);
        }
        .act-ok    { background:rgba(40,167,69,0.15);  color:#5cb85c; border:1px solid rgba(40,167,69,0.3); }
        .act-ok:hover    { background:#5cb85c; color:var(--black); }
        .act-no    { background:rgba(220,53,69,0.15);  color:#dc3545; border:1px solid rgba(220,53,69,0.3); }
        .act-no:hover    { background:#dc3545; color:var(--white); }
        .act-pay   { background:rgba(201,168,76,0.15); color:var(--gold); border:1px solid rgba(201,168,76,0.3); }
        .act-pay:hover   { background:var(--gold); color:var(--black); }
        .act-del   { background:rgba(100,100,100,0.15); color:var(--text-muted); border:1px solid rgba(100,100,100,0.25); }
        .act-del:hover   { background:#555; color:var(--white); }

        .toast {
            position:fixed; bottom:32px; right:32px; z-index:9999;
            background:var(--dark-card); border:var(--border-gold);
            padding:16px 24px; font-size:14px; color:var(--cream);
            animation: slideIn 0.4s ease;
        }
        @keyframes slideIn { from { transform:translateX(100px); opacity:0; } to { transform:translateX(0); opacity:1; } }

        .detail-popup {
            display:none; position:fixed; inset:0; z-index:2000;
            background:rgba(0,0,0,0.85); align-items:center; justify-content:center;
        }
        .detail-popup.open { display:flex; }
        .detail-card {
            background:var(--dark-card); border:var(--border-gold);
            padding:40px; width:100%; max-width:560px; max-height:90vh; overflow-y:auto;
            position:relative;
        }
        .detail-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid rgba(201,168,76,0.1); font-size:14px; }
        .detail-row:last-child { border-bottom:none; }
        .detail-lbl { color:var(--text-muted); font-size:11px; letter-spacing:2px; text-transform:uppercase; }
        .detail-val { color:var(--cream-light); font-family:var(--font-serif); font-size:16px; text-align:right; }

        @media(max-width:900px){
            .admin-nav { padding:0 16px; }
            .admin-nav-links { gap:2px; }
            .nav-item { padding:6px 10px; font-size:10px; }
            .page-wrap { padding:80px 12px 40px; }
            .search-box { width:100%; margin-left:0; }
        }
    </style>
</head>
<body>

<!-- ── Navigation Admin ── -->
<nav class="admin-nav">
    <div class="logo">✦ Admin</div>
    <div class="admin-nav-links">
        <a href="dashboard.php"    class="nav-item">Tableaux de bord</a>
        <a href="reservations.php" class="nav-item active">Réservations</a>
        <a href="chambres.php"     class="nav-item">Chambres</a>
        <a href="employes.php"     class="nav-item">Employés</a>
        <a href="../index.php"     class="nav-item">Site public</a>
        <a href="logout.php"       class="nav-item danger">Déconnexion</a>
    </div>
</nav>

<div class="page-wrap">

    <!-- Toast notification -->
    <?php if ($ok_msg): ?>
    <div class="toast" id="toast"><?= $ok_msg ?></div>
    <script>setTimeout(()=>{ const t=document.getElementById('toast'); if(t) t.style.opacity='0'; }, 3000);</script>
    <?php endif; ?>

    <!-- Titre -->
    <div style="display:flex; align-items:baseline; justify-content:space-between; margin-bottom:32px; flex-wrap:wrap; gap:12px;">
        <div>
            <p style="font-size:10px; letter-spacing:5px; text-transform:uppercase; color:var(--gold); margin-bottom:6px;">Panneau Administration</p>
            <h1 style="font-family:var(--font-serif); font-size:38px; color:var(--cream-light);">Gestion des <em>Réservations</em></h1>
        </div>
        <div style="font-size:12px; color:var(--text-muted); letter-spacing:2px;"><?= date('l d/m/Y — H:i') ?></div>
    </div>

    <!-- Stats -->
    <div class="stat-grid">
        <div class="stat-box">
            <span class="stat-num"><?= $stats['total'] ?></span>
            <div class="stat-lbl">Total</div>
        </div>
        <div class="stat-box">
            <span class="stat-num" style="color:#ffc107;"><?= $stats['attente'] ?></span>
            <div class="stat-lbl">En attente</div>
        </div>
        <div class="stat-box">
            <span class="stat-num" style="color:#5cb85c;"><?= $stats['confirmee'] ?></span>
            <div class="stat-lbl">Confirmées</div>
        </div>
        <div class="stat-box">
            <span class="stat-num" style="color:#dc3545;"><?= $stats['annulee'] ?></span>
            <div class="stat-lbl">Annulées</div>
        </div>
        <div class="stat-box">
            <span class="stat-num" style="color:var(--gold-light); font-size:28px;"><?= number_format($stats['ca'], 0, ',', ' ') ?></span>
            <div class="stat-lbl">CA (TND)</div>
        </div>
        <div class="stat-box">
            <span class="stat-num" style="color:var(--gold);"><?= $payes ?></span>
            <div class="stat-lbl">Paiements reçus</div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <?php
        $tabs = ['tous'=>'Toutes','en_attente'=>'En attente','confirmee'=>'Confirmées','annulee'=>'Annulées'];
        foreach ($tabs as $k => $v):
        ?>
        <a href="?filtre=<?= $k ?>&search=<?= urlencode($search) ?>" class="filter-tab <?= $filtre===$k?'active':'' ?>"><?= $v ?></a>
        <?php endforeach; ?>
        <form method="GET" style="margin-left:auto;">
            <input type="hidden" name="filtre" value="<?= $filtre ?>">
            <input type="text" name="search" class="search-box" placeholder="Rechercher client, chambre..." value="<?= htmlspecialchars($search) ?>">
        </form>
    </div>

    <!-- Tableau -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Chambre</th>
                    <th>Arrivée</th>
                    <th>Départ</th>
                    <th>Nuits</th>
                    <th>Total</th>
                    <th>Statut rés.</th>
                    <th>Paiement</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($reservations)): ?>
                <tr><td colspan="10" style="text-align:center; color:var(--text-muted); padding:48px;">Aucune réservation trouvée.</td></tr>
            <?php endif; ?>
            <?php foreach ($reservations as $r):
                $nuits = (new DateTime($r['date_arrivee']))->diff(new DateTime($r['date_depart']))->days;

                $badgeRes = match($r['statut']) {
                    'confirmee'  => ['b-ok',   'Confirmée'],
                    'annulee'    => ['b-no',   'Annulée'],
                    default      => ['b-wait', 'En attente'],
                };
                $badgePay = match($r['paiement_statut'] ?? null) {
                    'accepte'    => ['b-pay-ok',   '💳 Payé'],
                    'refuse'     => ['b-pay-no',   '✗ Refusé'],
                    'en_attente' => ['b-pay-wait',  '⏳ En attente'],
                    default      => ['b-none',     '— Aucun'],
                };
            ?>
            <tr>
                <td>
                    <span style="color:var(--gold); font-family:var(--font-serif); font-size:15px; cursor:pointer;"
                          onclick="showDetail(<?= htmlspecialchars(json_encode($r)) ?>)">
                        #<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?>
                    </span>
                </td>
                <td>
                    <div style="font-weight:500;"><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></div>
                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= htmlspecialchars($r['email']) ?></div>
                </td>
                <td>
                    <div><?= htmlspecialchars($r['chambre_nom']) ?></div>
                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px;"><?= $r['chambre_type'] ?></div>
                </td>
                <td><?= date('d/m/Y', strtotime($r['date_arrivee'])) ?></td>
                <td><?= date('d/m/Y', strtotime($r['date_depart'])) ?></td>
                <td style="text-align:center;"><?= $nuits ?></td>
                <td style="font-family:var(--font-serif); font-size:16px; color:var(--gold-light);">
                    <?= number_format($r['prix_total'], 0, ',', ' ') ?> TND
                </td>
                <td><span class="badge <?= $badgeRes[0] ?>"><?= $badgeRes[1] ?></span></td>
                <td><span class="badge <?= $badgePay[0] ?>"><?= $badgePay[1] ?></span></td>
                <td>
                    <div class="acts">
                        <?php if ($r['statut'] === 'en_attente'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="action" value="confirmer">
                                <button type="submit" class="act act-ok" title="Confirmer la réservation" onclick="return confirm('Accepter cette réservation ?')">
                                    ✓ ACCEPTER
                                </button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="action" value="annuler">
                                <button type="submit" class="act act-no" title="Refuser la réservation" onclick="return confirm('Refuser cette réservation ?')">
                                    ✗ REFUSER
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($r['statut'] === 'confirmee' && ($r['paiement_statut'] ?? '') !== 'accepte'): ?>
                            <form method="POST">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="action" value="paiement_accepte">
                                <button type="submit" class="act act-pay" title="Marquer comme payé">💳 Payé</button>
                            </form>
                            <?php if (($r['paiement_statut'] ?? '') === 'en_attente'): ?>
                            <form method="POST">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="action" value="paiement_refuse">
                                <button type="submit" class="act act-no" title="Refuser le paiement">✗ Pmt</button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>

                        <form method="POST" onsubmit="return confirm('Supprimer définitivement ?')">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <input type="hidden" name="action" value="supprimer">
                            <button type="submit" class="act act-del" title="Supprimer">🗑</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p style="margin-top:16px; font-size:12px; color:var(--text-muted);">
        <?= count($reservations) ?> réservation<?= count($reservations) > 1 ? 's' : '' ?> affichée<?= count($reservations) > 1 ? 's' : '' ?>
        — Cliquez sur un <span style="color:var(--gold);">#numéro</span> pour voir le détail complet.
    </p>
</div>

<!-- ── Popup Détail ── -->
<div class="detail-popup" id="detail-popup" onclick="closeDetail(event)">
    <div class="detail-card">
        <button onclick="document.getElementById('detail-popup').classList.remove('open')"
                style="position:absolute; top:16px; right:20px; background:none; border:none; color:var(--text-muted); font-size:20px; cursor:pointer;">✕</button>
        <p id="dp-eyebrow" style="font-size:10px; letter-spacing:4px; text-transform:uppercase; color:var(--gold); margin-bottom:8px;"></p>
        <h2 id="dp-title" style="font-family:var(--font-serif); font-size:28px; color:var(--cream-light); margin-bottom:4px;"></h2>
        <div id="dp-body"></div>
    </div>
</div>

<script>
function showDetail(r) {
    const nuits = Math.ceil((new Date(r.date_depart) - new Date(r.date_arrivee)) / 86400000);
    const payStatuts = {accepte:'💳 Payé', refuse:'✗ Refusé', en_attente:'⏳ En attente'};
    const resStatuts = {confirmee:'✅ Confirmée', annulee:'❌ Annulée', en_attente:'⏳ En attente'};

    document.getElementById('dp-eyebrow').textContent = 'Réservation #' + String(r.id).padStart(4,'0');
    document.getElementById('dp-title').textContent   = r.prenom + ' ' + r.nom;

    const rows = [
        ['Email',       r.email],
        ['Téléphone',   r.telephone || '—'],
        ['Chambre',     r.chambre_nom + ' (' + r.chambre_type + ')'],
        ['Arrivée',     new Date(r.date_arrivee).toLocaleDateString('fr-FR')],
        ['Départ',      new Date(r.date_depart).toLocaleDateString('fr-FR')],
        ['Durée',       nuits + ' nuit' + (nuits>1?'s':'')],
        ['Personnes',   r.nb_personnes],
        ['Total',       Number(r.prix_total).toLocaleString('fr-FR') + ' TND'],
        ['Statut rés.', resStatuts[r.statut] || r.statut],
        ['Paiement',    payStatuts[r.paiement_statut] || '— Aucun'],
        ['Référence pmt', r.paiement_ref || '—'],
        ['Méthode',     r.paiement_methode || '—'],
        ['Message',     r.message || '—'],
        ['Date résa',   new Date(r.created_at).toLocaleString('fr-FR')],
    ];

    document.getElementById('dp-body').innerHTML =
        '<div style="margin-top:20px;">' +
        rows.map(([l,v]) =>
            `<div class="detail-row">
                <span class="detail-lbl">${l}</span>
                <span class="detail-val">${v}</span>
            </div>`
        ).join('') +
        '</div>';

    document.getElementById('detail-popup').classList.add('open');
}

function closeDetail(e) {
    if (e.target.id === 'detail-popup')
        document.getElementById('detail-popup').classList.remove('open');
}
</script>

</body>
</html>
