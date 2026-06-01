<?php
// ============================================================
// MémoCore - Dashboard Étudiant
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';
require_once 'app/models/Utilisateur.php';

requireRole('etudiant');

$user = getCurrentUser();
$memoireModel = new Memoire();
$userModel = new Utilisateur();

$unreadCount = countUnreadNotifications($user['id']);
$notifications = getAllNotifications($user['id']);
$mesMemoires = $memoireModel->getByEtudiant($user['id']);
$encadreurs = $userModel->getEncadreurs();

$success = '';
$error = '';

// Dépôt de mémoire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deposer') {
    $titre = trim($_POST['titre'] ?? '');
    $theme = trim($_POST['theme'] ?? '');
    $resume = trim($_POST['resume'] ?? '');
    $niveau = $_POST['niveau'] ?? '';
    $filiere = $_POST['filiere'] ?? '';
    $annee = $_POST['annee'] ?? '';
    $encadreurId = intval($_POST['encadreur_id'] ?? 0);
    
    // Vérification fichier PDF
    if (empty($_FILES['fichier_pdf']['name'])) {
        $error = 'Veuillez sélectionner un fichier PDF.';
    } elseif ($_FILES['fichier_pdf']['type'] !== 'application/pdf') {
        $error = 'Seuls les fichiers PDF sont acceptés.';
    } elseif ($_FILES['fichier_pdf']['size'] > MAX_FILE_SIZE) {
        $error = 'Le fichier ne doit pas dépasser 50 Mo.';
    } elseif (empty($titre) || empty($theme) || empty($resume) || empty($niveau) || empty($filiere) || empty($annee) || empty($encadreurId)) {
        $error = 'Tous les champs sont obligatoires.';
    } else {
        // Générer un nom de fichier unique
        $extension = pathinfo($_FILES['fichier_pdf']['name'], PATHINFO_EXTENSION);
        $fileName = 'memoire_' . $user['id'] . '_' . time() . '.' . $extension;
        $targetPath = UPLOAD_DIR . $fileName;
        
        if (move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], $targetPath)) {
            $data = [
                'titre' => $titre,
                'theme' => $theme,
                'resume' => $resume,
                'fichier_pdf' => $fileName,
                'niveau' => $niveau,
                'filiere' => $filiere,
                'annee' => $annee,
                'etudiant_id' => $user['id'],
                'encadreur_id' => $encadreurId
            ];
            
            $memoireId = $memoireModel->deposer($data);
            $success = 'Mémoire déposé avec succès ! Il est en attente de validation par votre encadreur.';
            $mesMemoires = $memoireModel->getByEtudiant($user['id']);
        } else {
            $error = 'Erreur lors du téléchargement du fichier.';
        }
    }
}

