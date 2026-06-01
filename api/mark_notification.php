<?php
// ============================================================
// MémoCore - API : Marquer notification comme lue
// ============================================================

require_once __DIR__ . '/../app/helpers/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$user = getCurrentUser();
$notifId = intval($_GET['id'] ?? $_POST['id'] ?? 0);

if ($notifId) {
    markNotificationRead($notifId, $user['id']);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
