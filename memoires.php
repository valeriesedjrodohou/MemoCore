<?php
// ============================================================
// MémoCore - Liste des mémoires (recherche avancée)
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';

$currentPage = 'memoires';
$user = getCurrentUser();
$memoireModel = new Memoire();

// Critères de recherche
$criteria = [
    'keywords' => trim($_GET['keywords'] ?? ''),
    'filiere' => $_GET['filiere'] ?? '',
    'niveau' => $_GET['niveau'] ?? '',
    'annee' => $_GET['annee'] ?? '',
];

// Recherche ou affichage par défaut
if (!empty($criteria['keywords']) || !empty($criteria['filiere']) || !empty($criteria['niveau']) || !empty($criteria['annee'])) {
    $memoires = $memoireModel->search($criteria);
    $isSearch = true;
} else {
    $memoires = $memoireModel->getValides();
    $isSearch = false;
}

$unreadCount = 0;
if ($user) $unreadCount = countUnreadNotifications($user['id']);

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
    <title>Mémoires - MémoCore</title>
    <link rel="stylesheet" href="app/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="index.php" class="navbar-brand">
                <span class="brand-icon">M</span> MémoCore
            </a>
            <ul class="navbar-nav" id="navbar-nav">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="memoires.php" class="active">Mémoires</a></li>
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'etudiant'): ?>
                        <li><a href="dashboard_etudiant.php">Mon Espace</a></li>
                    <?php elseif ($user['role'] === 'encadreur'): ?>
                        <li><a href="dashboard_encadreur.php">Mon Espace</a></li>
                    <?php elseif ($user['role'] === 'jury'): ?>
                        <li><a href="dashboard_jury.php">Mon Espace</a></li>
                    <?php elseif ($user['role'] === 'administrateur'): ?>
                        <li><a href="dashboard_admin.php">Administration</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <div class="navbar-actions">
                <?php if ($user): ?>
                    <a href="logout.php" class="btn btn-sm btn-outline" title="Déconnexion">🚪 Déconnexion</a>
                    <span class="user-role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline-primary">Connexion</a>
                    <a href="register.php" class="btn btn-sm btn-primary">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top:2rem;">
        <!-- Recherche Avancée -->
        <div class="card" style="margin-bottom:2rem;">
            <div class="card-header">
                <h2>🔍 Recherche Avancée</h2>
            </div>
            <div class="card-body">
                <form action="memoires.php" method="GET">
                    <div class="form-row">
                        <div class="form-group" style="grid-column:span 2;">
                            <label class="form-label">Mots-clés (titre, résumé, thème)</label>
                            <input type="text" name="keywords" class="form-control" value="<?= htmlspecialchars($criteria['keywords']) ?>" placeholder="Ex: intelligence artificielle, énergie renouvelable...">
                        </div>

                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Filière</label>
                            <select name="filiere" class="form-control">
                                <option value="">Toutes les filières</option>
                                <?php foreach ($filieres as $code => $label): ?>
                                    <option value="<?= $code ?>" <?= $criteria['filiere'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Niveau</label>
                            <select name="niveau" class="form-control">
                                <option value="">Tous les niveaux</option>
                                <option value="licence" <?= $criteria['niveau'] === 'licence' ? 'selected' : '' ?>>Licence</option>
                                <option value="master" <?= $criteria['niveau'] === 'master' ? 'selected' : '' ?>>Master</option>
                                <option value="doctorat" <?= $criteria['niveau'] === 'doctorat' ? 'selected' : '' ?>>Doctorat</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Année</label>
                            <select name="annee" class="form-control">
                                <option value="">Toutes les années</option>
                                <?php for ($y = date('Y'); $y >= 2022; $y--): ?>
                                    <option value="<?= $y ?>" <?= $criteria['annee'] == $y ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                    </div>
                    <div style="display:flex;gap:0.75rem;">
                        <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
                        <a href="memoires.php" class="btn btn-outline">Réinitialiser</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Résultats -->
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
            <?php if ($isSearch): ?>
                <h2 class="section-title" style="margin:0;">Résultats de recherche (<?= count($memoires) ?> mémoire<?= count($memoires) > 1 ? 's' : '' ?> trouvé<?= count($memoires) > 1 ? 's' : '' ?>)</h2>
            <?php else: ?>
                <h2 class="section-title" style="margin:0;">Tous les mémoires (<?= count($memoires) ?>)</h2>
            <?php endif; ?>
            <?php if ($user && ($user['role'] === 'etudiant' || $user['role'] === 'administrateur')): ?>
                <a href="<?= $user['role'] === 'administrateur' ? 'dashboard_admin.php' : 'dashboard_etudiant.php' ?>" class="btn btn-primary">➕ Déposer un mémoire</a>
            <?php endif; ?>
        </div>

        <?php if (empty($memoires)): ?>
            <div class="empty-state">
                <div class="empty-icon">🔍</div>
                <h3>Aucun résultat pour cette recherche</h3>
                <p>Aucun mémoire ne correspond à vos critères de recherche. Essayez avec d'autres mots-clés, une autre filière ou une autre année.</p>
                <a href="memoires.php" class="btn btn-outline" style="margin-top:1rem;">Réinitialiser la recherche</a>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($memoires as $m): ?>
                    <div class="memoire-card">
                        <div class="memoire-card-body">
                            <div>
                                <span class="memoire-filiere-badge filiere-<?= str_replace(' ', '', $m['filiere']) ?>"><?= htmlspecialchars($m['filiere']) ?></span>
                                <span class="niveau-badge niveau-<?= $m['niveau'] ?>"><?= ucfirst($m['niveau']) ?></span>
                            </div>
                            <h3 class="memoire-card-title">
                                <a href="memoire_detail.php?id=<?= $m['id'] ?>"><?= htmlspecialchars($m['titre']) ?></a>
                            </h3>
                            <p class="memoire-card-resume"><?= htmlspecialchars($m['resume']) ?></p>
                            <div class="memoire-card-meta">
                                <span>👤 <?= htmlspecialchars($m['etudiant_prenom'] . ' ' . $m['etudiant_nom']) ?></span>
                                <span>🎓 <?= htmlspecialchars($m['encadreur_prenom'] . ' ' . $m['encadreur_nom']) ?></span>
                            </div>
                            <div class="memoire-card-meta" style="margin-top:0.5rem;">
                                <span>📅 <?= $m['annee'] ?></span>
                                <div class="memoire-card-stats">
                                    <span>❤️ <?= $m['nb_likes'] ?></span>
                                    <span>💬 <?= $m['nb_commentaires'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> MémoCore - Plateforme de Gestion de Mémoires Académiques</p>
        </div>
    </footer>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
