<?php
// ============================================================
// MémoCore - Modèle Utilisateur
// ============================================================

require_once __DIR__ . '/../../config/database.php';

class Utilisateur {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() {
        $stmt = $this->db->query('SELECT id, nom, prenom, email, role, niveau, filiere, statut, date_inscription FROM utilisateurs ORDER BY date_inscription DESC');
        return $stmt->fetchAll();
    }
    
    public function getById($id) {
        $stmt = $this->db->prepare('SELECT * FROM utilisateurs WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function getEnAttente() {
        $stmt = $this->db->prepare('SELECT * FROM utilisateurs WHERE statut = "en_attente" ORDER BY date_inscription DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getEncadreurs() {
        $stmt = $this->db->prepare('SELECT id, nom, prenom, filiere FROM utilisateurs WHERE role = "encadreur" AND statut = "valide" ORDER BY nom, prenom');
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getEncadreursByFiliere($filiere) {
        $stmt = $this->db->prepare('SELECT id, nom, prenom, filiere FROM utilisateurs WHERE role = "encadreur" AND statut = "valide" AND filiere = ? ORDER BY nom, prenom');
        $stmt->execute([$filiere]);
        return $stmt->fetchAll();
    }
    
    public function valider($id) {
        $stmt = $this->db->prepare('UPDATE utilisateurs SET statut = "valide" WHERE id = ?');
        $stmt->execute([$id]);
        
        $user = $this->getById($id);
        if ($user) {
            require_once __DIR__ . '/../helpers/auth.php';
            addNotification($id, 'inscription_validee', 'Votre inscription a été validée par l\'administrateur. Vous pouvez maintenant vous connecter.');
        }
        return true;
    }
    
    public function rejeter($id) {
        $stmt = $this->db->prepare('UPDATE utilisateurs SET statut = "rejete" WHERE id = ?');
        $stmt->execute([$id]);
        
        $user = $this->getById($id);
        if ($user) {
            require_once __DIR__ . '/../helpers/auth.php';
            addNotification($id, 'inscription_rejetee', 'Votre inscription a été rejetée par l\'administrateur. Contactez l\'administration pour plus d\'informations.');
        }
        return true;
    }
    
    public function countByRole($role) {
        $stmt = $this->db->prepare('SELECT COUNT(*) as total FROM utilisateurs WHERE role = ? AND statut = "valide"');
        $stmt->execute([$role]);
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    public function countEnAttente() {
        $stmt = $this->db->query('SELECT COUNT(*) as total FROM utilisateurs WHERE statut = "en_attente"');
        $result = $stmt->fetch();
        return $result['total'];
    }
}
