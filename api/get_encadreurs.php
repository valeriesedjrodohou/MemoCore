<?php
// ============================================================
// MémoCore - API : Récupérer les encadreurs par filière
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/Utilisateur.php';

header('Content-Type: application/json');

$filiere = $_GET['filiere'] ?? '';

$userModel = new Utilisateur();

if ($filiere) {
    $encadreurs = $userModel->getEncadreursByFiliere($filiere);
} else {
    $encadreurs = $userModel->getEncadreurs();
}

echo json_encode($encadreurs);
