-- ============================================================
-- MémoCore - Système de Gestion de Mémoires
-- Script de création de base de données
-- Version: 1.0
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+01:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `memocore` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `memocore`;

-- ============================================================
-- Table : utilisateurs
-- Stocke tous les utilisateurs avec leurs rôles et statuts
-- ============================================================
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `commentaires`;
DROP TABLE IF EXISTS `likes`;
DROP TABLE IF EXISTS `memoires`;
DROP TABLE IF EXISTS `utilisateurs`;

CREATE TABLE `utilisateurs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mot_de_passe` VARCHAR(255) NOT NULL,
  `role` ENUM('etudiant','encadreur','jury','administrateur') NOT NULL DEFAULT 'etudiant',
  `niveau` ENUM('licence','master','doctorat') DEFAULT NULL,
  `filiere` ENUM('SIL','SI','FCA','EGP','ER','RIT','Marketing Digital','Biotech','Agro','Froid et clim','Management') DEFAULT NULL,
  `statut` ENUM('en_attente','valide','rejete') NOT NULL DEFAULT 'en_attente',
  `photo` VARCHAR(255) DEFAULT NULL,
  `date_inscription` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `derniere_connexion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table : memoires
-- Stocke les mémoires déposés par les étudiants diplômés
-- ============================================================
CREATE TABLE `memoires` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titre` VARCHAR(300) NOT NULL,
  `theme` VARCHAR(300) NOT NULL,
  `resume` TEXT NOT NULL,
  `fichier_pdf` VARCHAR(255) NOT NULL,
  `niveau` ENUM('licence','master','doctorat') NOT NULL,
  `filiere` ENUM('SIL','SI','FCA','EGP','ER','RIT','Marketing Digital','Biotech','Agro','Froid et clim','Management') NOT NULL,
  `annee` YEAR NOT NULL,
  `etudiant_id` INT UNSIGNED NOT NULL,
  `encadreur_id` INT UNSIGNED NOT NULL,
  `statut` ENUM('en_attente','valide','rejete') NOT NULL DEFAULT 'en_attente',
  `date_depot` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_validation` DATETIME DEFAULT NULL,
  `motif_rejet` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_memoire_etudiant` (`etudiant_id`),
  KEY `fk_memoire_encadreur` (`encadreur_id`),
  KEY `idx_filiere` (`filiere`),
  KEY `idx_annee` (`annee`),
  KEY `idx_statut` (`statut`),
  CONSTRAINT `fk_memoire_etudiant` FOREIGN KEY (`etudiant_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_memoire_encadreur` FOREIGN KEY (`encadreur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table : likes
-- Système de réaction (un like par utilisateur par mémoire)
-- ============================================================
CREATE TABLE `likes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` INT UNSIGNED NOT NULL,
  `memoire_id` INT UNSIGNED NOT NULL,
  `date_like` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_memoire_like` (`utilisateur_id`, `memoire_id`),
  KEY `fk_like_memoire` (`memoire_id`),
  CONSTRAINT `fk_like_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_like_memoire` FOREIGN KEY (`memoire_id`) REFERENCES `memoires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table : commentaires
-- Commentaires sur les mémoires par les utilisateurs connectés
-- ============================================================
CREATE TABLE `commentaires` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contenu` TEXT NOT NULL,
  `utilisateur_id` INT UNSIGNED NOT NULL,
  `memoire_id` INT UNSIGNED NOT NULL,
  `date_commentaire` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_commentaire_memoire` (`memoire_id`),
  KEY `fk_commentaire_utilisateur` (`utilisateur_id`),
  CONSTRAINT `fk_commentaire_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_commentaire_memoire` FOREIGN KEY (`memoire_id`) REFERENCES `memoires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table : notifications
-- Notifications pour les utilisateurs connectés
-- ============================================================
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` INT UNSIGNED NOT NULL,
  `type` ENUM('inscription_validee','inscription_rejetee','memoire_valide','memoire_rejete','nouveau_commentaire','nouveau_like','nouveau_memoire_depose') NOT NULL,
  `message` TEXT NOT NULL,
  `lie` TINYINT(1) NOT NULL DEFAULT 0,
  `date_notification` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notification_utilisateur` (`utilisateur_id`),
  CONSTRAINT `fk_notification_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DONNÉES DE TEST
-- ============================================================

-- Mot de passe par défaut pour tous les utilisateurs de test : MemoCore2024!
-- Hash généré avec password_hash('MemoCore2024!', PASSWORD_BCRYPT)

-- Administrateur
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `statut`, `date_inscription`) VALUES
(1, 'Admin', 'MémoCore', 'admin@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'administrateur', 'valide', '2024-01-01 08:00:00');

-- Encadreurs (Professeurs)
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `niveau`, `filiere`, `statut`, `date_inscription`) VALUES
(2, 'Ngassapa', 'Pierre', 'p.ngassapa@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'SIL', 'valide', '2024-01-05 09:00:00'),
(3, 'Mokonzi', 'Marie', 'm.mokonzi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'SI', 'valide', '2024-01-06 10:00:00'),
(4, 'Banzouzi', 'Jean', 'j.banzouzi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'ER', 'valide', '2024-01-07 11:00:00'),
(5, 'Loumvete', 'Serge', 's.loumvete@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'FCA', 'valide', '2024-01-08 08:30:00'),
(6, 'Nzaba', 'Clarisse', 'c.nzaba@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'Marketing Digital', 'valide', '2024-01-09 09:15:00'),
(7, 'Okombi', 'Fréderic', 'f.okombi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'Management', 'valide', '2024-01-10 10:45:00'),
(8, 'Mouanda', 'Gisèle', 'g.mouanda@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'Biotech', 'valide', '2024-01-11 07:00:00'),
(9, 'Massamba', 'Hervé', 'h.massamba@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'Agro', 'valide', '2024-01-12 14:00:00'),
(10, 'Bakala', 'Patrick', 'p.bakala@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'RIT', 'valide', '2024-01-13 08:00:00'),
(11, 'Ngoma', 'Aimée', 'a.ngoma@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'EGP', 'valide', '2024-01-14 09:30:00'),
(12, 'Yoka', 'Cédric', 'c.yoka@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'Froid et clim', 'valide', '2024-01-15 11:00:00');

-- Jurys
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `niveau`, `filiere`, `statut`, `date_inscription`) VALUES
(13, 'Tchikosi', 'Alain', 'a.tchikosi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'jury', 'doctorat', 'SIL', 'valide', '2024-01-20 08:00:00'),
(14, 'Moukala', 'Diana', 'd.moukala@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'jury', 'doctorat', 'ER', 'valide', '2024-01-21 09:00:00'),
(15, 'Nzoussi', 'Guy', 'g.nzoussi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'jury', 'doctorat', 'Management', 'valide', '2024-01-22 10:00:00');

-- Étudiants (diplômés)
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `niveau`, `filiere`, `statut`, `date_inscription`) VALUES
(16, 'Mbemba', 'Junior', 'j.mbemba@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'master', 'SIL', 'valide', '2024-02-01 08:00:00'),
(17, 'Ngoie', 'Sarah', 's.ngoie@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'licence', 'SI', 'valide', '2024-02-02 09:00:00'),
(18, 'Kimbembe', 'Oscar', 'o.kimbembe@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'doctorat', 'ER', 'valide', '2024-02-03 10:00:00'),
(19, 'Mouandza', 'Christelle', 'c.mouandza@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'master', 'FCA', 'valide', '2024-02-04 11:00:00'),
(20, 'Obami', 'Fiston', 'f.obami@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'licence', 'Marketing Digital', 'valide', '2024-02-05 08:30:00'),
(21, 'Mpassi', 'Linda', 'l.mpassi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'master', 'Management', 'valide', '2024-02-06 09:15:00'),
(22, 'Boundzela', 'Herman', 'h.boundzela@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'doctorat', 'Biotech', 'valide', '2024-02-07 10:45:00'),
(23, 'Makosso', 'Ange', 'a.makosso@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'licence', 'Agro', 'valide', '2024-02-08 07:00:00'),
(24, 'Taty', 'Willy', 'w.taty@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'master', 'RIT', 'valide', '2024-02-09 14:00:00'),
(25, 'Nzaba', 'Prosper', 'p.nzaba@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'licence', 'EGP', 'valide', '2024-02-10 08:00:00'),
(26, 'Malonga', 'Grâce', 'g.malonga@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'master', 'Froid et clim', 'valide', '2024-02-11 09:30:00'),
(27, 'Okombi', 'Sterling', 's.okombi@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'doctorat', 'SIL', 'valide', '2024-02-12 11:00:00');

-- Étudiants en attente (pour tester la validation admin)
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `niveau`, `filiere`, `statut`, `date_inscription`) VALUES
(28, 'Bakala', 'Merveille', 'm.bakala@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'etudiant', 'licence', 'SIL', 'en_attente', '2024-03-01 08:00:00'),
(29, 'Ngoie', 'Parfait', 'p.ngoie@memocore.com', '$2y$10$.Zh8sDJ1lZ1BFVt.6ZV/ieJ64aW16BFc6llxziM/jm50zsJGWKI.y', 'encadreur', 'doctorat', 'SI', 'en_attente', '2024-03-02 09:00:00');

-- ============================================================
-- MÉMOIRES DE TEST
-- Chaque mémoire est cohérent avec la filière et le niveau
-- ============================================================

INSERT INTO `memoires` (`id`, `titre`, `theme`, `resume`, `fichier_pdf`, `niveau`, `filiere`, `annee`, `etudiant_id`, `encadreur_id`, `statut`, `date_depot`, `date_validation`) VALUES
(1, 'Conception d''un système de gestion intelligente de bibliothèque universitaire basé sur l''architecture microservices',
 'Architecture logicielle et microservices',
 'Ce mémoire de master en Systèmes d''Informatique et Logiciels propose la conception et l''implémentation d''un système de gestion de bibliothèque universitaire fondé sur une architecture microservices. L''étude compare les architectures monolithiques et microservices à travers une analyse détaillée des performances, de la scalabilité et de la maintenabilité. Les technologies utilisées incluent Spring Boot, Docker, Kubernetes et une base de données PostgreSQL. Les résultats démontrent que l''architecture microservices offre une meilleure scalabilité horizontale et une indépendance de déploiement, tout en introduisant une complexité accrue dans la gestion des communications inter-services via API Gateway et Service Discovery.',
 'memoire_mbemba_junior_2024.pdf', 'master', 'SIL', 2024, 16, 2, 'valide', '2024-03-15 10:00:00', '2024-03-20 14:30:00'),

(2, 'Optimisation des chaînes d''approvisionnement dans les systèmes industriels : Application aux usines de transformation du bois',
 'Optimisation des processus industriels',
 'Cette thèse de licence en Système Industriel étudie l''optimisation des chaînes d''approvisionnement appliquées aux usines de transformation du bois en République du Congo. L''auteur analyse les goulets d''étranglement existants dans les flux logistiques et propose un modèle d''optimisation basé sur la théorie des contraintes (TOC) et le lean manufacturing. L''étude quantitative porte sur trois usines et utilise des outils de simulation Arena pour modéliser les flux. Les résultats montrent une réduction de 23% du temps de cycle et une amélioration de 18% du taux de rendement global (TRG) après implémentation des recommandations.',
 'memoire_ngoie_sarah_2024.pdf', 'licence', 'SI', 2024, 17, 3, 'valide', '2024-03-20 09:00:00', '2024-03-25 16:00:00'),

(3, 'Modélisation et simulation d''un système hybride solaire-éolien pour l''électrification rurale en zone équatoriale',
 'Énergies renouvelables et systèmes hybrides',
 'Ce doctorat en Énergie Renouvelable propose la modélisation, la simulation et l''optimisation d''un système hybride solaire-éolien adapté aux conditions climatiques équatoriales. La recherche développe un modèle mathématique couplé utilisant MATLAB/Simulink pour simuler le comportement dynamique du système sur une année complète. L''étude intègre des données météorologiques de trois sites congolais et utilise l''algorithme PSO (Particle Swarm Optimization) pour l''optimisation dimensionnelle. Les résultats indiquent que le couplage solaire-éolien permet d''atteindre un taux de disponibilité énergétique de 96,7% avec un coût de production de 0,087 USD/kWh, rendant la solution économiquement viable pour l''électrification rurale.',
 'memoire_kimbembe_oscar_2024.pdf', 'doctorat', 'ER', 2024, 18, 4, 'valide', '2024-04-01 11:00:00', '2024-04-08 10:00:00'),

(4, 'Analyse financière et évaluation de la performance des entreprises cotées en bourse en Afrique Centrale',
 'Finance comptable et audit',
 'Ce mémoire de master en Finance Comptabilité et Audit analyse la performance financière des entreprises cotées à la Bourse des Valeurs de l''Afrique Centrale (BVMAC). L''étude utilise les ratios financiers, l''analyse discriminante et le modèle Altman Z-score pour évaluer la santé financière de 15 entreprises sur la période 2018-2023. Les résultats révèlent que les entreprises du secteur bancaire affichent les meilleurs indicateurs de rentabilité, tandis que celles du secteur extractif présentent une volatilité significative. L''auteur propose un cadre d''évaluation adapté au contexte régional intégrant les spécificités économiques de la CEMAC.',
 'memoire_mouandza_christelle_2024.pdf', 'master', 'FCA', 2024, 19, 5, 'valide', '2024-04-10 08:30:00', '2024-04-15 09:00:00'),

(5, 'Stratégie de marketing digital pour les PME congolaises : Impact des réseaux sociaux sur la notoriété de marque',
 'Marketing numérique et réseaux sociaux',
 'Cette recherche de licence en Marketing Digital étudie l''impact des stratégies de marketing digital sur la notoriété des PME congolaises. L''auteur mène une enquête quantitative auprès de 350 consommateurs et une analyse de cas sur 12 PME utilisant Facebook, Instagram et WhatsApp Business. Les résultats montrent que les entreprises ayant une stratégie digitale structurée augmentent leur notoriété de marque de 67% et leur chiffre d''affaires de 34% en moyenne. L''étude propose un guide méthodologique pour l''élaboration d''une stratégie digitale adaptée au contexte congolais, incluant le choix des plateformes et la création de contenu engageant.',
 'memoire_obami_fiston_2024.pdf', 'licence', 'Marketing Digital', 2024, 20, 6, 'valide', '2024-04-12 14:00:00', '2024-04-18 11:00:00'),

(6, 'Gestion stratégique des ressources humaines et performance organisationnelle dans le secteur public congolais',
 'Management et ressources humaines',
 'Ce mémoire de master en Management examine la relation entre la gestion stratégique des ressources humaines et la performance organisationnelle dans les administrations publiques congolaises. L''étude quantitative porte sur 250 agents de cinq ministères et utilise les méthodes de régression linéaire multiple et d''analyse structurelle. Les résultats démontrent que les pratiques de recrutement basées sur les compétences, la formation continue et les systèmes de récompense expliquent 62% de la variance de la performance organisationnelle. L''auteur recommande la mise en place d''un système de gestion intégrée des talents adapté aux contraintes budgétaires du secteur public.',
 'memoire_mpassi_linda_2024.pdf', 'master', 'Management', 2024, 21, 7, 'valide', '2024-04-15 10:30:00', '2024-04-20 15:00:00'),

(7, 'Caractérisation moléculaire et évaluation du potentiel thérapeutique des plantes médicinales du bassin du Congo',
 'Biotechnologie et pharmacopée naturelle',
 'Cette thèse de doctorat en Biotech étudie la caractérisation moléculaire et le potentiel thérapeutique de huit plantes médicinales du bassin du Congo. L''auteur utilise des techniques de chromatographie HPLC, spectrométrie de masse et des tests d''activité antimicrobienne in vitro. Les résultats identifient 23 composés bioactifs dont trois alcaloïdes inédits présentant une activité antibactérienne significative contre Staphylococcus aureus et Escherichia coli avec des CMI inférieures à 10 μg/mL. L''étude ouvre des perspectives pour le développement de nouveaux agents antimicrobiens issus de la biodiversité congolaise.',
 'memoire_boundzela_herman_2024.pdf', 'doctorat', 'Biotech', 2024, 22, 8, 'valide', '2024-04-20 09:00:00', '2024-04-28 10:00:00'),

(8, 'Amélioration des rendements des cultures vivrières par l''agriculture de conservation dans les savanes congolaises',
 'Agronomie et développement durable',
 'Ce mémoire de licence en Agro évalue l''impact de l''agriculture de conservation sur les rendements des cultures vivrières dans les savanes congolaises. L''expérimentation porte sur trois années de suivi comparatif entre agriculture conventionnelle et agriculture de conservation sur des parcelles de manioc, maïs et arachide. Les résultats montrent une augmentation progressive des rendements de 35% pour le manioc, 28% pour le maïs et 22% pour l''arachide dès la deuxième année, avec une amélioration significative de la teneur en matière organique du sol. L''auteur propose un guide pratique d''agriculture de conservation adapté aux conditions pédoclimatiques locales.',
 'memoire_makosso_ange_2024.pdf', 'licence', 'Agro', 2024, 23, 9, 'valide', '2024-04-25 08:00:00', '2024-05-01 14:00:00'),

(9, 'Conception d''un réseau de capteurs IoT pour la surveillance en temps réel des installations pétrolières',
 'Réseaux informatiques et télécommunications',
 'Ce mémoire de master en RIT propose la conception et l''implémentation d''un réseau de capteurs IoT dédié à la surveillance en temps réel des installations pétrolières. L''architecture repose sur le protocole MQTT pour la communication, LoRaWAN pour la connectivité longue portée et une plateforme de visualisation basée sur Grafana. L''étude compare les protocoles de communication LPWAN et démontre la supériorité de LoRaWAN en milieu industriel isolé avec une portée de 15 km en zone rurale. Les tests de fiabilité montrent un taux de livraison des données de 99,2% et un délai moyen de transmission de 2,3 secondes.',
 'memoire_taty_willy_2024.pdf', 'master', 'RIT', 2024, 24, 10, 'valide', '2024-05-01 11:00:00', '2024-05-06 09:30:00'),

(10, 'Évaluation de l''efficacité énergétique des bâtiments publics en climat tropical humide : Cas de Brazzaville',
 'Énergie et génie des procédés',
 'Ce mémoire de licence en EGP évalue l''efficacité énergétique des bâtiments publics à Brazzaville en climat tropical humide. L''étude utilise la méthode d''audit énergétique et la simulation thermique dynamique avec le logiciel DesignBuilder. Les résultats révèlent que 73% des bâtiments audités présentent un indice de performance énergétique supérieur aux normes, principalement à cause de la climatisation excessive et de l''isolation défaillante. L''auteur propose des solutions d''efficacité énergétique incluant l''isolation thermique par l''extérieur, la ventilation naturelle croisée et l''utilisation de climatisation à inversion, permettant une réduction de 40% de la consommation énergétique.',
 'memoire_nzaba_prosper_2024.pdf', 'licence', 'EGP', 2024, 25, 11, 'valide', '2024-05-05 09:00:00', '2024-05-10 16:00:00'),

(11, 'Optimisation énergétique des systèmes de climatisation dans les bâtiments tertiaires en zone tropicale',
 'Froid et climatisation',
 'Ce mémoire de master en Froid et climatisation étudie l''optimisation énergétique des systèmes de climatisation dans les bâtiments tertiaires en zone tropicale. L''auteur analyse les performances de différents systèmes (split, centralisé, VRV) sur 10 bâtiments tertiaires de Pointe-Noire et Brazzaville. La simulation avec TRNSYS montre que le système VRV avec récupération de chaleur offre le meilleur COP saisonnier de 4,8, contre 3,2 pour les systèmes split classiques. L''intégration de panneaux solaires photovoltaïques permet de réduire la facture énergétique de climatisation de 55% avec un temps de retour sur investissement de 6 ans.',
 'memoire_malonga_grace_2024.pdf', 'master', 'Froid et clim', 2024, 26, 12, 'valide', '2024-05-08 10:00:00', '2024-05-12 11:30:00'),

(12, 'Intelligence artificielle et traitement automatique des langues africaines : Application au lingala et au kituba',
 'Intelligence artificielle et TAL',
 'Ce doctorat en SIL explore l''application de l''intelligence artificielle au traitement automatique des langues africaines, spécifiquement le lingala et le kituba. L''auteur développe des modèles de plongement lexical (word embeddings) à partir d''un corpus de 50 000 phrases annotées et entraîne des transformers pour les tâches de traduction automatique, d''analyse syntaxique et de reconnaissance d''entités nommées. Les résultats montrent que le modèle basé sur l''architecture Transformer fine-tuné atteint un score BLEU de 42,3 pour la traduction lingala-français, surpassant les modèles seq2seq traditionnels. Le corpus et les modèles sont mis à disposition de la communauté scientifique.',
 'memoire_okombi_sterling_2024.pdf', 'doctorat', 'SIL', 2024, 27, 2, 'valide', '2024-05-10 14:00:00', '2024-05-15 09:00:00');

-- Mémoire en attente de validation
INSERT INTO `memoires` (`id`, `titre`, `theme`, `resume`, `fichier_pdf`, `niveau`, `filiere`, `annee`, `etudiant_id`, `encadreur_id`, `statut`, `date_depot`) VALUES
(13, 'Développement d''une application mobile de e-commerce pour l''artisanat congolais',
 'Développement mobile et e-commerce',
 'Ce mémoire de master en SIL propose la conception et le développement d''une application mobile de e-commerce dédiée à la promotion et la commercialisation de l''artisanat congolais. L''application utilise React Native pour le développement cross-platform, Node.js pour le backend et MongoDB pour la base de données. L''étude intègre un système de paiement mobile adapté au contexte africain (M-Pesa, Airtel Money) et un système de recommandation basé sur le filtrage collaboratif.',
 'memoire_mbemba_junior_2024_v2.pdf', 'master', 'SIL', 2024, 16, 2, 'en_attente', '2024-05-20 08:00:00');

-- ============================================================
-- COMMENTAIRES DE TEST
-- ============================================================

INSERT INTO `commentaires` (`id`, `contenu`, `utilisateur_id`, `memoire_id`, `date_commentaire`) VALUES
(1, 'Excellent travail sur l''architecture microservices ! La comparaison avec l''approche monolithique est très bien documentée. Les résultats de performance sont convaincants et la méthodologie est rigoureuse. Ce mémoire pourrait servir de référence pour les futurs travaux sur le sujet dans notre université.', 13, 1, '2024-04-01 09:00:00'),
(2, 'L''analyse des contraintes liées aux communications inter-services est particulièrement pertinente. J''aurais aimé voir une discussion plus approfondie sur les patterns de résilience comme Circuit Breaker. Néanmoins, la qualité globale du travail est remarquable pour un mémoire de master.', 2, 1, '2024-04-02 11:00:00'),
(3, 'L''application de la théorie des contraintes aux usines de transformation du bois est une approche novatrice dans notre contexte. Les résultats obtenus avec la simulation Arena sont très encourageants et pourraient convaincre les industriels d''adopter ces méthodes.', 3, 2, '2024-04-05 14:00:00'),
(4, 'Félicitations pour cette recherche de haute qualité ! L''optimisation par PSO est bien maîtrisée et les données météorologiques utilisées sont pertinentes. Le coût de production obtenu est compétitif et pourrait attirer des investisseurs pour l''électrification rurale.', 14, 3, '2024-04-15 10:00:00'),
(5, 'Les composés bioactifs identifiés ouvrent des perspectives passionnantes pour la pharmacopée congolaise. Les tests in vitro sont rigoureux et les CMI obtenues sont prometteuses. Il serait intéressant de poursuivre avec des études in vivo pour valider ces résultats précliniques.', 8, 7, '2024-05-05 16:00:00'),
(6, 'L''approche d''agriculture de conservation proposée est parfaitement adaptée à notre contexte. L''augmentation progressive des rendements dès la deuxième année est un argument fort pour convaincre les agriculteurs. Le guide pratique est un ajout précieux pour le transfert de connaissances.', 9, 8, '2024-05-10 09:00:00'),
(7, 'Le modèle Transformer fine-tuné pour le lingala est une contribution significative au TAL des langues africaines. Le score BLEU de 42,3 est honorable pour des langues à ressources limitées. La mise à disposition du corpus est une excellente initiative pour la reproductibilité.', 13, 12, '2024-05-18 11:30:00'),
(8, 'Très belle étude comparative des systèmes de climatisation ! Le COP saisonnier du système VRV est impressionnant. L''intégration photovoltaïque est une solution d''avenir pour réduire notre dépendance aux énergies fossiles dans le secteur tertiaire.', 12, 11, '2024-05-15 08:00:00'),
(9, 'La stratégie digitale proposée est concrète et applicable. Les résultats sur l''impact des réseaux sociaux sont très instructifs pour les PME congolaises qui hésitent encore à se digitaliser. Le guide méthodologique est un outil pratique et bien structuré.', 6, 5, '2024-04-25 15:00:00'),
(10, 'L''audit énergétique réalisé est très complet. Les solutions proposées d''isolation thermique et de ventilation naturelle sont des approches passives souvent négligées dans nos régions alors qu''elles sont très efficaces. La réduction de 40% est un objectif atteignable et chiffré.', 11, 10, '2024-05-15 10:30:00');

-- ============================================================
-- LIKES DE TEST
-- ============================================================

INSERT INTO `likes` (`utilisateur_id`, `memoire_id`, `date_like`) VALUES
(13, 1, '2024-04-01 09:05:00'),
(17, 1, '2024-04-03 10:00:00'),
(2, 1, '2024-04-04 08:00:00'),
(20, 1, '2024-04-05 12:00:00'),
(3, 2, '2024-04-06 09:00:00'),
(16, 2, '2024-04-07 11:00:00'),
(14, 3, '2024-04-16 08:00:00'),
(18, 3, '2024-04-17 10:00:00'),
(4, 3, '2024-04-18 09:00:00'),
(13, 3, '2024-04-19 14:00:00'),
(5, 4, '2024-04-20 11:00:00'),
(19, 4, '2024-04-21 08:00:00'),
(6, 5, '2024-04-26 09:00:00'),
(20, 5, '2024-04-27 10:00:00'),
(17, 5, '2024-04-28 11:00:00'),
(7, 6, '2024-04-25 14:00:00'),
(21, 6, '2024-04-26 16:00:00'),
(8, 7, '2024-05-06 09:00:00'),
(22, 7, '2024-05-07 10:00:00'),
(14, 7, '2024-05-08 11:00:00'),
(9, 8, '2024-05-11 08:00:00'),
(23, 8, '2024-05-12 09:00:00'),
(10, 9, '2024-05-08 14:00:00'),
(24, 9, '2024-05-09 15:00:00'),
(11, 10, '2024-05-13 08:00:00'),
(25, 10, '2024-05-14 09:00:00'),
(12, 11, '2024-05-16 10:00:00'),
(26, 11, '2024-05-17 11:00:00'),
(13, 12, '2024-05-18 14:00:00'),
(27, 12, '2024-05-19 08:00:00'),
(2, 12, '2024-05-20 09:00:00');

-- ============================================================
-- NOTIFICATIONS DE TEST
-- ============================================================

INSERT INTO `notifications` (`utilisateur_id`, `type`, `message`, `lie`, `date_notification`) VALUES
-- Notifications pour l'admin
(1, 'nouveau_memoire_depose', 'Nouveau mémoire déposé par Junior Mbemba : "Conception d''un système de gestion intelligente..."', 1, '2024-03-15 10:00:00'),
(1, 'nouveau_memoire_depose', 'Nouveau mémoire déposé par Sarah Ngoie : "Optimisation des chaînes d''approvisionnement..."', 1, '2024-03-20 09:00:00'),
(1, 'nouveau_memoire_depose', 'Nouveau mémoire déposé par Oscar Kimbembe : "Modélisation et simulation d''un système hybride..."', 1, '2024-04-01 11:00:00'),
(1, 'inscription_validee', 'Nouvelle demande d''inscription de Merveille Bakala (Étudiant, SIL)', 0, '2024-03-01 08:00:00'),
(1, 'inscription_validee', 'Nouvelle demande d''inscription de Parfait Ngoie (Encadreur, SI)', 0, '2024-03-02 09:00:00'),

-- Notifications pour l'encadreur Ngassapa
(2, 'nouveau_memoire_depose', 'Nouveau mémoire déposé par Junior Mbemba vous est assigné pour validation.', 1, '2024-03-15 10:00:00'),
(2, 'nouveau_memoire_depose', 'Nouveau mémoire déposé par Sterling Okombi vous est assigné pour validation.', 1, '2024-05-10 14:00:00'),
(2, 'nouveau_commentaire', 'Alain Tchikosi a commenté le mémoire de Junior Mbemba que vous encadrez.', 1, '2024-04-01 09:00:00'),
(2, 'nouveau_like', 'Alain Tchikosi a aimé le mémoire de Junior Mbemba que vous encadrez.', 1, '2024-04-01 09:05:00'),

-- Notifications pour les étudiants
(16, 'memoire_valide', 'Votre mémoire "Conception d''un système de gestion intelligente..." a été validé par votre encadreur.', 1, '2024-03-20 14:30:00'),
(16, 'nouveau_commentaire', 'Alain Tchikosi a commenté votre mémoire.', 1, '2024-04-01 09:00:00'),
(16, 'nouveau_like', 'Sarah Ngoie a aimé votre mémoire.', 1, '2024-04-03 10:00:00'),
(17, 'memoire_valide', 'Votre mémoire "Optimisation des chaînes d''approvisionnement..." a été validé par votre encadreur.', 1, '2024-03-25 16:00:00'),
(18, 'memoire_valide', 'Votre mémoire "Modélisation et simulation d''un système hybride..." a été validé par votre encadreur.', 1, '2024-04-08 10:00:00'),
(27, 'memoire_valide', 'Votre mémoire "Intelligence artificielle et traitement automatique..." a été validé par votre encadreur.', 1, '2024-05-15 09:00:00'),
(27, 'nouveau_commentaire', 'Alain Tchikosi a commenté votre mémoire.', 1, '2024-05-18 11:30:00'),
(27, 'nouveau_like', 'Pierre Ngassapa a aimé votre mémoire.', 0, '2024-05-20 09:00:00'),

-- Notifications pour les encadreurs sur les likes/commentaires
(3, 'nouveau_commentaire', 'Un commentaire a été ajouté sur le mémoire de Sarah Ngoie que vous encadrez.', 1, '2024-04-05 14:00:00'),
(4, 'nouveau_like', 'Diana Moukala a aimé le mémoire d''Oscar Kimbembe que vous encadrez.', 1, '2024-04-16 08:00:00'),
(6, 'nouveau_commentaire', 'Un commentaire a été ajouté sur le mémoire de Fiston Obami que vous encadrez.', 1, '2024-04-25 15:00:00'),
(8, 'nouveau_commentaire', 'Un commentaire a été ajouté sur le mémoire d''Herman Boundzela que vous encadrez.', 1, '2024-05-05 16:00:00'),
(12, 'nouveau_commentaire', 'Un commentaire a été ajouté sur le mémoire de Grâce Malonga que vous encadrez.', 1, '2024-05-15 08:00:00');