// Marquer notif
if (isset($_GET['mark_notif'])) {
    markNotificationRead(intval($_GET['mark_notif']), $user['id']);
    header('Location: dashboard_etudiant.php');
    exit;
}
if (isset($_GET['mark_all_notif'])) {
    markAllNotificationsRead($user['id']);
    header('Location: dashboard_etudiant.php');
    exit;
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
    <title>Mon Espace Étudiant - MémoCore</title>
    <link rel="stylesheet" href="app/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="index.php" class="navbar-brand"><span class="brand-icon">M</span> MémoCore</a>
            <ul class="navbar-nav">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="memoires.php">Mémoires</a></li>
                <li><a href="dashboard_etudiant.php" class="active">Mon Espace</a></li>
            </ul>
            <div class="navbar-actions">
                <div style="position:relative;">
                    <div class="notif-bell" id="notif-bell">🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?></div>
                    <div class="notif-dropdown" id="notif-dropdown">
                        <div class="notif-dropdown-header"><h3>Notifications</h3><?php if ($unreadCount > 0): ?><a href="dashboard_etudiant.php?mark_all_notif=1" class="btn btn-sm btn-outline" style="font-size:0.75rem;">Tout marquer lu</a><?php endif; ?></div>
                        <?php foreach (array_slice($notifications, 0, 10) as $notif): ?>
                            <a href="dashboard_etudiant.php?mark_notif=<?= $notif['id'] ?>" class="notif-item <?= $notif['lie'] ? '' : 'unread' ?>" data-notif-id="<?= $notif['id'] ?>">
                                <div class="notif-icon <?= $notif['type'] ?>"><?php $icons = ['inscription_validee'=>'✅','memoire_valide'=>'📄','memoire_rejete'=>'📝','nouveau_commentaire'=>'💬','nouveau_like'=>'❤️','nouveau_memoire_depose'=>'📋']; echo $icons[$notif['type']] ?? '🔔'; ?></div>
                                <div class="notif-content"><p><?= htmlspecialchars($notif['message']) ?></p><div class="notif-time"><?= date('d/m/Y H:i', strtotime($notif['date_notification'])) ?></div></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="user-role-badge role-etudiant">Étudiant</span>
                <a href="logout.php" class="btn btn-sm btn-outline">🚪 Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top:2rem;">
        <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <h1 class="section-title">🎓 Mon Espace Étudiant</h1>
        <p class="section-subtitle">Bienvenue, <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> — <?= ucfirst($user['niveau']) ?> en <?= htmlspecialchars($user['filiere'] ?? '') ?></p>

        <div class="grid-2">
            <!-- Mes mémoires -->
            <div>
                <div class="card" style="margin-bottom:1.5rem;">
                    <div class="card-header"><h2>📚 Mes mémoires (<?= count($mesMemoires) ?>)</h2></div>
                    <div class="card-body">
                        <?php if (empty($mesMemoires)): ?>
                            <div class="empty-state"><div class="empty-icon">📭</div><h3>Aucun mémoire déposé</h3><p>Utilisez le formulaire ci-dessous pour déposer votre premier mémoire.</p></div>
                        <?php else: ?>
                            <?php foreach ($mesMemoires as $m): ?>
                                <div style="padding:1rem 0;border-bottom:1px solid var(--gray-200);display:flex;justify-content:space-between;align-items:flex-start;">
                                    <div>
                                        <h4 style="font-size:0.95rem;margin-bottom:0.25rem;"><?= htmlspecialchars($m['titre']) ?></h4>
                                        <span class="status-badge status-<?= $m['statut'] ?>"><?= $m['statut'] === 'valide' ? '✅ Validé' : ($m['statut'] === 'en_attente' ? '⏳ En attente' : '❌ Rejeté') ?></span>
                                        <span style="font-size:0.8rem;color:var(--gray-400);margin-left:0.5rem;"><?= $m['annee'] ?> — <?= htmlspecialchars($m['encadreur_prenom'] . ' ' . $m['encadreur_nom']) ?></span>
                                        <?php if ($m['statut'] === 'valide'): ?>
                                            <span style="font-size:0.8rem;color:var(--gray-400);margin-left:0.5rem;">❤️ <?= $m['nb_likes'] ?> 💬 <?= $m['nb_commentaires'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($m['motif_rejet']): ?>
                                            <p style="font-size:0.8rem;color:var(--danger);margin-top:0.25rem;">Motif du rejet : <?= htmlspecialchars($m['motif_rejet']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($m['statut'] === 'valide'): ?>
                                        <a href="memoire_detail.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary">Voir</a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Formulaire de dépôt -->
            <div>
                <div class="card">
                    <div class="card-header"><h2>📤 Déposer un nouveau mémoire</h2></div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" data-validate>
                            <input type="hidden" name="action" value="deposer">
                            
                            <div class="form-group">
                                <label class="form-label">Titre du mémoire *</label>
                                <input type="text" name="titre" class="form-control" required placeholder="Titre complet de votre mémoire">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Thème / Mots-clés *</label>
                                <input type="text" name="theme" class="form-control" required placeholder="Ex: Intelligence artificielle, TAL, Réseaux">
                                <p class="form-hint">Séparez les thèmes par des virgules</p>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Résumé *</label>
                                <textarea name="resume" class="form-control" rows="5" required placeholder="Résumé de votre mémoire (minimum 100 caractères)"></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Niveau *</label>
                                    <select name="niveau" class="form-control" required>
                                        <option value="">-- Sélectionner --</option>
                                        <option value="licence" <?= $user['niveau'] === 'licence' ? 'selected' : '' ?>>Licence</option>
                                        <option value="master" <?= $user['niveau'] === 'master' ? 'selected' : '' ?>>Master</option>
                                        <option value="doctorat" <?= $user['niveau'] === 'doctorat' ? 'selected' : '' ?>>Doctorat</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Filière *</label>
                                    <select name="filiere" class="form-control" required id="filiere">
                                        <option value="">-- Sélectionner --</option>
                                        <?php foreach ($filieres as $code => $label): ?>
                                            <option value="<?= $code ?>" <?= $user['filiere'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Année *</label>
                                    <select name="annee" class="form-control" required>
                                        <option value="">-- Sélectionner --</option>
                                        <?php for ($y = date('Y'); $y >= 2015; $y--): ?>
                                            <option value="<?= $y ?>"><?= $y ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Encadreur *</label>
                                    <select name="encadreur_id" class="form-control" required id="encadreur_id">
                                        <option value="">-- Choisir un encadreur --</option>
                                        <?php foreach ($encadreurs as $enc): ?>
                                            <option value="<?= $enc['id'] ?>"><?= htmlspecialchars($enc['prenom'] . ' ' . $enc['nom']) ?> (<?= htmlspecialchars($enc['filiere'] ?? '') ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Fichier PDF *</label>
                                <input type="file" name="fichier_pdf" id="fichier_pdf" accept=".pdf" required style="display:none;">
                                <button type="button" class="btn btn-outline" onclick="document.getElementById('fichier_pdf').click()" style="width:100%;">
                                    📎 <span id="file-label">Choisir un fichier PDF</span>
                                </button>
                                <p class="form-hint">Format PDF uniquement, taille maximale : 50 Mo</p>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">📤 Déposer le mémoire</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer"><div class="container"><p>&copy; <?= date('Y') ?> MémoCore</p></div></footer>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
