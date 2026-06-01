<?php
// ============================================================
// MémoCore - Configuration de la base de données
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'memocore');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'MémoCore');
define('APP_ROOT', __DIR__ . '/..');
define('APP_URL', 'http://localhost/MemoCore');

define('UPLOAD_DIR', APP_ROOT . '/uploads/memoires/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 Mo

// Fuseau horaire
date_default_timezone_set('Africa/Brazzaville');

// Connexion PDO
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die('Erreur de connexion à la base de données : ' . $e->getMessage());
        }
    }
    return $pdo;
}
