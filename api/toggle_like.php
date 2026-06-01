<?php
// ============================================================
// MémoCore - API : Toggle Like
// ============================================================

require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/models/Like.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$user = getCurrentUser();
if (!$user || $user['statut'] !== 'valide') {
    echo json_encode(['success' => false, 'message' => 'Compte non validé']);
    exit;
}

$memoireId = intval($_POST['memoire_id'] ?? 0);
if (!$memoireId) {
    echo json_encode(['success' => false, 'message' => 'ID mémoire invalide']);
    exit;
}

$likeModel = new Like();
$result = $likeModel->toggle($user['id'], $memoireId);
$totalLikes = $likeModel->countByMemoire($memoireId);

echo json_encode([
    'success' => true,
    'action' => $result,
    'total_likes' => $totalLikes
]);
