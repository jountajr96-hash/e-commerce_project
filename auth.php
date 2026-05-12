<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
if (isLoggedIn()) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($action === 'signup') {
        $fullName = trim($_POST['full_name'] ?? '');
        $confirm = $_POST['confirm_password'] ?? '';

        if ($password !== $confirm) $error = 'Les mots de passe ne correspondent pas.';
        elseif (strlen($password) < 6) $error = '6 caractères minimum.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Email invalide.';
        else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) $error = 'Email déjà utilisé.';
            else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (email, password_hash, full_name) VALUES (?,?,?)")
                    ->execute([$email, $hash, $fullName]);
                $userId = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO user_roles (user_id, role, is_approved) VALUES (?,'client',1)")
                    ->execute([$userId]);
                $_SESSION['user_id'] = $userId;
                redirect('index.php');
                exit;
            }
        }
    } else {
        $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            redirect('index.php');
            exit;
        } else $error = 'Email ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - TechMarket</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <main class="container auth-page">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title" id="auth-title">Connexion</h1>
                <p class="auth-subtitle" id="auth-subtitle">Connectez-vous à votre compte TechMarket</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post" class="auth-form" id="login-form">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-icon-wrapper">
                        <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <input type="email" name="email" placeholder="votre@email.com" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <div class="input-icon-wrapper">
                        <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" name="password" placeholder="••••••••" required minlength="6">
                    </div>
                </div>
                <button type="submit" class="btn primary full">Se connecter</button>
            </form>
            <form method="post" class="auth-form hidden" id="signup-form">
                <input type="hidden" name="action" value="signup">
                <div class="form-group">
                    <label>Nom complet</label>
                    <div class="input-icon-wrapper">
                        <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" name="full_name" placeholder="Ahmed Ben Ali" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-icon-wrapper">
                        <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <input type="email" name="email" placeholder="votre@email.com" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <div class="input-icon-wrapper">
                        <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" name="password" placeholder="••••••••" required minlength="6">
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirmer le mot de passe</label>
                    <div class="input-icon-wrapper">
                        <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" name="confirm_password" placeholder="••••••••" required minlength="6">
                    </div>
                </div>
                <button type="submit" class="btn primary full">S'inscrire</button>
            </form>
            <p class="auth-toggle">
                <a href="#" id="toggle-link">Pas de compte? S'inscrire</a>
            </p>
        </div>
    </main>
    <script>
        const loginForm = document.getElementById('login-form');
        const signupForm = document.getElementById('signup-form');
        const toggleLink = document.getElementById('toggle-link');
        const title = document.getElementById('auth-title');
        const subtitle = document.getElementById('auth-subtitle');

        toggleLink.addEventListener('click', function(e) {
            e.preventDefault();
            if (signupForm.classList.contains('hidden')) {
                loginForm.classList.add('hidden');
                signupForm.classList.remove('hidden');
                title.textContent = 'Créer un compte';
                subtitle.textContent = 'Rejoignez TechMarket pour commencer vos achats';
                toggleLink.textContent = 'Déjà un compte? Se connecter';
            } else {
                signupForm.classList.add('hidden');
                loginForm.classList.remove('hidden');
                title.textContent = 'Connexion';
                subtitle.textContent = 'Connectez-vous à votre compte TechMarket';
                toggleLink.textContent = "Pas de compte? S'inscrire";
            }
        });
    </script>
</body>
</html>