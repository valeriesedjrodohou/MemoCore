<?php
// ============================================================
// MémoCore - Modèle Like
// ============================================================

require_once __DIR__ . '/../../config/database.php';

class Like {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Vérifier si un utilisateur a déjà liké un mémoire
     */
    public function hasLiked($utilisateurId, $memoireId) {
        $stmt = $this->db->prepare('SELECT id FROM likes WHERE utilisateur_id = ? AND memoire_id = ?');
        $stmt->execute([$utilisateurId, $memoireId]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * Ajouter un like
     */
    public function ajouter($utilisateurId, $memoireId) {
        if ($this->hasLiked($utilisateurId, $memoireId)) {
            return false; // Déjà liké
        }
        
        $stmt = $this->db->prepare('INSERT INTO likes (utilisateur_id, memoire_id) VALUES (?, ?)');
        $stmt->execute([$utilisateurId, $memoireId]);
        
        // Notifier l'étudiant auteur du mémoire
        $memoireStmt = $this->db->prepare('SELECT etudiant_id, encadreur_id, titre FROM memoires WHERE id = ?');
        $memoireStmt->execute([$memoireId]);
        $memoire = $memoireStmt->fetch();
        
        if ($memoire) {
            require_once __DIR__ . '/../helpers/auth.php';
            $userStmt = $this->db->prepare('SELECT prenom, nom FROM utilisateurs WHERE id = ?');
            $userStmt->execute([$utilisateurId]);
            $user = $userStmt->fetch();
            
            if ($memoire['etudiant_id'] != $utilisateurId) {
                addNotification($memoire['etudiant_id'], 'nouveau_like', 
                    "{$user['prenom']} {$user['nom']} a aimé votre mémoire \"{$memoire['titre']}\".");
            }
            
            if ($memoire['encadreur_id'] != $utilisateurId) {
                addNotification($memoire['encadreur_id'], 'nouveau_like', 
                    "{$user['prenom']} {$user['nom']} a aimé le mémoire \"{$memoire['titre']}\" que vous encadrez.");
            }
        }
        
        return true;
    }
    
    /**
     * Retirer un like (toggle)
     */
    public function retirer($utilisateurId, $memoireId) {
        $stmt = $this->db->prepare('DELETE FROM likes WHERE utilisateur_id = ? AND memoire_id = ?');
        $stmt->execute([$utilisateurId, $memoireId]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Toggle like (ajouter ou retirer)
     */
    public function toggle($utilisateurId, $memoireId) {
        if ($this->hasLiked($utilisateurId, $memoireId)) {
            $this->retirer($utilisateurId, $memoireId);
            return 'removed';
        } else {
            $this->ajouter($utilisateurId, $memoireId);
            return 'added';
        }
    }
    
    /**
     * Compter les likes d'un mémoire
     */
    public function countByMemoire($memoireId) {
        $stmt = $this->db->prepare('SELECT COUNT(*) as total FROM likes WHERE memoire_id = ?');
        $stmt->execute([$memoireId]);
        $result = $stmt->fetch();
        return $result['total'];
    }
}
