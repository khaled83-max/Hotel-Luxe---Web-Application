<?php
require_once 'includes/db.php';

$errors  = [];
$success = false;

// Charger toutes les chambres
$stmt   = $pdo->query("SELECT * FROM chambres WHERE disponible = 1 ORDER BY prix ASC");
$rooms  = $stmt->fetchAll();

// Chambre pré-sélectionnée via URL
$selected_room = isset($_GET['chambre']) ? (int)$_GET['chambre'] : 0;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chambre_id   = (int)trim($_POST['chambre_id'] ?? 0);
    $nom          = trim($_POST['nom']          ?? '');
    $prenom       = trim($_POST['prenom']       ?? '');
    $email        = trim($_POST['email']        ?? '');
    $telephone    = trim($_POST['telephone']    ?? '');
    $date_arrivee = trim($_POST['date_arrivee'] ?? '');
    $date_depart  = trim($_POST['date_depart']  ?? '');
    $nb_personnes = (int)trim($_POST['nb_personnes'] ?? 1);
    $message      = trim($_POST['message']      ?? '');

    // Validations
    if (!$chambre_id)      $errors[] = 'Veuillez sélectionner une chambre.';
    if (!$nom)             $errors[] = 'Le nom est requis.';
    if (!$prenom)          $errors[] = 'Le prénom est requis.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
    if (!$date_arrivee)    $errors[] = 'La date d\'arrivée est requise.';
    if (!$date_depart)     $errors[] = 'La date de départ est requise.';

    if ($date_arrivee && $date_depart) {
        $d1 = new DateTime($date_arrivee);
        $d2 = new DateTime($date_depart);
        if ($d2 <= $d1) $errors[] = 'La date de départ doit être après la date d\'arrivée.';
        if ($d1 < new DateTime('today')) $errors[] = 'La date d\'arrivée ne peut pas être dans le passé.';
    }

    if (empty($errors)) {
        // Calculer le prix total
        $stmtR     = $pdo->prepare("SELECT prix FROM chambres WHERE id = ?");
        $stmtR->execute([$chambre_id]);
        $chambre   = $stmtR->fetch();
        $nuits     = (new DateTime($date_arrivee))->diff(new DateTime($date_depart))->days;
        $prix_total = $chambre['prix'] * $nuits;

        $stmt = $pdo->prepare("
            INSERT INTO reservations
                (chambre_id, nom, prenom, email, telephone, date_arrivee, date_depart, nb_personnes, message, prix_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$chambre_id, $nom, $prenom, $email, $telephone, $date_arrivee, $date_depart, $nb_personnes, $message, $prix_total]);

        $reservation_id = $pdo->lastInsertId();
        header("Location: confirmation.php?id=" . $reservation_id);
        exit;
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<div style="height:80px;"></div>

<div class="reservation-section">
    <div class="reservation-inner">
        <div class="section-header">
            <p class="section-eyebrow">Votre Séjour</p>
            <h1 class="section-title">Formulaire de <em>Réservation</em></h1>
            <div class="ornament">✦ ✦ ✦</div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin-bottom:24px;">
                <?php foreach ($errors as $e): ?>
                    <div>⚠ <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="reservation.php">
            <div class="form-grid">

                <!-- Chambre -->
                <div class="form-group full">
                    <label for="chambre_id">Chambre souhaitée *</label>
                    <select name="chambre_id" id="chambre_id" required>
                        <option value="">— Choisir une chambre —</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= $r['id'] ?>"
                                    data-prix="<?= $r['prix'] ?>"
                                    <?= ($selected_room == $r['id'] || (isset($_POST['chambre_id']) && $_POST['chambre_id'] == $r['id'])) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['nom']) ?> — <?= number_format($r['prix'], 0, ',', ' ') ?> TND / nuit
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Dates -->
                <div class="form-group">
                    <label for="date_arrivee">Date d'arrivée *</label>
                    <input type="date" name="date_arrivee" id="date_arrivee" required
                           value="<?= htmlspecialchars($_POST['date_arrivee'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="date_depart">Date de départ *</label>
                    <input type="date" name="date_depart" id="date_depart" required
                           value="<?= htmlspecialchars($_POST['date_depart'] ?? '') ?>">
                </div>

                <!-- Aperçu prix -->
                <div class="form-group full">
                    <div id="price-preview" style="display:none; background:rgba(201,168,76,0.06); border:1px solid rgba(201,168,76,0.25); padding:20px 24px; text-align:center;">
                    </div>
                </div>

                <!-- Identité -->
                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" name="prenom" id="prenom" required placeholder="Votre prénom"
                           value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" name="nom" id="nom" required placeholder="Votre nom"
                           value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" name="email" id="email" required placeholder="votre@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" name="telephone" id="telephone" placeholder="+216 XX XXX XXX"
                           value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="nb_personnes">Nombre de personnes *</label>
                    <select name="nb_personnes" id="nb_personnes" required>
                        <?php for ($i = 1; $i <= 6; $i++): ?>
                            <option value="<?= $i ?>" <?= (($_POST['nb_personnes'] ?? 1) == $i) ? 'selected' : '' ?>>
                                <?= $i ?> personne<?= $i > 1 ? 's' : '' ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label for="message">Demandes particulières</label>
                    <textarea name="message" id="message" placeholder="Anniversaire, lit bébé, régime alimentaire..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-submit">
                <button type="submit" class="btn-submit">Confirmer la Réservation</button>
                <p style="margin-top:16px; font-size:12px; color:var(--text-muted);">
                    Vous recevrez une confirmation par email dans les 24 heures.
                </p>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
