<?php
require_once 'includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php');
    exit;
}

// Charger la réservation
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

// Vérifier si déjà payé
$stmtP = $pdo->prepare("SELECT * FROM paiements WHERE reservation_id = ? AND statut = 'accepte'");
$stmtP->execute([$id]);
$paiement_existant = $stmtP->fetch();

$nuits     = (new DateTime($res['date_arrivee']))->diff(new DateTime($res['date_depart']))->days;
$montant   = $res['prix_total'];
$errors    = [];
$success   = false;
$refused   = false;

// Traitement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$paiement_existant) {
    $methode     = $_POST['methode']     ?? 'carte';
    $nom_carte   = trim($_POST['nom_carte']   ?? '');
    $num_carte   = trim($_POST['num_carte']   ?? '');
    $expiry      = trim($_POST['expiry']      ?? '');
    $cvv         = trim($_POST['cvv']         ?? '');

    // Validations
    if ($methode === 'carte') {
        if (!$nom_carte)                                    $errors[] = 'Le nom sur la carte est requis.';
        if (!preg_match('/^\d{16}$/', preg_replace('/\s/', '', $num_carte)))
                                                            $errors[] = 'Numéro de carte invalide (16 chiffres).';
        if (!preg_match('/^\d{2}\/\d{2}$/', $expiry))       $errors[] = 'Date d\'expiration invalide (MM/AA).';
        if (!preg_match('/^\d{3,4}$/', $cvv))               $errors[] = 'CVV invalide.';
    }

    if (empty($errors)) {
        // Simulation : carte refusée si elle commence par 0000
        $num_clean = preg_replace('/\s/', '', $num_carte ?? '');
        $statut_paiement = ($methode === 'carte' && str_starts_with($num_clean, '0000'))
            ? 'refuse' : 'accepte';

        $reference = 'PAY-' . strtoupper(substr(md5(uniqid()), 0, 10));
        $num_masque = $methode === 'carte'
            ? '**** **** **** ' . substr($num_clean, -4)
            : null;

        $stmtIns = $pdo->prepare("
            INSERT INTO paiements (reservation_id, montant, methode, statut, numero_carte, reference)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtIns->execute([$id, $montant, $methode, $statut_paiement, $num_masque, $reference]);

        if ($statut_paiement === 'accepte') {
            // Mettre la réservation en confirmée
            $pdo->prepare("UPDATE reservations SET statut='confirmee' WHERE id=?")
                ->execute([$id]);
            header("Location: paiement_success.php?id=$id&ref=$reference");
            exit;
        } else {
            $refused = true;
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<div style="height:80px;"></div>

<div class="reservation-section" style="min-height:100vh;">
    <div class="reservation-inner">

        <!-- En-tête -->
        <div class="section-header">
            <p class="section-eyebrow">Finaliser la Réservation</p>
            <h1 class="section-title">Paiement <em>Sécurisé</em></h1>
            <div class="ornament">✦ ✦ ✦</div>
        </div>

        <?php if ($paiement_existant): ?>
            <div class="alert alert-success" style="text-align:center;">
                ✅ Cette réservation a déjà été réglée. <a href="confirmation.php?id=<?= $id ?>" style="color:var(--gold);">Voir la confirmation</a>
            </div>
        <?php else: ?>

        <!-- Récap réservation -->
        <div style="background:rgba(201,168,76,0.05); border:1px solid rgba(201,168,76,0.2); padding:28px 32px; margin-bottom:36px;">
            <p style="font-size:10px; letter-spacing:4px; text-transform:uppercase; color:var(--gold); margin-bottom:16px;">Récapitulatif</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:16px;">
                <div>
                    <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:4px;">Chambre</div>
                    <div style="font-family:var(--font-serif);font-size:18px;color:var(--cream-light);"><?= htmlspecialchars($res['chambre_nom']) ?></div>
                </div>
                <div>
                    <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:4px;">Arrivée</div>
                    <div style="font-family:var(--font-serif);font-size:18px;color:var(--cream-light);"><?= (new DateTime($res['date_arrivee']))->format('d/m/Y') ?></div>
                </div>
                <div>
                    <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:4px;">Départ</div>
                    <div style="font-family:var(--font-serif);font-size:18px;color:var(--cream-light);"><?= (new DateTime($res['date_depart']))->format('d/m/Y') ?></div>
                </div>
                <div>
                    <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:4px;">Durée</div>
                    <div style="font-family:var(--font-serif);font-size:18px;color:var(--cream-light);"><?= $nuits ?> nuit<?= $nuits > 1 ? 's' : '' ?></div>
                </div>
                <div>
                    <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:4px;">Total</div>
                    <div style="font-family:var(--font-serif);font-size:24px;color:var(--gold-light);"><?= number_format($montant, 0, ',', ' ') ?> TND</div>
                </div>
            </div>
        </div>

        <?php if ($refused): ?>
            <div class="alert alert-error">❌ Paiement refusé. Veuillez vérifier vos informations bancaires ou essayer une autre carte.</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?>
                    <div>⚠ <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Formulaire paiement -->
        <form method="POST" id="payment-form">

            <!-- Choix méthode -->
            <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap;" id="method-tabs">
                <button type="button" class="method-btn active" onclick="selectMethod('carte')" id="tab-carte">
                    💳 Carte Bancaire
                </button>
                <button type="button" class="method-btn" onclick="selectMethod('virement')" id="tab-virement">
                    🏦 Virement Bancaire
                </button>
                <button type="button" class="method-btn" onclick="selectMethod('especes')" id="tab-especes">
                    💵 Paiement à l'arrivée
                </button>
            </div>
            <input type="hidden" name="methode" id="methode-input" value="carte">

            <!-- Carte bancaire -->
            <div id="form-carte">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Nom sur la carte *</label>
                        <input type="text" name="nom_carte" placeholder="PRÉNOM NOM"
                               style="text-transform:uppercase; letter-spacing:2px;"
                               value="<?= htmlspecialchars($_POST['nom_carte'] ?? '') ?>">
                    </div>
                    <div class="form-group full">
                        <label>Numéro de carte *</label>
                        <input type="text" name="num_carte" id="num_carte" placeholder="0000 0000 0000 0000"
                               maxlength="19" autocomplete="cc-number"
                               value="<?= htmlspecialchars($_POST['num_carte'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Date d'expiration *</label>
                        <input type="text" name="expiry" id="expiry" placeholder="MM/AA"
                               maxlength="5" autocomplete="cc-exp"
                               value="<?= htmlspecialchars($_POST['expiry'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>CVV *</label>
                        <input type="password" name="cvv" placeholder="•••" maxlength="4"
                               autocomplete="cc-csc">
                    </div>
                </div>

                <!-- Aperçu carte -->
                <div id="card-preview" style="
                    margin: 28px 0;
                    background: linear-gradient(135deg, #1a1205, #2d2010);
                    border: 1px solid rgba(201,168,76,0.4);
                    border-radius: 12px;
                    padding: 28px 32px;
                    max-width: 400px;
                    position: relative;
                    overflow: hidden;
                ">
                    <div style="position:absolute;top:-20px;right:-20px;width:120px;height:120px;border-radius:50%;background:rgba(201,168,76,0.08);"></div>
                    <div style="position:absolute;bottom:-30px;left:-10px;width:160px;height:160px;border-radius:50%;background:rgba(201,168,76,0.05);"></div>
                    <div style="font-size:10px;letter-spacing:4px;color:var(--gold);margin-bottom:24px;">LE GRAND PALAIS</div>
                    <div id="preview-num" style="font-family:var(--font-serif);font-size:22px;letter-spacing:4px;color:var(--cream-light);margin-bottom:20px;">•••• •••• •••• ••••</div>
                    <div style="display:flex;justify-content:space-between;align-items:flex-end;">
                        <div>
                            <div style="font-size:9px;letter-spacing:2px;color:var(--text-muted);margin-bottom:4px;">TITULAIRE</div>
                            <div id="preview-nom" style="font-size:14px;letter-spacing:2px;color:var(--cream);">VOTRE NOM</div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:9px;letter-spacing:2px;color:var(--text-muted);margin-bottom:4px;">EXPIRE</div>
                            <div id="preview-exp" style="font-size:14px;color:var(--cream);">MM/AA</div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info" style="font-size:12px;">
                    🔒 Simulation uniquement — aucune donnée réelle n'est transmise.<br>
                    Utilisez <strong>0000 0000 0000 0000</strong> pour simuler un refus.
                </div>
            </div>

            <!-- Virement -->
            <div id="form-virement" style="display:none;">
                <div style="background:rgba(201,168,76,0.05); border:1px solid rgba(201,168,76,0.2); padding:32px; line-height:2;">
                    <p style="font-size:10px;letter-spacing:4px;text-transform:uppercase;color:var(--gold);margin-bottom:20px;">Coordonnées Bancaires</p>
                    <p><span style="color:var(--text-muted);font-size:12px;letter-spacing:2px;">BANQUE :</span> <strong>STB — Société Tunisienne de Banque</strong></p>
                    <p><span style="color:var(--text-muted);font-size:12px;letter-spacing:2px;">IBAN :</span> <strong>TN59 1000 0067 0000 1234 5678 901</strong></p>
                    <p><span style="color:var(--text-muted);font-size:12px;letter-spacing:2px;">BIC :</span> <strong>STBKTNTT</strong></p>
                    <p><span style="color:var(--text-muted);font-size:12px;letter-spacing:2px;">RÉFÉRENCE :</span> <strong>RES-<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></strong></p>
                    <p><span style="color:var(--text-muted);font-size:12px;letter-spacing:2px;">MONTANT :</span> <strong style="color:var(--gold-light);"><?= number_format($montant, 2, ',', ' ') ?> TND</strong></p>
                </div>
                <p style="margin-top:16px;font-size:13px;color:var(--text-muted);">
                    Votre réservation sera confirmée à réception du virement (1-3 jours ouvrables).
                </p>
            </div>

            <!-- Espèces -->
            <div id="form-especes" style="display:none;">
                <div style="background:rgba(201,168,76,0.05); border:1px solid rgba(201,168,76,0.2); padding:40px; text-align:center;">
                    <div style="font-size:48px;margin-bottom:16px;">🏨</div>
                    <h3 style="font-family:var(--font-serif);font-size:28px;color:var(--cream-light);margin-bottom:12px;">Paiement à la Réception</h3>
                    <p style="color:var(--text-muted);font-size:14px;max-width:400px;margin:0 auto;">
                        Réglez le montant de <strong style="color:var(--gold-light);"><?= number_format($montant, 0, ',', ' ') ?> TND</strong> directement à votre arrivée à l'hôtel. Nous acceptons les espèces et les chèques.
                    </p>
                </div>
            </div>

            <div class="form-submit" style="margin-top:36px;">
                <button type="submit" class="btn-submit" id="btn-pay">
                    Confirmer le Paiement — <?= number_format($montant, 0, ',', ' ') ?> TND
                </button>
            </div>
        </form>

        <?php endif; ?>
    </div>
</div>

<style>
.method-btn {
    padding: 14px 24px;
    background: transparent;
    border: 1px solid rgba(201,168,76,0.3);
    color: var(--text-muted);
    font-family: var(--font-sans);
    font-size: 12px;
    letter-spacing: 2px;
    cursor: pointer;
    transition: var(--transition);
}
.method-btn:hover { border-color: var(--gold); color: var(--cream); }
.method-btn.active { background: var(--gold); color: var(--black); border-color: var(--gold); font-weight:500; }
</style>

<script>
// Sélection méthode
function selectMethod(m) {
    document.querySelectorAll('.method-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + m).classList.add('active');
    document.getElementById('methode-input').value = m;
    ['carte','virement','especes'].forEach(x => {
        document.getElementById('form-' + x).style.display = x === m ? '' : 'none';
    });
    const btn = document.getElementById('btn-pay');
    if (m === 'virement') btn.textContent = 'Enregistrer le virement';
    else if (m === 'especes') btn.textContent = 'Confirmer — Paiement à l\'arrivée';
    else btn.textContent = 'Confirmer le Paiement — <?= number_format($montant, 0, ',', ' ') ?> TND';
}

// Formatage numéro carte
document.getElementById('num_carte')?.addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '').substring(0, 16);
    this.value = v.replace(/(.{4})/g, '$1 ').trim();
    document.getElementById('preview-num').textContent =
        v.padEnd(16, '•').replace(/(.{4})/g, '$1 ').trim();
});

// Formatage expiry
document.getElementById('expiry')?.addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '');
    if (v.length >= 2) v = v.substring(0,2) + '/' + v.substring(2,4);
    this.value = v;
    document.getElementById('preview-exp').textContent = this.value || 'MM/AA';
});

// Nom carte
document.querySelector('[name="nom_carte"]')?.addEventListener('input', function() {
    document.getElementById('preview-nom').textContent = this.value.toUpperCase() || 'VOTRE NOM';
});
</script>

<?php require_once 'includes/footer.php'; ?>
