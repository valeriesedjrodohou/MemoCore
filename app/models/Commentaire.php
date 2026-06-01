<?php
// ============================================================
// MémoCore - Modèle Commentaire
// ============================================================

require_once __DIR__ . '/../../config/database.php';

class Commentaire {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Récupérer les commentaires d'un mémoire
     */
    public function getByMemoire($memoireId) {
        $stmt = $this->db->prepare('
            SELECT c.*, u.nom, u.prenom, u.role, u.filiere
            FROM commentaires c
            JOIN utilisateurs u ON c.utilisateur_id = u.id
            WHERE c.memoire_id = ?
            ORDER BY c.date_commentaire ASC
        ');
        $stmt->execute([$memoireId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Ajouter un commentaire
     */
    public function ajouter($contenu, $utilisateurId, $memoireId) {
        $stmt = $this->db->prepare('
            INSERT INTO commentaires (contenu, utilisateur_id, memoire_id)
            VALUES (?, ?, ?)
        ');
        $stmt->execute([$contenu, $utilisateurId, $memoireId]);
        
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
                addNotification($memoire['etudiant_id'], 'nouveau_commentaire', 
                    "{$user['prenom']} {$user['nom']} a commenté votre mémoire \"{$memoire['titre']}\".");
            }
            
            // Notifier aussi l'encadreur
            if ($memoire['encadreur_id'] != $utilisateurId) {
                addNotification($memoire['encadreur_id'], 'nouveau_commentaire', 
                    "{$user['prenom']} {$user['nom']} a commenté le mémoire \"{$memoire['titre']}\" que vous encadrez.");
            }
        }
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Supprimer un commentaire
     */
    public function supprimer($id, $utilisateurId) {
        $stmt = $this->db->prepare('DELETE FROM commentaires WHERE id = ? AND utilisateur_id = ?');
        $stmt->execute([$id, $utilisateurId]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Compter les commentaires d'un mémoire
     */
    public function countByMemoire($memoireId) {
        $stmt = $this->db->prepare('SELECT COUNT(*) as total FROM commentaires WHERE memoire_id = ?');
        $stmt->execute([$memoireId]);
        $result = $stmt->fetch();
        return $result['total'];
    }
}
