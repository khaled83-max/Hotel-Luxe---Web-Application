<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ── ACTIONS POST ──
$success = false;
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;

    if ($action === 'ajouter') {
        try {
            $nom = $_POST['nom'] ?? '';
            $prenom = $_POST['prenom'] ?? '';
            $email = $_POST['email'] ?? '';
            $telephone = $_POST['telephone'] ?? '';
            $poste = $_POST['poste'] ?? '';
            $date_embauche = $_POST['date_embauche'] ?? date('Y-m-d');
            $salaire = (float)($_POST['salaire'] ?? 0);
            $statut = $_POST['statut'] ?? 'actif';

            if ($nom && $prenom && $email && $poste) {
                $pdo->prepare("
                    INSERT INTO employes (nom, prenom, email, telephone, poste, date_embauche, salaire, statut)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([$nom, $prenom, $email, $telephone, $poste, $date_embauche, $salaire, $statut]);
                $success = 'Employé ajouté avec succès';
            } else {
                $error = 'Veuillez remplir tous les champs obligatoires';
            }
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }

    if ($action === 'modifier') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $nom = $_POST['nom'] ?? '';
            $prenom = $_POST['prenom'] ?? '';
            $email = $_POST['email'] ?? '';
            $telephone = $_POST['telephone'] ?? '';
            $poste = $_POST['poste'] ?? '';
            $date_embauche = $_POST['date_embauche'] ?? date('Y-m-d');
            $salaire = (float)($_POST['salaire'] ?? 0);
            $statut = $_POST['statut'] ?? 'actif';

            if ($id && $nom && $prenom && $email && $poste) {
                $pdo->prepare("
                    UPDATE employes SET nom=?, prenom=?, email=?, telephone=?, poste=?, date_embauche=?, salaire=?, statut=?
                    WHERE id=?
                ")->execute([$nom, $prenom, $email, $telephone, $poste, $date_embauche, $salaire, $statut, $id]);
                $success = 'Employé modifié avec succès';
            }
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }

    if ($action === 'supprimer') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM employes WHERE id=?")->execute([$id]);
            $success = 'Employé supprimé avec succès';
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }

    header('Location: employes.php?msg=' . ($success ? 'success' : 'error'));
    exit;
}

// ── RECUPERER LES EMPLOYES ──
$employes = $pdo->query("SELECT * FROM employes ORDER BY nom ASC")->fetchAll();

// ── STATS ──
$total_employes = count($employes);
$employes_actifs = $pdo->query("SELECT COUNT(*) FROM employes WHERE statut='actif'")->fetchColumn();
$postes = array_unique(array_map(fn($e) => $e['poste'], $employes));

