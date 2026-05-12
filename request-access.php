<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    if (in_array($role, ['seller','delivery','moderator'])) {
        $exists = $pdo->prepare("SELECT id FROM user_roles WHERE user_id=? AND role=?");
        $exists->execute([$_SESSION['user_id'], $role]);
        if ($exists->fetch()) {
            $error = 'Vous avez déjà demandé ce rôle.';
        } else {
            $pdo->prepare("INSERT INTO user_roles (user_id, role, is_approved) VALUES (?, ?, 0)")->execute([$_SESSION['user_id'], $role]);
            $success = 'Demande envoyée. Elle sera examinée par un admin.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demander un accès - TechMarket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <main class="container">
        <h1>Demander un rôle</h1>
        <?php if (isset($error)): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
        <?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <form method="post">
            <label>Choisissez un rôle :</label>
            <select name="role" required>
                <option value="seller">Vendeur</option>
                <option value="delivery">Livreur</option>
                <option value="moderator">Modérateur</option>
            </select>
            <button type="submit" class="btn primary">Envoyer la demande</button>
        </form>
    </main>
</body>
</html>