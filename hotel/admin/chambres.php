<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Créer le dossier uploads s'il n'existe pas
$upload_dir = '../assets/img/chambres/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// ── ACTIONS POST ──
$success = false;
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;

    if ($action === 'ajouter') {
        try {
            $nom = $_POST['nom'] ?? '';
            $type = $_POST['type'] ?? '';
            $description = $_POST['description'] ?? '';
            $prix = (float)($_POST['prix'] ?? 0);
            $capacite = (int)($_POST['capacite'] ?? 2);
            $disponible = isset($_POST['disponible']) ? 1 : 0;
            
            // Traiter l'upload d'image
            $image = 'default.jpg';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['image']['tmp_name'];
                $file_name = $_FILES['image']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                // Vérifier que c'est une image
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($file_ext, $allowed_ext)) {
                    // Créer un nom unique
                    $new_filename = 'chambre_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                    $file_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        $image = $new_filename;
                    } else {
                        $error = 'Erreur lors du téléchargement de l\'image';
                    }
                } else {
                    $error = 'Format d\'image non autorisé. Acceptés : JPG, PNG, GIF, WebP';
                }
            }

            if (!$error && $nom && $type && $prix > 0) {
                $pdo->prepare("
                    INSERT INTO chambres (nom, type, description, prix, capacite, image, disponible)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ")->execute([$nom, $type, $description, $prix, $capacite, $image, $disponible]);
                $success = 'Chambre ajoutée avec succès';
            } elseif (!$error) {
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
            $type = $_POST['type'] ?? '';
            $description = $_POST['description'] ?? '';
            $prix = (float)($_POST['prix'] ?? 0);
            $capacite = (int)($_POST['capacite'] ?? 2);
            $disponible = isset($_POST['disponible']) ? 1 : 0;
            
            // Récupérer l'image actuelle
            $stmtImg = $pdo->prepare("SELECT image FROM chambres WHERE id=?");
            $stmtImg->execute([$id]);
            $current_image = $stmtImg->fetchColumn();
            $image = $current_image;
            
            // Traiter le nouvel upload d'image
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['image']['tmp_name'];
                $file_name = $_FILES['image']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($file_ext, $allowed_ext)) {
                    $new_filename = 'chambre_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                    $file_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        // Supprimer l'ancienne image si elle n'est pas par défaut
                        if ($current_image !== 'default.jpg' && file_exists($upload_dir . $current_image)) {
                            unlink($upload_dir . $current_image);
                        }
                        $image = $new_filename;
                    } else {
                        $error = 'Erreur lors du téléchargement de l\'image';
                    }
                } else {
                    $error = 'Format d\'image non autorisé';
                }
            }

            if (!$error && $id && $nom && $type && $prix > 0) {
                $pdo->prepare("
                    UPDATE chambres SET nom=?, type=?, description=?, prix=?, capacite=?, image=?, disponible=?
                    WHERE id=?
                ")->execute([$nom, $type, $description, $prix, $capacite, $image, $disponible, $id]);
                $success = 'Chambre modifiée avec succès';
            } elseif (!$error) {
                $error = 'Veuillez remplir tous les champs obligatoires';
            }
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }

    if ($action === 'supprimer') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            
            // Récupérer et supprimer l'image
            $stmtImg = $pdo->prepare("SELECT image FROM chambres WHERE id=?");
            $stmtImg->execute([$id]);
            $image_to_delete = $stmtImg->fetchColumn();
            if ($image_to_delete !== 'default.jpg' && file_exists($upload_dir . $image_to_delete)) {
                unlink($upload_dir . $image_to_delete);
            }
            
            $pdo->prepare("DELETE FROM chambres WHERE id=?")->execute([$id]);
            $success = 'Chambre supprimée avec succès';
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }

    header('Location: chambres.php?msg=' . ($success ? 'success' : 'error'));
    exit;
}

