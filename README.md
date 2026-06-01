# 📚 MémoCore - Plateforme de Gestion de Mémoires Académiques

## 📋 Table des matières

1. [Présentation](#présentation)
2. [Architecture technique](#architecture-technique)
3. [Fonctionnalités](#fonctionnalités)
4. [Installation](#installation)
5. [Comptes de test](#comptes-de-test)
6. [Guide d'utilisation par rôle](#guide-dutilisation-par-rôle)
7. [Sécurité](#sécurité)
8. [Structure du projet](#structure-du-projet)
9. [Filières et niveaux](#filières-et-niveaux)
10. [Dépannage](#dépannage)

---

## Présentation

**MémoCore** est une plateforme web de gestion et de consultation de mémoires académiques développée en PHP natif. Elle permet aux étudiants diplômés de déposer leurs mémoires, aux encadreurs de les valider pédagogiquement, et à la communauté académique de les consulter, les commenter et les apprécier.

### Objectifs

- Centraliser la gestion des mémoires académiques au sein d'un établissement universitaire
- Garantir la sécurité des documents (aucun téléchargement direct possible)
- Offrir une recherche avancée multicritère pour retrouver facilement les mémoires
- Faciliter les interactions académiques (commentaires, likes, notifications)
- Assurer un workflow de validation rigoureux (inscription → validation admin, dépôt → validation encadreur)

---

## Architecture technique

MémoCore suit une architecture **3 tiers** structurée en **MVC** :

```
┌─────────────────────────────────────────┐
│           COUCHE PRÉSENTATION           │
│  HTML / CSS / JavaScript                │
│  (Vues dans app/views/ + pages racine)  │
├─────────────────────────────────────────┤
│           COUCHE MÉTIER                 │
│  PHP natif (Contrôleurs + Modèles)      │
│  (app/controllers/ + app/models/)       │
│  Helpers : auth.php (authentification)  │
├─────────────────────────────────────────┤
│           COUCHE PERSISTANCE            │
│  MySQL via PDO                          │
│  (config/database.php)                  │
└─────────────────────────────────────────┘
```

### Technologies utilisées

| Composant | Technologie |
|-----------|-------------|
| Serveur web | Apache (WAMP) |
| Langage serveur | PHP 7.4+ (natif, PDO) |
| Base de données | MySQL 5.7+ / MariaDB 10.3+ |
| Frontend | HTML5, CSS3, JavaScript vanilla |
| Sécurité | bcrypt (password_hash), PDO préparé, .htaccess |

---

## Fonctionnalités

### 📝 Système d'authentification et rôles

- **5 rôles** : Visiteur, Étudiant, Encadreur, Jury, Administrateur
- **Inscription** : Formulaire avec choix du rôle, filière et niveau
- **Validation admin** : Tout nouvel utilisateur a le statut `en_attente` jusqu'à validation par l'administrateur
- **Connexion sécurisée** : Vérification du mot de passe avec bcrypt, redirection selon le rôle
- **Déconnexion** : Accessible depuis n'importe quelle page via le bouton 🚪

### 📚 Gestion des mémoires

- **Dépôt** : L'étudiant diplômé uploade son mémoire PDF avec thème, titre, résumé, filière, année et choix de l'encadreur
- **Validation pédagogique** : Le mémoire apparaît chez l'encadreur choisi qui peut le valider ou le rejeter (avec motif)
- **Consultation** : Les mémoires validés sont publics et consultables par tous
- **États** : `en_attente` → `valide` ou `rejete`

### 🔒 Sécurité "Zéro Téléchargement"

- Les PDF ne sont **jamais** accessibles via un lien direct (ex: `uploads/memoire.pdf`)
- Un script PHP `display_pdf.php?id=...` lit le flux du fichier et l'affiche dans un viewer
- Le dossier `uploads/` est protégé par `.htaccess` (Deny from all)
- JavaScript bloque : clic droit, impression (media print), sélection de texte, CTRL+S, CTRL+P, F12

### 💬 Commentaires et Likes

- **Commentaires** : Les utilisateurs connectés (Étudiant, Encadreur, Jury) peuvent commenter les mémoires
- **Likes** : Système de réaction toggle (un like par utilisateur par mémoire)
- **Visiteurs** : Ne peuvent ni commenter ni liker (ils doivent se connecter ou juste visiter)

### 🔍 Recherche avancée

- Recherche par **mots-clés** dans le titre, le résumé et le thème
- Filtre par **filière**, **niveau**, **année**


### 🔔 Système de notifications

Les notifications sont visibles par l'utilisateur connecté (icône 🔔 dans la barre de navigation) et peuvent être marquées comme lues. Types de notifications :

| Type | Destinataire | Déclencheur |
|------|-------------|-------------|
| `inscription_validee` | Utilisateur | Admin valide l'inscription |
| `inscription_rejetee` | Utilisateur | Admin rejette l'inscription |
| `nouveau_memoire_depose` | Encadreur + Admin | Étudiant dépose un mémoire |
| `memoire_valide` | Étudiant | Encadreur valide le mémoire |
| `memoire_rejete` | Étudiant | Encadreur rejette le mémoire |
| `nouveau_commentaire` | Étudiant + Encadreur | Quelqu'un commente un mémoire |
| `nouveau_like` | Étudiant + Encadreur | Quelqu'un like un mémoire |

---

## Installation

### Prérequis

- **WAMP** (ou XAMPP/LAMP) avec PHP 7.4+ et MySQL 5.7+
- Navigateur web moderne (Chrome, Firefox, Edge)

### Étapes d'installation

#### Méthode 1 : Installation automatique (recommandée)

1. **Décompressez** l'archive `MemoCore.zip` dans le dossier `www` de WAMP :
   ```
   C:\wamp64\www\MemoCore\
   ```

2. **Démarrez WAMP** et assurez-vous que les services Apache et MySQL sont actifs (icône verte).

3. **Ouvrez votre navigateur** et accédez à :
   ```
   http://localhost/MemoCore/install.php
   ```

4. **Remplissez le formulaire** avec vos informations de connexion MySQL :
   - Hôte : `localhost`
   - Nom de la base : `memocore`
   - Utilisateur : `root`
   - Mot de passe : *(laisser vide par défaut sur WAMP)*

5. **Cliquez sur "Installer MémoCore"**. La base de données sera créée automatiquement avec les données de test.

6. **Accédez à l'application** : `http://localhost/MemoCore/`

#### Méthode 2 : Installation manuelle

1. Décompressez l'archive dans `C:\wamp64\www\MemoCore\`

2. Ouvrez phpMyAdmin (`http://localhost/phpmyadmin`)

3. Créez une base de données `memocore` avec l'interclassement `utf8mb4_unicode_ci`

4. Importez le fichier `sql/memocore.sql` dans cette base de données

5. Modifiez le fichier `config/database.php` si vos identifiants MySQL sont différents :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'memocore');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

6. Accédez à `http://localhost/MemoCore/`

---

## Comptes de test

Tous les comptes de test utilisent le mot de passe : **`MemoCore2024!`**

### 👨‍💼 Administrateur

| Email | Rôle | Statut |
|-------|------|--------|
| admin@memocore.com | Administrateur | Validé |

### 👨‍🏫 Encadreurs

| Email | Nom | Filière |
|-------|-----|---------|
| p.ngassapa@memocore.com | Pierre Ngassapa | SIL |
| m.mokonzi@memocore.com | Marie Mokonzi | SI |
| j.banzouzi@memocore.com | Jean Banzouzi | ER |
| s.loumvete@memocore.com | Serge Loumvete | FCA |
| c.nzaba@memocore.com | Clarisse Nzaba | Marketing Digital |
| f.okombi@memocore.com | Fréderic Okombi | Management |
| g.mouanda@memocore.com | Gisèle Mouanda | Biotech |
| h.massamba@memocore.com | Hervé Massamba | Agro |
| p.bakala@memocore.com | Patrick Bakala | RIT |
| a.ngoma@memocore.com | Aimée Ngoma | EGP |
| c.yoka@memocore.com | Cédric Yoka | Froid et clim |

### ⚖️ Jurys

| Email | Nom | Filière |
|-------|-----|---------|
| a.tchikosi@memocore.com | Alain Tchikosi | SIL |
| d.moukala@memocore.com | Diana Moukala | ER |
| g.nzoussi@memocore.com | Guy Nzoussi | Management |

### 🎓 Étudiants

| Email | Nom | Niveau | Filière | Mémoire(s) |
|-------|-----|--------|---------|-----------|
| j.mbemba@memocore.com | Junior Mbemba | Master | SIL | 2 (1 validé, 1 en attente) |
| s.ngoie@memocore.com | Sarah Ngoie | Licence | SI | 1 validé |
| o.kimbembe@memocore.com | Oscar Kimbembe | Doctorat | ER | 1 validé |
| c.mouandza@memocore.com | Christelle Mouandza | Master | FCA | 1 validé |
| f.obami@memocore.com | Fiston Obami | Licence | Marketing Digital | 1 validé |
| l.mpassi@memocore.com | Linda Mpassi | Master | Management | 1 validé |
| h.boundzela@memocore.com | Herman Boundzela | Doctorat | Biotech | 1 validé |
| a.makosso@memocore.com | Ange Makosso | Licence | Agro | 1 validé |
| w.taty@memocore.com | Willy Taty | Master | RIT | 1 validé |
| p.nzaba@memocore.com | Prosper Nzaba | Licence | EGP | 1 validé |
| g.malonga@memocore.com | Grâce Malonga | Master | Froid et clim | 1 validé |
| s.okombi@memocore.com | Sterling Okombi | Doctorat | SIL | 1 validé |

### ⏳ Comptes en attente de validation (pour tester l'admin)

| Email | Nom | Rôle | Filière |
|-------|-----|------|---------|
| m.bakala@memocore.com | Merveille Bakala | Étudiant | SIL |
| p.ngoie@memocore.com | Parfait Ngoie | Encadreur | SI |

### 📊 Données d'interaction préexistantes

L'application est livrée avec des **interactions déjà existantes** pour tester l'expérience utilisateur :

- **12 mémoires** validés et publiés (1 en attente de validation)
- **10 commentaires** rédigés par des jurys, encadreurs et étudiants
- **31 likes** répartis sur les différents mémoires
- **25+ notifications** préexistantes pour les différents utilisateurs
- Chaque étudiant a **déjà déposé au moins 1 mémoire**, validé par son encadreur
- Des commentaires et likes ont été faits par d'autres utilisateurs

---

## Guide d'utilisation par rôle

### 👤 Visiteur (non connecté)

Le visiteur peut :
- ✅ Consulter la page d'accueil avec les statistiques
- ✅ Parcourir les mémoires validés
- ✅ Utiliser la recherche avancée (mots-clés, filière, niveau, année, encadreur)
- ✅ Voir le détail d'un mémoire (résumé, PDF dans le viewer sécurisé)
- ✅ Voir les commentaires et le nombre de likes
- ❌ **Ne peut pas** commenter, liker, déposer de mémoire, ni accéder aux dashboards

**Pour accéder aux fonctionnalités**, le visiteur doit s'inscrire et être validé par un admin.

---

### 🎓 Étudiant diplômé

L'étudiant connecté peut :

1. **Déposer un mémoire**
   - Cliquer sur "Mon Espace" dans la barre de navigation
   - Remplir le formulaire : titre, thème, résumé, niveau, filière, année, encadreur
   - Uploader le fichier PDF (50 Mo max)
   - Le mémoire est en attente de validation par l'encadreur choisi

2. **Suivre ses mémoires**
   - Voir le statut de chaque mémoire déposé : en attente, validé, rejeté
   - En cas de rejet, le motif est affiché
   - Si validé, accéder à la page publique du mémoire

3. **Interagir avec les autres mémoires**
   - Commenter les mémoires des autres étudiants
   - Liker les mémoires appréciés

4. **Consulter ses notifications**
   - Notification quand l'encadreur valide/rejette le mémoire
   - Notification quand quelqu'un commente ou like votre mémoire

---

### 👨‍🏫 Encadreur (Professeur)

L'encadreur connecté peut :

1. **Valider les mémoires assignés**
   - Accéder à "Mon Espace" pour voir les mémoires en attente
   - Consulter le PDF de chaque mémoire
   - **Valider** le mémoire (il devient public)
   - **Rejeter** le mémoire avec un motif obligatoire

2. **Suivre les mémoires validés**
   - Voir la liste des mémoires validés avec les statistiques (likes, commentaires)
   - Accéder au détail de chaque mémoire

3. **Interagir avec la plateforme**
   - Commenter tous les mémoires
   - Liker les mémoires

4. **Recevoir des notifications**
   - Quand un étudiant dépose un mémoire vous assignant comme encadreur
   - Quand quelqu'un commente ou like un mémoire que vous encadrez

---

### ⚖️ Jury

Le jury connecté peut :

1. **Consulter tous les mémoires validés**
   - Accès à "Mon Espace" avec la liste complète
   - Recherche avancée pour filtrer par filière, niveau, année
   - Consultation des PDF dans le viewer sécurisé

2. **Évaluer les mémoires**
   - Commenter avec un rôle identifié comme "Jury"
   - Liker les mémoires méritants

3. **Recevoir des notifications**
   - Informations sur les nouveaux mémoires publiés dans sa filière

---

### 👨‍💼 Administrateur

L'administrateur possède le tableau de bord le plus complet :

1. **Valider les inscriptions**
   - Voir toutes les demandes d'inscription en attente
   - **Valider** l'inscription → l'utilisateur reçoit une notification et peut se connecter
   - **Rejeter** l'inscription → l'utilisateur est notifié du rejet

2. **Gérer les utilisateurs**
   - Voir la liste complète de tous les utilisateurs
   - Consulter le rôle, la filière et le statut de chaque utilisateur
   - Les statistiques globales (nombre d'étudiants, encadreurs, jurys, mémoires)

3. **Superviser la plateforme**
   - Nombre de mémoires publiés
   - Nombre d'inscriptions en attente
   - Notifications sur les nouvelles inscriptions et dépôts de mémoires

---

## Sécurité

### Protection des PDF (Zero Download)

Le système empêche le téléchargement direct des fichiers PDF par plusieurs mécanismes :

1. **.htaccess** dans `uploads/` et `uploads/memoires/` : `Deny from all`
2. **Affichage via PHP** : `display_pdf.php?id=X` lit le fichier et l'envoie au navigateur avec les headers appropriés :
   - `Content-Disposition: inline` (pas de téléchargement)
   - `Cache-Control: no-store, no-cache` (pas de cache navigateur)
   - Vérification que le mémoire est bien validé avant affichage
3. **JavaScript** : Blocage du clic droit, de la sélection de texte, de l'impression (CTRL+P) et de la sauvegarde (CTRL+S)
4. **CSS Print** : `@media print { body { display: none !important; } }` empêche l'impression

### Authentification

- Mots de passe hachés avec `password_hash()` (bcrypt)
- Requêtes SQL préparées avec PDO (protection contre les injections SQL)
- Vérification du statut de validation à chaque connexion
- Sessions sécurisées

### Accès par rôle

Chaque page protégée vérifie le rôle de l'utilisateur :
- `requireLogin()` : Connexion obligatoire
- `requireRole('administrateur')` : Rôle spécifique requis
- Redirection automatique si accès non autorisé

---

## Structure du projet

```
MemoCore/
├── index.php                    # Page d'accueil (publique)
├── login.php                    # Page de connexion
├── register.php                 # Page d'inscription
├── logout.php                   # Déconnexion
├── memoires.php                 # Liste des mémoires + recherche avancée
├── memoire_detail.php           # Détail d'un mémoire + commentaires + likes
├── display_pdf.php              # Affichage sécurisé des PDF
├── dashboard_admin.php          # Tableau de bord administrateur
├── dashboard_etudiant.php       # Tableau de bord étudiant
├── dashboard_encadreur.php      # Tableau de bord encadreur
├── dashboard_jury.php           # Tableau de bord jury
├── install.php                  # Script d'installation automatique
├── .htaccess                    # Protection Apache
│
├── config/
│   └── database.php             # Configuration base de données + connexion PDO
│
├── app/
│   ├── helpers/
│   │   └── auth.php             # Fonctions d'authentification, notifications
│   ├── models/
│   │   ├── Utilisateur.php      # Modèle utilisateur
│   │   ├── Memoire.php          # Modèle mémoire
│   │   ├── Commentaire.php      # Modèle commentaire
│   │   └── Like.php             # Modèle like
│   ├── controllers/             # (Logique intégrée dans les vues pour PHP natif)
│   ├── views/                   # (Vues intégrées dans les fichiers racine)
│   └── assets/
│       ├── css/
│       │   └── style.css        # Feuille de style principale
│       ├── js/
│       │   └── main.js          # JavaScript principal (anti-téléchargement, AJAX)
│       └── images/
│
├── api/
│   ├── toggle_like.php          # API : Like/Unlike (AJAX)
│   ├── mark_notification.php    # API : Marquer notification lue
│   ├── mark_all_notifications.php # API : Marquer toutes notifications lues
│   └── get_encadreurs.php       # API : Encadreurs par filière
│
├── uploads/
│   ├── .htaccess                # Deny from all
│   └── memoires/
│       ├── .htaccess            # Deny from all
│       └── *.pdf                # Fichiers PDF des mémoires
│
├── sql/
│   └── memocore.sql             # Script SQL (structure + données de test)
│
├── generate_pdfs.py             # Script de génération des PDF de test
└── README.md                    # Ce fichier
```

---

## Filières et niveaux

### Niveaux académiques

| Niveau | Description |
|--------|-------------|
| Licence | Diplôme de premier cycle (Bac+3) |
| Master | Diplôme de deuxième cycle (Bac+5) |
| Doctorat | Diplôme de troisième cycle (Bac+8) |

### Filières

| Code | Nom complet | Domaine |
|------|-------------|---------|
| SIL | Systèmes d'Informatique et Logiciels | Informatique et développement logiciel |
| SI | Système Industriel | Ingénierie industrielle et optimisation |
| FCA | Finance Comptabilité et Audit | Sciences financières et contrôle de gestion |
| EGP | Énergie et Génie des Procédés | Génie énergétique et procédés industriels |
| ER | Énergie Renouvelable | Énergies vertes et développement durable |
| RIT | Réseaux Informatiques et Télécommunications | Réseaux, IoT et télécommunications |
| Marketing Digital | Marketing Digital | Stratégie numérique et communication web |
| Biotech | Biotechnologie | Sciences du vivant et applications biotechnologiques |
| Agro | Agronomie | Sciences agronomiques et développement rural |
| Froid et clim | Froid et Climatisation | Génie thermique et climatisation |
| Management | Management | Gestion des organisations et leadership |

---


## Licence

Ce projet est développé à des fins académiques et éducatives.

Tous ceciest le travail avec des test exemples pour le réeel Application