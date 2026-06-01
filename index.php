<?php
// ============================================================
// MémoCore - Page d'accueil (publique)
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';

$currentPage = 'accueil';
$user = getCurrentUser();
$memoireModel = new Memoire();
$memoiresRecents = $memoireModel->getRecents(6);
$memoiresPopulaires = $memoireModel->getPopulaires(4);
$totalMemoires = $memoireModel->countValides();

// Stats pour le hero
$db = getDB();
$stmtEtudiants = $db->query('SELECT COUNT(*) as total FROM utilisateurs WHERE role = "etudiant" AND statut = "valide"');
$totalEtudiants = $stmtEtudiants->fetch()['total'];

$stmtEncadreurs = $db->query('SELECT COUNT(*) as total FROM utilisateurs WHERE role = "encadreur" AND statut = "valide"');
$totalEncadreurs = $stmtEncadreurs->fetch()['total'];

$unreadCount = 0;
if ($user) {
    $unreadCount = countUnreadNotifications($user['id']);
}

// Définition des filières
$filieres = [
    'SIL' => 'Systèmes d\'Informatique et Logiciels',
    'SI' => 'Système Industriel',
    'FCA' => 'Finance Comptabilité et Audit',
    'EGP' => 'Énergie et Génie des Procédés',
    'ER' => 'Énergie Renouvelable',
    'RIT' => 'Réseaux Informatiques et Télécommunications',
    'Marketing Digital' => 'Marketing Digital',
    'Biotech' => 'Biotechnologie',
    'Agro' => 'Agronomie',
    'Froid et clim' => 'Froid et Climatisation',
    'Management' => 'Management'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MémoCore - Plateforme de Gestion de Mémoires</title>
    <link rel="stylesheet" href="app/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="index.php" class="navbar-brand">
                <span class="brand-icon">M</span>
                MémoCore
            </a>
            <ul class="navbar-nav" id="navbar-nav">
                <li><a href="index.php" class="active">Accueil</a></li>
                <li><a href="memoires.php">Mémoires</a></li>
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
                    <!-- Notifications -->
                    <div style="position:relative;">
                        <div class="notif-bell" id="notif-bell">
                            🔔
                            <?php if ($unreadCount > 0): ?>
                                <span class="notif-badge"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="notif-dropdown" id="notif-dropdown">
                            <div class="notif-dropdown-header">
                                <h3>Notifications</h3>
                                <?php if ($unreadCount > 0): ?>
                                    <a href="#" id="mark-all-read" class="btn btn-sm btn-outline" style="font-size:0.75rem;">Tout marquer lu</a>
                                <?php endif; ?>
                            </div>
                            <?php 
                            $notifs = getAllNotifications($user['id']);
                            if (empty($notifs)): ?>
                                <div style="padding:2rem;text-align:center;color:var(--gray-400);">
                                    Aucune notification
                                </div>
                            <?php else: ?>
                                <?php foreach (array_slice($notifs, 0, 10) as $notif): ?>
                                    <div class="notif-item <?= $notif['lie'] ? '' : 'unread' ?>" data-notif-id="<?= $notif['id'] ?>">
                                        <div class="notif-icon <?= $notif['type'] ?>">
                                            <?php
                                            $icons = [
                                                'inscription_validee' => '✅',
                                                'inscription_rejetee' => '❌',
                                                'memoire_valide' => '📄',
                                                'memoire_rejete' => '📝',
                                                'nouveau_commentaire' => '💬',
                                                'nouveau_like' => '❤️',
                                                'nouveau_memoire_depose' => '📋'
                                            ];
                                            echo $icons[$notif['type']] ?? '🔔';
                                            ?>
                                        </div>
                                        <div class="notif-content">
                                            <p><?= htmlspecialchars($notif['message']) ?></p>
                                            <div class="notif-time"><?= date('d/m/Y H:i', strtotime($notif['date_notification'])) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- User -->
                    <div class="user-menu" onclick="window.location.href='<?= $user['role'] === 'administrateur' ? 'dashboard_admin.php' : ($user['role'] === 'encadreur' ? 'dashboard_encadreur.php' : ($user['role'] === 'jury' ? 'dashboard_jury.php' : 'dashboard_etudiant.php')) ?>'">
                        <div class="user-avatar"><?= strtoupper(substr($user['prenom'],0,1) . substr($user['nom'],0,1)) ?></div>
                        <div>
                            <div class="user-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></div>
                            <span class="user-role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                        </div>
                    </div>
                    <a href="logout.php" class="btn btn-sm btn-outline" title="Déconnexion">🚪</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline-primary">Connexion</a>
                    <a href="register.php" class="btn btn-sm btn-primary">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>📚 MémoCore</h1>
            <p>Plateforme universitaire de gestion et de consultation de mémoires académiques. Explorez, déposez et partagez les travaux de recherche de votre établissement.</p>
            <div class="hero-stats">
                <div class="hero-stat">
                    <span class="stat-number"><?= $totalMemoires ?></span>
                    <span class="stat-label">Mémoires publiés</span>
                </div>
                <div class="hero-stat">
                    <span class="stat-number"><?= $totalEtudiants ?></span>
                    <span class="stat-label">Étudiants diplômés</span>
                </div>
                <div class="hero-stat">
                    <span class="stat-number"><?= $totalEncadreurs ?></span>
                    <span class="stat-label">Encadreurs</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Search Section -->
    <div class="container">
        <div class="search-section">
            <form action="memoires.php" method="GET" class="search-form">
                <div class="form-group">
                    <label class="form-label">Recherche</label>
                    <input type="text" name="keywords" class="form-control" placeholder="Mots-clés dans le titre ou le résumé...">
                </div>
                <div class="form-group">
                    <label class="form-label">Filière</label>
                    <select name="filiere" class="form-control">
                        <option value="">Toutes</option>
                        <?php foreach ($filieres as $code => $label): ?>
                            <option value="<?= $code ?>"><?= $code ?> - <?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Niveau</label>
                    <select name="niveau" class="form-control">
                        <option value="">Tous</option>
                        <option value="licence">Licence</option>
                        <option value="master">Master</option>
                        <option value="doctorat">Doctorat</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Année</label>
                    <select name="annee" class="form-control">
                        <option value="">Toutes</option>
                        <?php for ($y = date('Y'); $y >= 2022; $y--): ?>
                            <option value="<?= $y ?>"><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mémoires Récents -->
    <section class="section">
        <div class="container">
            <h2 class="section-title">Mémoires Récents</h2>
            <p class="section-subtitle">Les derniers mémoires validés et publiés sur la plateforme</p>
            <div class="grid-3">
                <?php foreach ($memoiresRecents as $m): ?>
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
                                <div class="memoire-card-stats">
                                    <span>❤️ <?= $m['nb_likes'] ?></span>
                                    <span>💬 <?= $m['nb_commentaires'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center;margin-top:2rem;">
                <a href="memoires.php" class="btn btn-outline-primary">Voir tous les mémoires →</a>
            </div>
        </div>
    </section>

    <!-- Mémoires Populaires -->
    <section class="section" style="background:var(--gray-100);">
        <div class="container">
            <h2 class="section-title">Mémoires Populaires</h2>
            <p class="section-subtitle">Les mémoires les plus appréciés par la communauté</p>
            <div class="grid-2">
                <?php foreach ($memoiresPopulaires as $m): ?>
                    <div class="memoire-card" style="flex-direction:row;">
                        <div style="width:80px;background:linear-gradient(135deg,var(--primary),var(--info));display:flex;align-items:center;justify-content:center;color:white;font-size:2rem;font-weight:800;">
                            ❤️ <?= $m['nb_likes'] ?>
                        </div>
                        <div class="memoire-card-body">
                            <div>
                                <span class="memoire-filiere-badge filiere-<?= str_replace(' ', '', $m['filiere']) ?>"><?= htmlspecialchars($m['filiere']) ?></span>
                                <span class="niveau-badge niveau-<?= $m['niveau'] ?>"><?= ucfirst($m['niveau']) ?></span>
                            </div>
                            <h3 class="memoire-card-title">
                                <a href="memoire_detail.php?id=<?= $m['id'] ?>"><?= htmlspecialchars($m['titre']) ?></a>
                            </h3>
                            <p class="memoire-card-resume"><?= htmlspecialchars(substr($m['resume'], 0, 150)) ?>...</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> MémoCore - Plateforme de Gestion de Mémoires Académiques</p>
        </div>
    </footer>

    <script src="app/assets/js/main.js"></script>
</body>
</html>