// ── RECUPERER LES CHAMBRES ──
$chambres = $pdo->query("SELECT * FROM chambres ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Chambres — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; }
        .modal.active { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; color: var(--dark); padding: 30px; border-radius: 8px; width: 90%; max-width: 600px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; color: var(--dark); background: white; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; }
        .btn-primary { background: var(--gold); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-success { background: #5cb85c; color: white; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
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
        <li><a href="chambres.php" style="color:var(--gold);">Chambres</a></li>
        <li><a href="employes.php">Employés</a></li>
        <li><a href="../index.php">Site public</a></li>
        <li><a href="logout.php" style="color:#dc3545;">Déconnexion</a></li>
    </ul>
</nav>

<div class="admin-wrap">
    <div class="admin-header">
        <div>
            <h1>Gestion des Chambres</h1>
            <p style="color:var(--text-muted); font-size:13px; margin-top:6px; letter-spacing:1px;">
                Gérez l'inventaire des chambres de l'hôtel
            </p>
        </div>
        <button class="btn btn-primary" onclick="openModal('add')">+ Ajouter une chambre</button>
    </div>

    <!-- Messages -->
    <?php if ($_GET['msg'] ?? false): ?>
        <div class="alert alert-<?= $_GET['msg'] === 'success' ? 'success' : 'error' ?>">
            <?= $_GET['msg'] === 'success' ? 'Opération effectuée avec succès' : 'Une erreur est survenue' ?>
        </div>
    <?php endif; ?>

    <!-- Tableau des chambres -->
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Capacité</th>
                    <th>Prix (TND)</th>
                    <th>Disponibilité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($chambres)): ?>
                    <tr><td colspan="7" style="text-align:center; color:var(--text-muted); padding:40px;">Aucune chambre enregistrée</td></tr>
                <?php endif; ?>
                <?php foreach ($chambres as $ch): ?>
                <tr>
                    <td style="color:var(--gold); font-family:var(--font-serif);">#<?= str_pad($ch['id'], 3, '0', STR_PAD_LEFT) ?></td>
                    <td><?= htmlspecialchars($ch['nom']) ?></td>
                    <td><span style="background:var(--gold); color:white; padding:4px 8px; border-radius:4px; font-size:12px;"><?= ucfirst($ch['type']) ?></span></td>
                    <td><?= $ch['capacite'] ?> pers.</td>
                    <td style="color:var(--gold-light);"><?= number_format($ch['prix'], 2, ',', ' ') ?></td>
                    <td>
                        <span style="padding:4px 8px; border-radius:4px; background:<?= $ch['disponible'] ? '#d4edda' : '#f8d7da' ?>; color:<?= $ch['disponible'] ? '#155724' : '#721c24' ?>; font-size:12px;">
                            <?= $ch['disponible'] ? 'Disponible' : 'Indisponible' ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:5px;">
                        <button class="btn btn-primary" style="padding:6px 12px; font-size:12px;" onclick="editChambre(<?= htmlspecialchars(json_encode($ch)) ?>)">Modifier</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Êtes-vous sûr ?')">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $ch['id'] ?>">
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
        <h2 id="modalTitle">Ajouter une chambre</h2>
        <form method="POST" id="chambresForm">
            <input type="hidden" name="action" id="formAction" value="ajouter">
            <input type="hidden" name="id" id="formId">

            <div class="form-group">
                <label>Nom de la chambre *</label>
                <input type="text" name="nom" id="formNom" required>
            </div>

            <div class="form-group">
                <label>Type *</label>
                <select name="type" id="formType" required>
                    <option value="">-- Sélectionner --</option>
                    <option value="simple">Simple</option>
                    <option value="double">Double</option>
                    <option value="suite">Suite</option>
                    <option value="penthouse">Penthouse</option>
                </select>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="formDescription"></textarea>
            </div>

            <div class="form-group">
                <label>Prix par nuit (TND) *</label>
                <input type="number" name="prix" id="formPrix" step="0.01" required>
            </div>

            <div class="form-group">
                <label>Capacité (personnes) *</label>
                <input type="number" name="capacite" id="formCapacite" min="1" value="2" required>
            </div>

            <div class="form-group">
                <label>URL de l'image</label>
                <input type="text" name="image" id="formImage" value="default.jpg">
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" name="disponible" id="formDisponible" checked>
                <label for="formDisponible" style="margin-bottom:0;">Disponible</label>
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
        document.getElementById('modalTitle').textContent = 'Ajouter une chambre';
        document.getElementById('formAction').value = 'ajouter';
        document.getElementById('chambresForm').reset();
        document.getElementById('formCapacite').value = '2';
        document.getElementById('formImage').value = 'default.jpg';
    }
}

function closeModal() {
    document.getElementById('modal').classList.remove('active');
}

function editChambre(chambre) {
    document.getElementById('modal').classList.add('active');
    document.getElementById('modalTitle').textContent = 'Modifier la chambre';
    document.getElementById('formAction').value = 'modifier';
    document.getElementById('formId').value = chambre.id;
    document.getElementById('formNom').value = chambre.nom;
    document.getElementById('formType').value = chambre.type;
    document.getElementById('formDescription').value = chambre.description || '';
    document.getElementById('formPrix').value = chambre.prix;
    document.getElementById('formCapacite').value = chambre.capacite;
    document.getElementById('formImage').value = chambre.image || 'default.jpg';
    document.getElementById('formDisponible').checked = chambre.disponible === 1;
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
