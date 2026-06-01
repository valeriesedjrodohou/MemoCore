<?php
// ============================================================
// MémoCore - API : Marquer toutes les notifications comme lues
// ============================================================

require_once __DIR__ . '/../app/helpers/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$user = getCurrentUser();
markAllNotificationsRead($user['id']);
echo json_encode(['success' => true]);
