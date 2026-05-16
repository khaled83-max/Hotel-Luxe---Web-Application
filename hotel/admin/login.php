<?php
session_start();
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_user'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Identifiants incorrects.';
    }
}

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration — Le Grand Palais</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div style="color:var(--gold); font-size:10px; letter-spacing:4px; margin-bottom:8px;">✦ ESPACE PRIVÉ ✦</div>
        <h1>Administration</h1>
        <p class="sub">Le Grand Palais</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group" style="margin-bottom:16px; text-align:left;">
                <label>Identifiant</label>
                <input type="text" name="username" required placeholder="admin" autocomplete="username">
            </div>
            <div class="form-group" style="margin-bottom:28px; text-align:left;">
                <label>Mot de passe</label>
                <input type="password" name="password" required placeholder="••••••••" autocomplete="current-password">
            </div>
            <button type="submit" class="btn-submit" style="width:100%; padding:16px;">
                Se connecter
            </button>
        </form>

        <p style="margin-top:24px; font-size:11px; color:var(--text-muted); letter-spacing:1px;">
            Accès réservé au personnel autorisé
        </p>
    </div>
</div>
</body>
</html>
