<?php
// ============================================================
// MémoCore - Affichage sécurisé des PDF (utilisateurs connectés uniquement)
// Téléchargement bloqué côté serveur et côté client
// ============================================================

require_once 'app/helpers/auth.php';
require_once 'app/models/Memoire.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { die('ID invalide.'); }

$memoireModel = new Memoire();
$memoire = $memoireModel->getById($id);

if (!$memoire) {
    die('Mémoire introuvable.');
}

$canView = false;

if (isLoggedIn()) {
    $currentUser = getCurrentUser();
    if ($currentUser && $currentUser['statut'] === 'valide') {
        if ($memoire['statut'] === 'valide') {
            $canView = true;
        } elseif ($currentUser['role'] === 'encadreur' && $memoire['encadreur_id'] == $currentUser['id']) {
            $canView = true;
        } elseif ($currentUser['role'] === 'administrateur') {
            $canView = true;
        } elseif ($currentUser['role'] === 'etudiant' && $memoire['etudiant_id'] == $currentUser['id']) {
            $canView = true;
        }
    }
}

if (!$canView) {
    header('Location: login.php?error=connexion_requise&redirect=' . urlencode('memoire_detail.php?id=' . $id));
    exit;
}

$filePath = UPLOAD_DIR . $memoire['fichier_pdf'];

if (!file_exists($filePath)) {
    die('Fichier PDF introuvable sur le serveur.');
}

// Forcer l'affichage en ligne SANS option de téléchargement
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="memoire.pdf"');  // inline = pas de téléchargement
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
// Bloquer l'intégration dans des iframes externes
header('X-Frame-Options: SAMEORIGIN');
// Désactiver le téléchargement dans Chrome/Edge via Content-Security-Policy
header('Content-Security-Policy: default-src \'self\'');

readfile($filePath);
exit;
