<?php
// ============================================================
// MémoCore - Modèle Mémoire
// ============================================================

require_once __DIR__ . '/../../config/database.php';

class Memoire {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Récupérer tous les mémoires validés (publics)
     */
    public function getValides($limit = null, $offset = 0) {
        $sql = '
            SELECT m.*, 
                   e.nom as etudiant_nom, e.prenom as etudiant_prenom,
                   enc.nom as encadreur_nom, enc.prenom as encadreur_prenom,
                   (SELECT COUNT(*) FROM likes l WHERE l.memoire_id = m.id) as nb_likes,
                   (SELECT COUNT(*) FROM commentaires c WHERE c.memoire_id = m.id) as nb_commentaires
            FROM memoires m
            JOIN utilisateurs e ON m.etudiant_id = e.id
            JOIN utilisateurs enc ON m.encadreur_id = enc.id
            WHERE m.statut = "valide"
            ORDER BY m.date_validation DESC
        ';
        if ($limit) {
            $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
        }
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Récupérer un mémoire par ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare('
            SELECT m.*, 
                   e.nom as etudiant_nom, e.prenom as etudiant_prenom, e.niveau as etudiant_niveau, e.filiere as etudiant_filiere,
                   enc.nom as encadreur_nom, enc.prenom as encadreur_prenom,
                   (SELECT COUNT(*) FROM likes l WHERE l.memoire_id = m.id) as nb_likes,
                   (SELECT COUNT(*) FROM commentaires c WHERE c.memoire_id = m.id) as nb_commentaires
            FROM memoires m
            JOIN utilisateurs e ON m.etudiant_id = e.id
            JOIN utilisateurs enc ON m.encadreur_id = enc.id
            WHERE m.id = ?
        ');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Mémoires en attente de validation (pour encadreur)
     */
    public function getEnAttenteByEncadreur($encadreurId) {
        $stmt = $this->db->prepare('
            SELECT m.*, 
                   e.nom as etudiant_nom, e.prenom as etudiant_prenom
            FROM memoires m
            JOIN utilisateurs e ON m.etudiant_id = e.id
            WHERE m.encadreur_id = ? AND m.statut = "en_attente"
            ORDER BY m.date_depot DESC
        ');
        $stmt->execute([$encadreurId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Mémoires déjà validés par un encadreur
     */
    public function getValidesByEncadreur($encadreurId) {
        $stmt = $this->db->prepare('
            SELECT m.*, 
                   e.nom as etudiant_nom, e.prenom as etudiant_prenom,
                   (SELECT COUNT(*) FROM likes l WHERE l.memoire_id = m.id) as nb_likes,
                   (SELECT COUNT(*) FROM commentaires c WHERE c.memoire_id = m.id) as nb_commentaires
            FROM memoires m
            JOIN utilisateurs e ON m.etudiant_id = e.id
            WHERE m.encadreur_id = ? AND m.statut = "valide"
            ORDER BY m.date_validation DESC
        ');
        $stmt->execute([$encadreurId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Mémoires déposés par un étudiant
     */
    public function getByEtudiant($etudiantId) {
        $stmt = $this->db->prepare('
            SELECT m.*, 
                   enc.nom as encadreur_nom, enc.prenom as encadreur_prenom,
                   (SELECT COUNT(*) FROM likes l WHERE l.memoire_id = m.id) as nb_likes,
                   (SELECT COUNT(*) FROM commentaires c WHERE c.memoire_id = m.id) as nb_commentaires
            FROM memoires m
            JOIN utilisateurs enc ON m.encadreur_id = enc.id
            WHERE m.etudiant_id = ?
            ORDER BY m.date_depot DESC
        ');
        $stmt->execute([$etudiantId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Déposer un nouveau mémoire
     */
    public function deposer($data) {
        $stmt = $this->db->prepare('
            INSERT INTO memoires (titre, theme, resume, fichier_pdf, niveau, filiere, annee, etudiant_id, encadreur_id, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "en_attente")
        ');
        $stmt->execute([
            $data['titre'],
            $data['theme'],
            $data['resume'],
            $data['fichier_pdf'],
            $data['niveau'],
            $data['filiere'],
            $data['annee'],
            $data['etudiant_id'],
            $data['encadreur_id']
        ]);
        
        $memoireId = $this->db->lastInsertId();
        
        // Notifier l'encadreur
        require_once __DIR__ . '/../helpers/auth.php';
        $userModel = new Utilisateur();
        $etudiant = $userModel->getById($data['etudiant_id']);
        if ($etudiant) {
            addNotification($data['encadreur_id'], 'nouveau_memoire_depose', 
                "Nouveau mémoire déposé par {$etudiant['prenom']} {$etudiant['nom']} vous est assigné pour validation.");
        }
        
        // Notifier les admins
        $adminStmt = $this->db->prepare('SELECT id FROM utilisateurs WHERE role = "administrateur"');
        $adminStmt->execute();
        $admins = $adminStmt->fetchAll();
        foreach ($admins as $admin) {
            addNotification($admin['id'], 'nouveau_memoire_depose', 
                "Nouveau mémoire déposé par {$etudiant['prenom']} {$etudiant['nom']} : \"{$data['titre']}\"");
        }
        
        return $memoireId;
    }
    
    /**
     * Valider un mémoire (par l'encadreur)
     */
    public function valider($id) {
        $stmt = $this->db->prepare('UPDATE memoires SET statut = "valide", date_validation = NOW() WHERE id = ?');
        $stmt->execute([$id]);
        
        $memoire = $this->getById($id);
        if ($memoire) {
            require_once __DIR__ . '/../helpers/auth.php';
            addNotification($memoire['etudiant_id'], 'memoire_valide', 
                "Votre mémoire \"{$memoire['titre']}\" a été validé par votre encadreur.");
        }
        return true;
    }
    
    /**
     * Rejeter un mémoire (par l'encadreur)
     */
    public function rejeter($id, $motif) {
        $stmt = $this->db->prepare('UPDATE memoires SET statut = "rejete", motif_rejet = ? WHERE id = ?');
        $stmt->execute([$motif, $id]);
        
        $memoire = $this->getById($id);
        if ($memoire) {
            require_once __DIR__ . '/../helpers/auth.php';
            addNotification($memoire['etudiant_id'], 'memoire_rejete', 
                "Votre mémoire \"{$memoire['titre']}\" a été rejeté par votre encadreur. Motif : {$motif}");
        }
        return true;
    }
    
    /**
     * Recherche avancée multicritère
     */
    public function search($criteria) {
        $sql = '
            SELECT m.*, 
                   e.nom as etudiant_nom, e.prenom as etudiant_prenom,
                   enc.nom as encadreur_nom, enc.prenom as encadreur_prenom,
                   (SELECT COUNT(*) FROM likes l WHERE l.memoire_id = m.id) as nb_likes,
                   (SELECT COUNT(*) FROM commentaires c WHERE c.memoire_id = m.id) as nb_commentaires
            FROM memoires m
            JOIN utilisateurs e ON m.etudiant_id = e.id
            JOIN utilisateurs enc ON m.encadreur_id = enc.id
            WHERE m.statut = "valide"
        ';
        
        $params = [];
        
        // Recherche par mots-clés dans titre ou résumé
        if (!empty($criteria['keywords'])) {
            $sql .= ' AND (m.titre LIKE ? OR m.resume LIKE ? OR m.theme LIKE ?)';
            $kw = '%' . $criteria['keywords'] . '%';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }
        
        // Filtre par filière
        if (!empty($criteria['filiere'])) {
            $sql .= ' AND m.filiere = ?';
            $params[] = $criteria['filiere'];
        }
        
        // Filtre par niveau
        if (!empty($criteria['niveau'])) {
            $sql .= ' AND m.niveau = ?';
            $params[] = $criteria['niveau'];
        }
        
        // Filtre par année
        if (!empty($criteria['annee'])) {
            $sql .= ' AND m.annee = ?';
            $params[] = $criteria['annee'];
        }
        
        // Tri - par défaut par date de validation
        $sort = $criteria['sort'] ?? 'date_validation';
        if ($sort === 'likes') {
            $sql .= ' ORDER BY nb_likes DESC, m.date_validation DESC';
        } else {
            $sql .= ' ORDER BY m.date_validation DESC';
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Compter les mémoires validés
     */
    public function countValides() {
        $stmt = $this->db->query('SELECT COUNT(*) as total FROM memoires WHERE statut = "valide"');
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    /**
     * Compter les mémoires en attente
     */
    public function countEnAttente() {
        $stmt = $this->db->query('SELECT COUNT(*) as total FROM memoires WHERE statut = "en_attente"');
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    /**
     * Récupérer les mémoires récents
     */
    public function getRecents($limit = 6) {
        return $this->getValides($limit, 0);
    }
    
    /**
     * Récupérer les mémoires les plus likés
     */
    public function getPopulaires($limit = 6) {
        $stmt = $this->db->query('
            SELECT m.*, 
                   e.nom as etudiant_nom, e.prenom as etudiant_prenom,
                   enc.nom as encadreur_nom, enc.prenom as encadreur_prenom,
                   (SELECT COUNT(*) FROM likes l WHERE l.memoire_id = m.id) as nb_likes,
                   (SELECT COUNT(*) FROM commentaires c WHERE c.memoire_id = m.id) as nb_commentaires
            FROM memoires m
            JOIN utilisateurs e ON m.etudiant_id = e.id
            JOIN utilisateurs enc ON m.encadreur_id = enc.id
            WHERE m.statut = "valide"
            ORDER BY nb_likes DESC, m.date_validation DESC
            LIMIT ' . (int)$limit
        );
        return $stmt->fetchAll();
    }
}

// Charger le modèle Utilisateur pour les notifications
require_once __DIR__ . '/Utilisateur.php';
