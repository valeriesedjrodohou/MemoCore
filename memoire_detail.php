<?php
// ============================================================
// MémoCore - Détail d'un mémoire
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';
require_once 'app/models/Commentaire.php';
require_once 'app/models/Like.php';

$user = getCurrentUser();
$memoireModel = new Memoire();
$commentaireModel = new Commentaire();
$likeModel = new Like();

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: memoires.php'); exit; }

$memoire = $memoireModel->getById($id);
if (!$memoire || $memoire['statut'] !== 'valide') {
    header('Location: memoires.php?error=not_found');
    exit;
}

$commentaires = $commentaireModel->getByMemoire($id);
$hasLiked = false;
if ($user) {
    $hasLiked = $likeModel->hasLiked($user['id'], $id);
}

// Traitement du commentaire
$commentError = '';
$commentSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'comment' && $user) {
        $contenu = trim($_POST['contenu'] ?? '');
        if (empty($contenu)) {
            $commentError = 'Le commentaire ne peut pas être vide.';
        } elseif (strlen($contenu) < 5) {
            $commentError = 'Le commentaire doit contenir au moins 5 caractères.';
        } else {
            $commentaireModel->ajouter($contenu, $user['id'], $id);
            $commentSuccess = 'Commentaire ajouté avec succès !';
            $commentaires = $commentaireModel->getByMemoire($id);
        }
    }
    if ($_POST['action'] === 'delete_comment' && $user) {
        $commentId = intval($_POST['comment_id'] ?? 0);
        $commentaireModel->supprimer($commentId, $user['id']);
        $commentaires = $commentaireModel->getByMemoire($id);
    }
}

// Rafraîchir les compteurs
$memoire = $memoireModel->getById($id);
if (!$memoire) {
    header('Location: memoires.php?error=not_found');
    exit;
}
$unreadCount = 0;
if ($user) $unreadCount = countUnreadNotifications($user['id']);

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
    <title><?= htmlspecialchars($memoire['titre']) ?> - MémoCore</title>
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
            <ul class="navbar-nav">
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
                    <a href="logout.php" class="btn btn-sm btn-outline">🚪 Déconnexion</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline-primary">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top:2rem;margin-bottom:2rem;">
        <a href="memoires.php" class="btn btn-outline btn-sm" style="margin-bottom:1rem;">← Retour aux mémoires</a>
        
        <!-- Détail du mémoire -->
        <div class="memoire-detail no-select">
            <div class="memoire-detail-header">
                <div>
                    <span class="memoire-filiere-badge filiere-<?= str_replace(' ', '', $memoire['filiere']) ?>"><?= htmlspecialchars($memoire['filiere']) ?> - <?= htmlspecialchars($filieres[$memoire['filiere']] ?? '') ?></span>
                    <span class="niveau-badge niveau-<?= $memoire['niveau'] ?>"><?= ucfirst($memoire['niveau']) ?></span>
                    <span class="status-badge status-valide" style="margin-left:0.5rem;">Validé</span>
                </div>
                <h1 class="memoire-detail-title" style="margin-top:1rem;"><?= htmlspecialchars($memoire['titre']) ?></h1>
                <div class="memoire-detail-meta">
                    <span>👤 Auteur : <strong><?= htmlspecialchars($memoire['etudiant_prenom'] . ' ' . $memoire['etudiant_nom']) ?></strong></span>
                    <span>🎓 Encadreur : <strong><?= htmlspecialchars($memoire['encadreur_prenom'] . ' ' . $memoire['encadreur_nom']) ?></strong></span>
                    <span>📅 Année : <strong><?= $memoire['annee'] ?></strong></span>
                    <span>📅 Validé le : <strong><?= date('d/m/Y', strtotime($memoire['date_validation'])) ?></strong></span>
                </div>
            </div>
            
            <div class="memoire-detail-body">
                <h3 style="margin-bottom:0.75rem;">📋 Résumé</h3>
                <div class="memoire-resume no-select">
                    <?= nl2br(htmlspecialchars($memoire['resume'])) ?>
                </div>
                
                <h3 style="margin:1.5rem 0 0.75rem;">🏷️ Thème</h3>
                <div class="tag-list">
                    <?php foreach (explode(',', $memoire['theme']) as $tag): ?>
                        <span class="tag"><?= htmlspecialchars(trim($tag)) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="memoire-actions">
                <!-- Like Button -->
                <?php if ($user): ?>
                    <button class="btn btn-like-toggle <?= $hasLiked ? 'liked' : '' ?>" data-memoire-id="<?= $memoire['id'] ?>">
                        <span class="like-icon"><?= $hasLiked ? '❤️' : '🤍' ?></span>
                        <span class="like-count"><?= $memoire['nb_likes'] ?></span> J'aime
                    </button>
                <?php else: ?>
                    <span class="btn btn-like" title="Connectez-vous pour aimer">🤍 <?= $memoire['nb_likes'] ?> J'aime</span>
                <?php endif; ?>
                
                <span>💬 <?= $memoire['nb_commentaires'] ?> Commentaire(s)</span>
                
                <!-- PDF Viewer Button - uniquement pour les utilisateurs connectés -->
                <?php if ($user): ?>
                    <a href="display_pdf.php?id=<?= $memoire['id'] ?>" class="btn btn-primary">📄 Lire le PDF complet</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section Commentaires -->
        <div class="card" style="margin-top:1.5rem;">
            <div class="card-header">
                <h2>💬 Commentaires (<?= count($commentaires) ?>)</h2>
            </div>
            <div class="card-body">
                <?php if ($user): ?>
                    <?php if ($commentError): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($commentError) ?></div>
                    <?php endif; ?>
                    <?php if ($commentSuccess): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($commentSuccess) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" style="margin-bottom:1.5rem;">
                        <input type="hidden" name="action" value="comment">
                        <div class="form-group">
                            <label class="form-label">Ajouter un commentaire</label>
                            <textarea name="contenu" class="form-control" rows="3" placeholder="Partagez votre avis sur ce mémoire..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Publier le commentaire</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        📌 <a href="login.php">Connectez-vous</a> pour commenter et réagir à ce mémoire.
                    </div>
                <?php endif; ?>
                
                <?php if (empty($commentaires)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">💬</div>
                        <h3>Aucun commentaire</h3>
                        <p>Soyez le premier à commenter ce mémoire !</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($commentaires as $c): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <div class="comment-avatar"><?= strtoupper(substr($c['prenom'],0,1) . substr($c['nom'],0,1)) ?></div>
                                <div>
                                    <span class="comment-author"><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></span>
                                    <span class="comment-role role-<?= $c['role'] ?>"><?= ucfirst($c['role']) ?></span>
                                </div>
                                <span class="comment-date"><?= date('d/m/Y H:i', strtotime($c['date_commentaire'])) ?></span>
                                <?php if ($user && $user['id'] == $c['utilisateur_id']): ?>
                                    <form method="POST" style="margin-left:0.5rem;">
                                        <input type="hidden" name="action" value="delete_comment">
                                        <input type="hidden" name="comment_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer ce commentaire ?')">🗑️</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="comment-body"><?= nl2br(htmlspecialchars($c['contenu'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> MémoCore</p>
        </div>
    </footer>
    <script src="app/assets/js/main.js"></script>
</body>
</html>
