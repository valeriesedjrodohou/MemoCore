<?php
// ============================================================
// MémoCore - Dashboard Jury
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';

requireRole('jury');

$user = getCurrentUser();
$memoireModel = new Memoire();

$unreadCount = countUnreadNotifications($user['id']);
$notifications = getAllNotifications($user['id']);

// Tous les mémoires validés accessibles au jury
$memoiresValides = $memoireModel->getValides();

if (isset($_GET['mark_notif'])) { markNotificationRead(intval($_GET['mark_notif']), $user['id']); header('Location: dashboard_jury.php'); exit; }
if (isset($_GET['mark_all_notif'])) { markAllNotificationsRead($user['id']); header('Location: dashboard_jury.php'); exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace Jury - MémoCore</title>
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
                <li><a href="dashboard_jury.php" class="active">Mon Espace</a></li>
            </ul>
            <div class="navbar-actions">
                <div style="position:relative;">
                    <div class="notif-bell" id="notif-bell">🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?></div>
                    <div class="notif-dropdown" id="notif-dropdown">
                        <div class="notif-dropdown-header"><h3>Notifications</h3><?php if ($unreadCount > 0): ?><a href="dashboard_jury.php?mark_all_notif=1" class="btn btn-sm btn-outline" style="font-size:0.75rem;">Tout marquer lu</a><?php endif; ?></div>
                        <?php foreach (array_slice($notifications, 0, 10) as $notif): ?>
                            <a href="dashboard_jury.php?mark_notif=<?= $notif['id'] ?>" class="notif-item <?= $notif['lie'] ? '' : 'unread' ?>" data-notif-id="<?= $notif['id'] ?>">
                                <div class="notif-icon <?= $notif['type'] ?>"><?php $icons = ['inscription_validee'=>'✅','memoire_valide'=>'📄','nouveau_commentaire'=>'💬','nouveau_like'=>'❤️','nouveau_memoire_depose'=>'📋']; echo $icons[$notif['type']] ?? '🔔'; ?></div>
                                <div class="notif-content"><p><?= htmlspecialchars($notif['message']) ?></p><div class="notif-time"><?= date('d/m/Y H:i', strtotime($notif['date_notification'])) ?></div></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="user-role-badge role-jury">Jury</span>
                <a href="logout.php" class="btn btn-sm btn-outline">🚪 Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top:2rem;">
        <h1 class="section-title">⚖️ Mon Espace Jury</h1>
        <p class="section-subtitle">Bienvenue, <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> — Consultez et évaluez les mémoires publiés</p>

        <!-- Stats -->
        <div class="grid-3" style="margin-bottom:2rem;">
            <div class="stat-card">
                <div class="stat-icon blue">📚</div>
                <div class="stat-info"><h3><?= count($memoiresValides) ?></h3><p>Mémoires publiés</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">🎓</div>
                <div class="stat-info">
                    <h3><?php 
                    $db = getDB();
                    $stmt = $db->query('SELECT COUNT(DISTINCT etudiant_id) as total FROM memoires WHERE statut = "valide"');
                    echo $stmt->fetch()['total'];
                    ?></h3>
                    <p>Étudiants diplômés</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">🏆</div>
                <div class="stat-info">
                    <h3><?php
                    $pop = $memoireModel->getPopulaires(1);
                    echo !empty($pop) ? $pop[0]['nb_likes'] : 0;
                    ?></h3>
                    <p>Record de likes</p>
                </div>
            </div>
        </div>

        <!-- Tous les mémoires -->
        <div class="card">
            <div class="card-header">
                <h2>📚 Tous les mémoires validés</h2>
                <a href="memoires.php" class="btn btn-sm btn-outline-primary">🔍 Recherche avancée</a>
            </div>
            <div class="card-body">
                <?php if (empty($memoiresValides)): ?>
                    <div class="empty-state"><div class="empty-icon">📭</div><h3>Aucun mémoire publié</h3></div>
                <?php else: ?>
                    <div class="grid-3">
                        <?php foreach ($memoiresValides as $m): ?>
                            <div class="memoire-card">
                                <div class="memoire-card-body">
                                    <div>
                                        <span class="memoire-filiere-badge filiere-<?= str_replace(' ', '', $m['filiere']) ?>"><?= htmlspecialchars($m['filiere']) ?></span>
                                        <span class="niveau-badge niveau-<?= $m['niveau'] ?>"><?= ucfirst($m['niveau']) ?></span>
                                    </div>
                                    <h3 class="memoire-card-title">
                                        <a href="memoire_detail.php?id=<?= $m['id'] ?>"><?= htmlspecialchars($m['titre']) ?></a>
                                    </h3>
                                    <p class="memoire-card-resume"><?= htmlspecialchars(substr($m['resume'], 0, 150)) ?>...</p>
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
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer"><div class="container"><p>&copy; <?= date('Y') ?> MémoCore</p></div></footer>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
