<?php
// ============================================================
// MémoCore - Dashboard Administrateur
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Utilisateur.php';
require_once 'app/models/Memoire.php';

requireRole('administrateur');

$user = getCurrentUser();
$userModel = new Utilisateur();
$memoireModel = new Memoire();

$unreadCount = countUnreadNotifications($user['id']);
$notifications = getAllNotifications($user['id']);

// Stats
$totalEtudiants = $userModel->countByRole('etudiant');
$totalEncadreurs = $userModel->countByRole('encadreur');
$totalJurys = $userModel->countByRole('jury');
$totalMemoiresValides = $memoireModel->countValides();
$totalMemoiresEnAttente = $memoireModel->countEnAttente();
$totalEnAttente = $userModel->countEnAttente();

// Traitement validation/rejet inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $targetId = intval($_POST['user_id'] ?? 0);
    if ($_POST['action'] === 'valider_inscription') {
        $userModel->valider($targetId);
        $success = 'Inscription validée avec succès.';
    } elseif ($_POST['action'] === 'rejeter_inscription') {
        $userModel->rejeter($targetId);
        $success = 'Inscription rejetée.';
    }
}

$enAttente = $userModel->getEnAttente();
$tousUtilisateurs = $userModel->getAll();

// Marquer notif comme lue
if (isset($_GET['mark_notif'])) {
    markNotificationRead(intval($_GET['mark_notif']), $user['id']);
    header('Location: dashboard_admin.php');
    exit;
}

// Marquer toutes les notifs comme lues
if (isset($_GET['mark_all_notif'])) {
    markAllNotificationsRead($user['id']);
    header('Location: dashboard_admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - MémoCore</title>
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
                <li><a href="dashboard_admin.php" class="active">Administration</a></li>
            </ul>
            <div class="navbar-actions">
                <div style="position:relative;">
                    <div class="notif-bell" id="notif-bell">🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?></div>
                    <div class="notif-dropdown" id="notif-dropdown">
                        <div class="notif-dropdown-header">
                            <h3>Notifications</h3>
                            <?php if ($unreadCount > 0): ?><a href="dashboard_admin.php?mark_all_notif=1" class="btn btn-sm btn-outline" style="font-size:0.75rem;">Tout marquer lu</a><?php endif; ?>
                        </div>
                        <?php foreach (array_slice($notifications, 0, 10) as $notif): ?>
                            <a href="dashboard_admin.php?mark_notif=<?= $notif['id'] ?>" class="notif-item <?= $notif['lie'] ? '' : 'unread' ?>" data-notif-id="<?= $notif['id'] ?>">
                                <div class="notif-icon <?= $notif['type'] ?>"><?php $icons = ['inscription_validee'=>'✅','inscription_rejetee'=>'❌','memoire_valide'=>'📄','memoire_rejete'=>'📝','nouveau_commentaire'=>'💬','nouveau_like'=>'❤️','nouveau_memoire_depose'=>'📋']; echo $icons[$notif['type']] ?? '🔔'; ?></div>
                                <div class="notif-content"><p><?= htmlspecialchars($notif['message']) ?></p><div class="notif-time"><?= date('d/m/Y H:i', strtotime($notif['date_notification'])) ?></div></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="user-role-badge role-admin">Administrateur</span>
                <a href="logout.php" class="btn btn-sm btn-outline">🚪 Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top:2rem;">
        <?php if (isset($success)): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <h1 class="section-title">👨‍💼 Tableau de bord Administrateur</h1>
        <p class="section-subtitle">Bienvenue, <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></p>

        <!-- Stats -->
        <div class="grid-4" style="margin-bottom:2rem;">
            <div class="stat-card">
                <div class="stat-icon blue">📚</div>
                <div class="stat-info"><h3><?= $totalMemoiresValides ?></h3><p>Mémoires publiés</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">🎓</div>
                <div class="stat-info"><h3><?= $totalEtudiants ?></h3><p>Étudiants inscrits</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">👨‍🏫</div>
                <div class="stat-info"><h3><?= $totalEncadreurs ?></h3><p>Encadreurs</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon <?= $totalEnAttente > 0 ? 'red' : 'yellow' ?>">⏳</div>
                <div class="stat-info"><h3><?= $totalEnAttente ?></h3><p>Inscriptions en attente</p></div>
            </div>
        </div>

        <!-- Inscriptions en attente -->
        <div class="card" style="margin-bottom:2rem;">
            <div class="card-header">
                <h2>⏳ Demandes d'inscription en attente (<?= count($enAttente) ?>)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($enAttente)): ?>
                    <div class="empty-state"><div class="empty-icon">✅</div><h3>Aucune demande en attente</h3><p>Toutes les inscriptions ont été traitées.</p></div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead><tr><th>Nom complet</th><th>Email</th><th>Rôle</th><th>Niveau</th><th>Filière</th><th>Date</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($enAttente as $u): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></strong></td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td><span class="user-role-badge role-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                                        <td><?= $u['niveau'] ? ucfirst($u['niveau']) : '-' ?></td>
                                        <td><?= $u['filiere'] ? htmlspecialchars($u['filiere']) : '-' ?></td>
                                        <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                                        <td>
                                            <form method="POST" style="display:inline-flex;gap:0.5rem;">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" name="action" value="valider_inscription" class="btn btn-sm btn-success">✅ Valider</button>
                                                <button type="submit" name="action" value="rejeter_inscription" class="btn btn-sm btn-danger" onclick="return confirm('Rejeter cette inscription ?')">❌ Rejeter</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Liste des utilisateurs -->
        <div class="card">
            <div class="card-header">
                <h2>👥 Tous les utilisateurs (<?= count($tousUtilisateurs) ?>)</h2>
            </div>
            <div class="card-body">
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Filière</th><th>Statut</th><th>Inscription</th></tr></thead>
                        <tbody>
                            <?php foreach ($tousUtilisateurs as $u): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></strong></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><span class="user-role-badge role-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                                    <td><?= $u['filiere'] ? htmlspecialchars($u['filiere']) : '-' ?></td>
                                    <td><span class="status-badge status-<?= $u['statut'] ?>"><?= $u['statut'] === 'valide' ? 'Validé' : ($u['statut'] === 'en_attente' ? 'En attente' : 'Rejeté') ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer"><div class="container"><p>&copy; <?= date('Y') ?> MémoCore</p></div></footer>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
