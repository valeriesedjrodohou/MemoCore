<?php
// ============================================================
// MémoCore - Page de connexion
// ============================================================

require_once 'app/helpers/auth.php';

// Rediriger si déjà connecté
if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user['role'] === 'administrateur') header('Location: dashboard_admin.php');
    elseif ($user['role'] === 'encadreur') header('Location: dashboard_encadreur.php');
    elseif ($user['role'] === 'jury') header('Location: dashboard_jury.php');
    else header('Location: dashboard_etudiant.php');
    exit;
}

$error = '';
$success = '';

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'compte_non_valide') $error = 'Votre compte n\'a pas encore été validé par un administrateur.';
    elseif ($_GET['error'] === 'acces_interdit') $error = 'Vous n\'avez pas les droits pour accéder à cette page.';
    elseif ($_GET['error'] === 'connexion_requise') $error = 'Vous devez être connecté pour lire le PDF complet. Connectez-vous pour accéder à ce contenu.';
}

// Récupérer l'URL de redirection après connexion
$redirect = $_GET['redirect'] ?? '';

if (isset($_GET['registered'])) $success = 'Inscription réussie ! Votre compte est en attente de validation.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['mot_de_passe'] ?? '';
    
    $result = login($email, $password);
    if ($result['success']) {
        $user = $result['user'];
        // Rediriger vers l'URL demandée si présente
        $redirectUrl = !empty($_POST['redirect']) ? $_POST['redirect'] : '';
        if (!empty($redirectUrl)) {
            header('Location: ' . $redirectUrl);
        } elseif ($user['role'] === 'administrateur') header('Location: dashboard_admin.php');
        elseif ($user['role'] === 'encadreur') header('Location: dashboard_encadreur.php');
        elseif ($user['role'] === 'jury') header('Location: dashboard_jury.php');
        else header('Location: dashboard_etudiant.php');
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - MémoCore</title>
    <link rel="stylesheet" href="app/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="brand-icon-lg">M</div>
            <h1>Connexion</h1>
            <p class="auth-subtitle">Accédez à votre espace MémoCore</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" data-validate>
                <?php if (!empty($redirect)): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Adresse email</label>
                    <input type="email" name="email" class="form-control" required placeholder="votre@email.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="mot_de_passe" class="form-control" required placeholder="Votre mot de passe">
                </div>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Se connecter</button>
            </form>
            
            <div class="auth-footer">
                Pas encore de compte ? <a href="register.php">Créer un compte</a>
            </div>
        </div>
    </div>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
