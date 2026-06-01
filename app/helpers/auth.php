<?php
// ============================================================
// MémoCore - Fonctions d'authentification
// ============================================================

require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Récupère l'utilisateur connecté
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM utilisateurs WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Vérifie le rôle de l'utilisateur connecté
 */
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

/**
 * Vérifie que l'utilisateur est connecté et validé
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    $user = getCurrentUser();
    if ($user && $user['statut'] !== 'valide') {
        session_destroy();
        header('Location: ' . APP_URL . '/login.php?error=compte_non_valide');
        exit;
    }
}

/**
 * Vérifie que l'utilisateur a un rôle spécifique
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: ' . APP_URL . '/index.php?error=acces_interdit');
        exit;
    }
}

/**
 * Inscription d'un nouvel utilisateur
 */
function register($data) {
    $db = getDB();
    
    // Vérifier si l'email existe déjà
    $stmt = $db->prepare('SELECT id FROM utilisateurs WHERE email = ?');
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Cet email est déjà utilisé.'];
    }
    
    // Hasher le mot de passe
    $hashedPassword = password_hash($data['mot_de_passe'], PASSWORD_BCRYPT);
    
    // Insérer l'utilisateur
    $stmt = $db->prepare('
        INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, niveau, filiere, statut)
        VALUES (?, ?, ?, ?, ?, ?, ?, "en_attente")
    ');
    
    $niveau = ($data['role'] === 'encadreur' || $data['role'] === 'jury') ? 'doctorat' : (!empty($data['niveau']) ? $data['niveau'] : null);
    $filiere = !empty($data['filiere']) ? $data['filiere'] : null;
    
    $stmt->execute([
        $data['nom'],
        $data['prenom'],
        $data['email'],
        $hashedPassword,
        $data['role'],
        $niveau,
        $filiere
    ]);
    
    $userId = $db->lastInsertId();
    
    // Notifier l'admin
    $adminStmt = $db->prepare('SELECT id FROM utilisateurs WHERE role = "administrateur"');
    $adminStmt->execute();
    $admins = $adminStmt->fetchAll();
    
    $roleLabel = ['etudiant' => 'Étudiant', 'encadreur' => 'Encadreur', 'jury' => 'Jury'][$data['role']] ?? $data['role'];
    $message = "Nouvelle demande d'inscription de {$data['prenom']} {$data['nom']} ({$roleLabel})";
    
    foreach ($admins as $admin) {
        addNotification($admin['id'], 'nouveau_memoire_depose', $message);
    }
    
    return ['success' => true, 'message' => 'Inscription réussie. Votre compte est en attente de validation par un administrateur.'];
}

/**
 * Connexion
 */
function login($email, $mot_de_passe) {
    $db = getDB();
    
    $stmt = $db->prepare('SELECT * FROM utilisateurs WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($mot_de_passe, $user['mot_de_passe'])) {
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
    }
    
    if ($user['statut'] === 'en_attente') {
        return ['success' => false, 'message' => 'Votre compte est en attente de validation par un administrateur.'];
    }
    
    if ($user['statut'] === 'rejete') {
        return ['success' => false, 'message' => 'Votre inscription a été rejetée. Contactez l\'administration.'];
    }
    
    // Connexion réussie
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_nom'] = $user['nom'];
    $_SESSION['user_prenom'] = $user['prenom'];
    
    // Mettre à jour la dernière connexion
    $stmt = $db->prepare('UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?');
    $stmt->execute([$user['id']]);
    
    return ['success' => true, 'user' => $user];
}

/**
 * Déconnexion
 */
function logout() {
    session_destroy();
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

/**
 * Ajouter une notification
 */
function addNotification($userId, $type, $message) {
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO notifications (utilisateur_id, type, message) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $type, $message]);
}

/**
 * Récupérer les notifications non lues
 */
function getUnreadNotifications($userId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM notifications WHERE utilisateur_id = ? AND lie = 0 ORDER BY date_notification DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Récupérer toutes les notifications
 */
function getAllNotifications($userId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM notifications WHERE utilisateur_id = ? ORDER BY date_notification DESC LIMIT 50');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Marquer une notification comme lue
 */
function markNotificationRead($notifId, $userId) {
    $db = getDB();
    $stmt = $db->prepare('UPDATE notifications SET lie = 1 WHERE id = ? AND utilisateur_id = ?');
    $stmt->execute([$notifId, $userId]);
}

/**
 * Marquer toutes les notifications comme lues
 */
function markAllNotificationsRead($userId) {
    $db = getDB();
    $stmt = $db->prepare('UPDATE notifications SET lie = 1 WHERE utilisateur_id = ? AND lie = 0');
    $stmt->execute([$userId]);
}

/**
 * Compter les notifications non lues
 */
function countUnreadNotifications($userId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) as total FROM notifications WHERE utilisateur_id = ? AND lie = 0');
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['total'];
}
