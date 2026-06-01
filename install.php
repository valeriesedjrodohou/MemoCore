<?php
// ============================================================
// MémoCore - Script d'installation automatique
// ============================================================

$step = $_GET['step'] ?? 1;
$message = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 1) {
        // Test de connexion à la base de données
        $host = trim($_POST['db_host'] ?? 'localhost');
        $name = trim($_POST['db_name'] ?? 'memocore');
        $user = trim($_POST['db_user'] ?? 'root');
        $pass = $_POST['db_pass'] ?? '';
        
        try {
            $pdo = new PDO("mysql:host=$host", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            // Créer la base de données
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");
            
            // Exécuter le script SQL instruction par instruction
            $sql = file_get_contents(__DIR__ . '/sql/memocore.sql');
            // Supprimer les lignes de création de base qui sont déjà exécutées
            $sql = preg_replace('/CREATE DATABASE.*?;/s', '', $sql);
            $sql = preg_replace('/USE\s+`?\w+`?\s*;/s', '', $sql);
            
            // Découper et exécuter chaque instruction séparément
            $statements = array_filter(array_map('trim', explode(";\n", $sql)));
            foreach ($statements as $stmt) {
                $stmt = rtrim($stmt, ';');
                if (!empty($stmt) && $stmt !== '') {
                    $pdo->exec($stmt);
                }
            }
            
            // Mettre à jour le fichier de configuration (échapper les quotes)
            $configContent = file_get_contents(__DIR__ . '/config/database.php');
            $host_escaped = addslashes($host);
            $name_escaped = addslashes($name);
            $user_escaped = addslashes($user);
            $pass_escaped = addslashes($pass);
            
            $configContent = preg_replace("/define\('DB_HOST',\s*'[^']*'\);/", "define('DB_HOST', '$host_escaped');", $configContent);
            $configContent = preg_replace("/define\('DB_NAME',\s*'[^']*'\);/", "define('DB_NAME', '$name_escaped');", $configContent);
            $configContent = preg_replace("/define\('DB_USER',\s*'[^']*'\);/", "define('DB_USER', '$user_escaped');", $configContent);
            $configContent = preg_replace("/define\('DB_PASS',\s*'[^']*'\);/", "define('DB_PASS', '$pass_escaped');", $configContent);
            file_put_contents(__DIR__ . '/config/database.php', $configContent);
            
            $success = true;
            $step = 2;
        } catch (PDOException $e) {
            $error = 'Erreur de connexion : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - MémoCore</title>
    <link rel="stylesheet" href="app/assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" style="max-width:560px;">
            <div class="brand-icon-lg">M</div>
            <h1>Installation de MémoCore</h1>
            <p class="auth-subtitle">Configuration de la base de données</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    ✅ Installation réussie ! La base de données a été créée et les données de test ont été insérées.<br><br>
                    <strong>Comptes de test (mot de passe : MemoCore2024!) :</strong><br>
                    👨‍💼 Admin : admin@memocore.com<br>
                    🎓 Étudiant : j.mbemba@memocore.com<br>
                    👨‍🏫 Encadreur : p.ngassapa@memocore.com<br>
                    ⚖️ Jury : a.tchikosi@memocore.com<br><br>
                    <a href="index.php" class="btn btn-primary btn-lg" style="width:100%;">🚀 Accéder à MémoCore</a>
                </div>
            <?php else: ?>
                <form method="POST" data-validate>
                    <div class="form-group">
                        <label class="form-label">Hôte de la base de données</label>
                        <input type="text" name="db_host" class="form-control" value="localhost" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom de la base de données</label>
                        <input type="text" name="db_name" class="form-control" value="memocore" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Utilisateur MySQL</label>
                        <input type="text" name="db_user" class="form-control" value="root" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mot de passe MySQL</label>
                        <input type="password" name="db_pass" class="form-control" placeholder="Laisser vide si pas de mot de passe">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">🔧 Installer MémoCore</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
