<?php
// ============================================================
// MémoCore - Dashboard Encadreur
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';
require_once 'app/models/Utilisateur.php';

requireRole('encadreur');

$user = getCurrentUser();
$memoireModel = new Memoire();

$unreadCount = countUnreadNotifications($user['id']);
$notifications = getAllNotifications($user['id']);

// Traitement validation/rejet de mémoire
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $memoireId = intval($_POST['memoire_id'] ?? 0);
    if ($_POST['action'] === 'valider_memoire') {
        $memoireModel->valider($memoireId);
        $success = 'Mémoire validé avec succès ! L\'étudiant a été notifié.';
    } elseif ($_POST['action'] === 'rejeter_memoire') {
        $motif = trim($_POST['motif_rejet'] ?? '');
        if (empty($motif)) {
            $error = 'Veuillez fournir un motif de rejet.';
        } else {
            $memoireModel->rejeter($memoireId, $motif);
            $success = 'Mémoire rejeté. L\'étudiant a été notifié.';
        }
    }
}

$memoiresEnAttente = $memoireModel->getEnAttenteByEncadreur($user['id']);
$memoiresValides = $memoireModel->getValidesByEncadreur($user['id']);

if (isset($_GET['mark_notif'])) { markNotificationRead(intval($_GET['mark_notif']), $user['id']); header('Location: dashboard_encadreur.php'); exit; }
if (isset($_GET['mark_all_notif'])) { markAllNotificationsRead($user['id']); header('Location: dashboard_encadreur.php'); exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace Encadreur - MémoCore</title>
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
                <li><a href="dashboard_encadreur.php" class="active">Mon Espace</a></li>
            </ul>
            <div class="navbar-actions">
                <div style="position:relative;">
                    <div class="notif-bell" id="notif-bell">🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?></div>
                    <div class="notif-dropdown" id="notif-dropdown">
                        <div class="notif-dropdown-header"><h3>Notifications</h3><?php if ($unreadCount > 0): ?><a href="dashboard_encadreur.php?mark_all_notif=1" class="btn btn-sm btn-outline" style="font-size:0.75rem;">Tout marquer lu</a><?php endif; ?></div>
                        <?php foreach (array_slice($notifications, 0, 10) as $notif): ?>
                            <a href="dashboard_encadreur.php?mark_notif=<?= $notif['id'] ?>" class="notif-item <?= $notif['lie'] ? '' : 'unread' ?>" data-notif-id="<?= $notif['id'] ?>">
                                <div class="notif-icon <?= $notif['type'] ?>"><?php $icons = ['inscription_validee'=>'✅','memoire_valide'=>'📄','memoire_rejete'=>'📝','nouveau_commentaire'=>'💬','nouveau_like'=>'❤️','nouveau_memoire_depose'=>'📋']; echo $icons[$notif['type']] ?? '🔔'; ?></div>
                                <div class="notif-content"><p><?= htmlspecialchars($notif['message']) ?></p><div class="notif-time"><?= date('d/m/Y H:i', strtotime($notif['date_notification'])) ?></div></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="user-role-badge role-encadreur">Encadreur</span>
                <a href="logout.php" class="btn btn-sm btn-outline">🚪 Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top:2rem;">
        <?php if (isset($success)): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if (isset($error)): ?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <h1 class="section-title">👨‍🏫 Mon Espace Encadreur</h1>
        <p class="section-subtitle">Bienvenue, <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> — Filière : <?= htmlspecialchars($user['filiere'] ?? '') ?></p>

        <!-- Stats -->
        <div class="grid-3" style="margin-bottom:2rem;">
            <div class="stat-card">
                <div class="stat-icon yellow">⏳</div>
                <div class="stat-info"><h3><?= count($memoiresEnAttente) ?></h3><p>En attente de validation</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info"><h3><?= count($memoiresValides) ?></h3><p>Mémoires validés</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">📚</div>
                <div class="stat-info"><h3><?= count($memoiresEnAttente) + count($memoiresValides) ?></h3><p>Total mémoires reçus</p></div>
            </div>
        </div>

        <!-- Mémoires en attente -->
        <div class="card" style="margin-bottom:2rem;">
            <div class="card-header"><h2>⏳ Mémoires en attente de validation (<?= count($memoiresEnAttente) ?>)</h2></div>
            <div class="card-body">
                <?php if (empty($memoiresEnAttente)): ?>
                    <div class="empty-state"><div class="empty-icon">✅</div><h3>Aucun mémoire en attente</h3><p>Tous les mémoires assignés ont été traités.</p></div>
                <?php else: ?>
                    <?php foreach ($memoiresEnAttente as $m): ?>
                        <div style="padding:1.25rem 0;border-bottom:1px solid var(--gray-200);">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                                <div style="flex:1;min-width:300px;">
                                    <h4 style="font-size:1rem;margin-bottom:0.5rem;"><?= htmlspecialchars($m['titre']) ?></h4>
                                    <div style="font-size:0.85rem;color:var(--gray-500);">
                                        <span>👤 Étudiant : <strong><?= htmlspecialchars($m['etudiant_prenom'] . ' ' . $m['etudiant_nom']) ?></strong></span><br>
                                        <span>📅 Déposé le : <?= date('d/m/Y H:i', strtotime($m['date_depot'])) ?></span><br>
                                        <span>🏷️ Thème : <?= htmlspecialchars($m['theme']) ?></span>
                                    </div>
                                    <div style="margin-top:0.75rem;padding:1rem;background:var(--gray-50);border-radius:var(--radius);font-size:0.85rem;color:var(--gray-600);">
                                        <strong>Résumé :</strong> <?= htmlspecialchars(substr($m['resume'], 0, 300)) ?>...
                                    </div>
                                </div>
                                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                                    <a href="display_pdf.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">📄 Consulter le PDF</a>
                                    <form method="POST">
                                        <input type="hidden" name="memoire_id" value="<?= $m['id'] ?>">
                                        <input type="hidden" name="action" value="valider_memoire">
                                        <button type="submit" class="btn btn-sm btn-success" style="width:100%;">✅ Valider</button>
                                    </form>
                                    <form method="POST" onsubmit="return confirmRejet(this);">
                                        <input type="hidden" name="memoire_id" value="<?= $m['id'] ?>">
                                        <input type="hidden" name="action" value="rejeter_memoire">
                                        <div class="form-group" style="margin-bottom:0.5rem;">
                                            <input type="text" name="motif_rejet" class="form-control" placeholder="Motif du rejet" required style="font-size:0.8rem;">
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-danger" style="width:100%;">❌ Rejeter</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mémoires validés -->
        <div class="card">
            <div class="card-header"><h2>✅ Mémoires validés (<?= count($memoiresValides) ?>)</h2></div>
            <div class="card-body">
                <?php if (empty($memoiresValides)): ?>
                    <div class="empty-state"><div class="empty-icon">📚</div><h3>Aucun mémoire validé</h3></div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead><tr><th>Titre</th><th>Étudiant</th><th>Niveau</th><th>Année</th><th>Date validation</th><th>Interactions</th></tr></thead>
                            <tbody>
                                <?php foreach ($memoiresValides as $m): ?>
                                    <tr>
                                        <td><a href="memoire_detail.php?id=<?= $m['id'] ?>"><?= htmlspecialchars(substr($m['titre'], 0, 60)) ?>...</a></td>
                                        <td><?= htmlspecialchars($m['etudiant_prenom'] . ' ' . $m['etudiant_nom']) ?></td>
                                        <td><span class="niveau-badge niveau-<?= $m['niveau'] ?>"><?= ucfirst($m['niveau']) ?></span></td>
                                        <td><?= $m['annee'] ?></td>
                                        <td><?= date('d/m/Y', strtotime($m['date_validation'])) ?></td>
                                        <td>❤️ <?= $m['nb_likes'] ?> 💬 <?= $m['nb_commentaires'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer"><div class="container"><p>&copy; <?= date('Y') ?> MémoCore</p></div></footer>
    <script src="app/assets/js/main.js"></script>
    <script>
    function confirmRejet(form) {
        var motif = form.querySelector('input[name="motif_rejet"]').value;
        if (!motif.trim()) {
            alert('Veuillez fournir un motif de rejet.');
            return false;
        }
        return confirm('Êtes-vous sûr de vouloir rejeter ce mémoire ?');
    }
    </script>
</body>
</html>
