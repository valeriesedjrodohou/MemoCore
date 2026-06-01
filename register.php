<?php
// ============================================================
// MémoCore - Page d'inscription
// ============================================================

require_once 'app/helpers/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'mot_de_passe' => $_POST['mot_de_passe'] ?? '',
        'role' => $_POST['role'] ?? 'etudiant',
        'niveau' => $_POST['niveau'] ?? null,
        'filiere' => $_POST['filiere'] ?? null
    ];
    
    // Validations
    if (empty($data['nom']) || empty($data['prenom']) || empty($data['email']) || empty($data['mot_de_passe'])) {
        $error = 'Tous les champs obligatoires doivent être remplis.';
    } elseif (strlen($data['mot_de_passe']) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (empty($data['filiere'])) {
        $error = 'Veuillez sélectionner votre filière.';
    } elseif ($data['role'] === 'etudiant' && empty($data['niveau'])) {
        $error = 'Veuillez sélectionner votre niveau d\'études.';
    } else {
        $result = register($data);
        if ($result['success']) {
            header('Location: login.php?registered=1');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$filieres = [
    'SIL' => 'SIL - Systèmes d\'Informatique et Logiciels',
    'SI' => 'SI - Système Industriel',
    'FCA' => 'FCA - Finance Comptabilité et Audit',
    'EGP' => 'EGP - Énergie et Génie des Procédés',
    'ER' => 'ER - Énergie Renouvelable',
    'RIT' => 'RIT - Réseaux Informatiques et Télécommunications',
    'Marketing Digital' => 'Marketing Digital',
    'Biotech' => 'Biotech - Biotechnologie',
    'Agro' => 'Agro - Agronomie',
    'Froid et clim' => 'Froid et clim - Froid et Climatisation',
    'Management' => 'Management'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - MémoCore</title>
    <link rel="stylesheet" href="app/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" style="max-width:560px;">
            <div class="brand-icon-lg">M</div>
            <h1>Inscription</h1>
            <p class="auth-subtitle">Créez votre compte MémoCore</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" data-validate>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required placeholder="Votre nom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="prenom" class="form-control" required placeholder="Votre prénom">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Adresse email *</label>
                    <input type="email" name="email" class="form-control" required placeholder="votre@email.com">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Mot de passe *</label>
                    <input type="password" name="mot_de_passe" class="form-control" required placeholder="Minimum 6 caractères">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Rôle *</label>
                    <select name="role" class="form-control" required id="role-select">
                        <option value="etudiant">Étudiant diplômé</option>
                        <option value="encadreur">Encadreur (Professeur)</option>
                        <option value="jury">Jury</option>
                    </select>
                </div>
                
                <div class="form-group" id="niveau-field">
                    <label class="form-label">Niveau *</label>
                    <select name="niveau" class="form-control" id="niveau-select">
                        <option value="">-- Sélectionner --</option>
                        <option value="licence">Licence</option>
                        <option value="master">Master</option>
                        <option value="doctorat">Doctorat</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Filière *</label>
                    <select name="filiere" class="form-control">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($filieres as $code => $label): ?>
                            <option value="<?= $code ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">S'inscrire</button>
            </form>
            
            <div class="auth-footer">
                Déjà inscrit ? <a href="login.php">Se connecter</a>
            </div>
        </div>
    </div>
    
    <script>
    document.getElementById('role-select').addEventListener('change', function() {
        var niveauField = document.getElementById('niveau-field');
        if (this.value === 'etudiant') {
            niveauField.style.display = 'block';
        } else {
            niveauField.style.display = 'none';
        }
    });
    </script>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