// Traduction des postes
$postes_labels = [
    'reception' => 'Réception',
    'gouvernante' => 'Gouvernante',
    'chef_cuisine' => 'Chef Cuisine',
    'serveur' => 'Serveur',
    'portier' => 'Portier',
    'nettoyage' => 'Nettoyage',
    'maintenance' => 'Maintenance',
    'direction' => 'Direction'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Employés — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; overflow-y: auto; }
        .modal.active { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; color: var(--dark); padding: 30px; border-radius: 8px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; color: var(--dark); background: white; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-row .form-group { margin-bottom: 0; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; }
        .btn-primary { background: var(--gold); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-success { background: #5cb85c; color: white; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid var(--gold); }
        .stat-number { font-size: 28px; font-weight: bold; color: var(--gold); display: block; }
        .stat-label { color: var(--text-muted); font-size: 13px; margin-top: 5px; }
    </style>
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
        <li><a href="dashboard.php">Tableau de bord</a></li>
        <li><a href="reservations.php">Réservations</a></li>
        <li><a href="chambres.php">Chambres</a></li>
        <li><a href="employes.php" style="color:var(--gold);">Employés</a></li>
        <li><a href="../index.php">Site public</a></li>
        <li><a href="logout.php" style="color:#dc3545;">Déconnexion</a></li>
    </ul>
</nav>

<div class="admin-wrap">
    <div class="admin-header">
        <div>
            <h1>Gestion des Employés</h1>
            <p style="color:var(--text-muted); font-size:13px; margin-top:6px; letter-spacing:1px;">
                Gérez l'équipe de l'hôtel
            </p>
        </div>
        <button class="btn btn-primary" onclick="openModal('add')">+ Ajouter un employé</button>
    </div>

    <!-- Messages -->
    <?php if ($_GET['msg'] ?? false): ?>
        <div class="alert alert-<?= $_GET['msg'] === 'success' ? 'success' : 'error' ?>">
            <?= $_GET['msg'] === 'success' ? 'Opération effectuée avec succès' : 'Une erreur est survenue' ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?= $total_employes ?></span>
            <div class="stat-label">Total employés</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" style="color:#5cb85c;"><?= $employes_actifs ?></span>
            <div class="stat-label">Actifs</div>
        </div>
    </div>

    <!-- Tableau des employés -->
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom</th>
                    <th>Poste</th>
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Date embauche</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employes)): ?>
                    <tr><td colspan="8" style="text-align:center; color:var(--text-muted); padding:40px;">Aucun employé enregistré</td></tr>
                <?php endif; ?>
                <?php foreach ($employes as $emp): ?>
                <tr>
                    <td style="color:var(--gold); font-family:var(--font-serif);">#<?= str_pad($emp['id'], 3, '0', STR_PAD_LEFT) ?></td>
                    <td><?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?></td>
                    <td><span style="background:var(--gold); color:white; padding:4px 8px; border-radius:4px; font-size:12px;"><?= $postes_labels[$emp['poste']] ?? ucfirst(str_replace('_', ' ', $emp['poste'])) ?></span></td>
                    <td style="color:var(--text-muted); font-size:13px;"><?= htmlspecialchars($emp['email']) ?></td>
                    <td><?= htmlspecialchars($emp['telephone'] ?? '-') ?></td>
                    <td><?= date('d/m/Y', strtotime($emp['date_embauche'])) ?></td>
                    <td>
                        <span style="padding:4px 8px; border-radius:4px; background:<?= $emp['statut'] === 'actif' ? '#d4edda' : '#f8d7da' ?>; color:<?= $emp['statut'] === 'actif' ? '#155724' : '#721c24' ?>; font-size:12px;">
                            <?= ucfirst($emp['statut']) ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:5px;">
                        <button class="btn btn-primary" style="padding:6px 12px; font-size:12px;" onclick="editEmploye(<?= htmlspecialchars(json_encode($emp)) ?>)">Modifier</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Êtes-vous sûr ?')">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                            <button type="submit" class="btn btn-danger" style="padding:6px 12px; font-size:12px;">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ajouter/Modifier -->
<div id="modal" class="modal">
    <div class="modal-content">
        <h2 id="modalTitle">Ajouter un employé</h2>
        <form method="POST" id="employesForm">
            <input type="hidden" name="action" id="formAction" value="ajouter">
            <input type="hidden" name="id" id="formId">

            <div class="form-row">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" id="formNom" required>
                </div>
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" id="formPrenom" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="formEmail" required>
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="tel" name="telephone" id="formTelephone">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Poste *</label>
                    <select name="poste" id="formPoste" required>
                        <option value="">-- Sélectionner --</option>
                        <option value="reception">Réception</option>
                        <option value="gouvernante">Gouvernante</option>
                        <option value="chef_cuisine">Chef Cuisine</option>
                        <option value="serveur">Serveur</option>
                        <option value="portier">Portier</option>
                        <option value="nettoyage">Nettoyage</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="direction">Direction</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select name="statut" id="formStatut">
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                        <option value="conge">Congé</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Date d'embauche</label>
                    <input type="date" name="date_embauche" id="formDateEmbauche">
                </div>
                <div class="form-group">
                    <label>Salaire mensuel (TND)</label>
                    <input type="number" name="salaire" id="formSalaire" step="0.01">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(mode) {
    document.getElementById('modal').classList.add('active');
    if (mode === 'add') {
        document.getElementById('modalTitle').textContent = 'Ajouter un employé';
        document.getElementById('formAction').value = 'ajouter';
        document.getElementById('employesForm').reset();
        document.getElementById('formDateEmbauche').valueAsDate = new Date();
        document.getElementById('formStatut').value = 'actif';
    }
}

function closeModal() {
    document.getElementById('modal').classList.remove('active');
}

function editEmploye(employe) {
    document.getElementById('modal').classList.add('active');
    document.getElementById('modalTitle').textContent = 'Modifier l\'employé';
    document.getElementById('formAction').value = 'modifier';
    document.getElementById('formId').value = employe.id;
    document.getElementById('formNom').value = employe.nom;
    document.getElementById('formPrenom').value = employe.prenom;
    document.getElementById('formEmail').value = employe.email;
    document.getElementById('formTelephone').value = employe.telephone || '';
    document.getElementById('formPoste').value = employe.poste;
    document.getElementById('formStatut').value = employe.statut;
    document.getElementById('formDateEmbauche').value = employe.date_embauche;
    document.getElementById('formSalaire').value = employe.salaire || '';
}

document.addEventListener('click', (e) => {
    const modal = document.getElementById('modal');
    if (e.target === modal) {
        closeModal();
    }
});
</script>

</body>
</html>
