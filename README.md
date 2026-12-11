# Travaux Pratiques — Développement Web Dynamique (PHP 8+ & MySQL)

**Auteur :** Messoudi Zouhair  
**Technologies :** PHP 8+, MySQL / MariaDB, PDO, Sessions PHP (`$_SESSION`), Validation & Regex, HTML5, Tailwind CSS

Ce dépôt regroupe six ateliers pratiques réalisés en PHP natif et MySQL, mettant en œuvre la persistance des données, la validation rigoureuse des formulaires, l'authentification par sessions, le téléversement sécurisé de fichiers et les bonnes pratiques de sécurité côté serveur (protection XSS via `htmlspecialchars()`, requêtes préparées PDO, hachage `password_hash()` et jetons CSRF).

---

## Organisation des branches

Chaque atelier est isolé dans sa propre branche dédiée portant son nom :

| Atelier | Dossier | Branche Git | Description |
| :--- | :--- | :--- | :--- |
| **TP 01 — CRUD** | `tp01-crud/` | `tp1` | Gestion complète d'enregistrements (CRUD + recherche & tri) |
| **TP 02 — CAPTCHA** | `tp02-captcha/` | `tp2` | Système de vérification anti-robot via `$_SESSION` |
| **TP 03 — CHAT** | `tp03-chat/` | `tp3` | Mini-application de messagerie instantanée |
| **TP 04 — FORMULAIRE** | `tp04-formulaire/` | `tp4` | Formulaire d'inscription avec validation stricte & assainissement |
| **TP 05 — SESSION** | `tp05-session/` | `tp5` | Authentification sécurisée et espace membre privé |
| **TP 06 — UPLOAD** | `tp06-upload/` | `tp6` | Téléversement sécurisé et galerie de fichiers |

> **Note :** La branche `main` contient la documentation générale (`README.md`) ainsi que le fichier `.gitignore`. Pour consulter ou cloner un atelier précis, basculez sur la branche correspondante (ex. `git checkout tp1`).

---

## Présentation des ateliers

### 1. TP 01 — CRUD (`tp01-crud/` — Branche `tp1`)
- **Objectif :** Créer une interface web connectée à une base de données MySQL permettant de gérer des enregistrements via les 4 opérations fondamentales (`INSERT`, `SELECT`, `UPDATE`, `DELETE`).
- **Fonctionnalités :**
  - Formulaire d'ajout d'un nouvel élément avec validation côté serveur et retour de confirmation.
  - Tableau récapitulatif listant les données avec barre de recherche (`LIKE`) et tri dynamique.
  - Page d'édition pré-remplie (`edit.php`) pour mettre à jour un enregistrement.
  - Bouton de suppression sécurisé (`POST`) avec demande de confirmation préalable.
- **Notions PHP/SQL :** Connexion PDO (`ERRMODE_EXCEPTION`), requêtes préparées (`INSERT`, `SELECT`, `UPDATE`, `DELETE`).

### 2. TP 02 — CAPTCHA (`tp02-captcha/` — Branche `tp2`)
- **Objectif :** Développer un système de vérification anti-robot dans un formulaire afin de bloquer les soumissions automatisées.
- **Fonctionnalités :**
  - Génération aléatoire d'un code alphanumérique sans caractères ambigus rendu en SVG.
  - Bouton de rafraîchissement (`refresh_captcha.php`) permettant de régénérer un nouveau défi sans perdre les champs déjà saisis.
  - Vérification stricte sensible à la casse avant traitement du formulaire et invalidation immédiate après chaque tentative.
  - Affichage d'un message d'erreur et renouvellement automatique du code en cas d'échec.
- **Notions PHP :** Génération aléatoire (`random_int()`), stockage en `$_SESSION`, comparaison stricte avant traitement.

### 3. TP 03 — CHAT (`tp03-chat/` — Branche `tp3`)
- **Objectif :** Concevoir une mini-application de messagerie instantanée permettant à plusieurs utilisateurs d'échanger en direct.
- **Fonctionnalités :**
  - Choix et mémorisation d'un pseudonyme en session (`$_SESSION`) avant l'envoi de messages, avec option de changement.
  - Zone de saisie et publication instantanée via HTTP `POST` avec horodatage automatique.
  - Affichage chronologique des 20 derniers messages (`ORDER BY id DESC LIMIT 20` inversé en PHP).
  - Actualisation automatique (polling léger via `fetch_messages.php`) et manuelle du fil de discussion.
- **Notions PHP/SQL :** Méthode HTTP `POST`, persistance MySQL via PDO, horodatage et affichage de l'historique.

### 4. TP 04 — FORMULAIRE (`tp04-formulaire/` — Branche `tp4`)
- **Objectif :** Réaliser un formulaire complet d'inscription avec contrôle rigoureux et assainissement des entrées côté serveur.
- **Fonctionnalités :**
  - Vérification des champs obligatoires, du format d'e-mail (`FILTER_VALIDATE_EMAIL`) et de la robustesse du mot de passe.
  - Affichage ciblé des messages d'erreur directement sous chaque champ invalide.
  - Conservation des valeurs valides déjà saisies en cas d'erreur partielle (tout en vidant les mots de passe).
  - Affichage d'un récapitulatif sécurisé une fois l'envoi validé.
- **Notions PHP :** Expressions régulières (`preg_match`), filtres (`filter_var`, `filter_input`), protection XSS via `htmlspecialchars()`.

### 5. TP 05 — SESSION (`tp05-session/` — Branche `tp5`)
- **Objectif :** Mettre en place un système d'authentification complet permettant de sécuriser l'accès à un espace membre privé.
- **Fonctionnalités :**
  - Formulaire de connexion (`login.php`) vérifiant l'identifiant et le mot de passe haché (`password_verify()`).
  - Redirection automatique des visiteurs non connectés vers la page de login (`requireAuth()`).
  - Affichage personnalisé du profil, du rôle et des informations de session de l'utilisateur connecté (`dashboard.php`).
  - Bouton de déconnexion (`logout.php`) détruisant la session et nettoyant les variables et cookies.
- **Notions PHP :** Superglobale `$_SESSION`, `session_start()`, `session_regenerate_id()`, `session_unset()` et `session_destroy()`.

### 6. TP 06 — UPLOAD (`tp06-upload/` — Branche `tp6`)
- **Objectif :** Créer une interface permettant aux utilisateurs de téléverser et gérer des fichiers (images et documents) sur le serveur.
- **Fonctionnalités :**
  - Contrôle strict de l'extension, du type MIME réel (`finfo_file`) et de la taille maximale autorisée (5 Mo).
  - Renommage unique cryptographique (`bin2hex(random_bytes(16))`) pour éviter tout écrasement sur le serveur.
  - Galerie réactive affichant les fichiers importés avec aperçu miniature (images) ou lien de téléchargement (documents).
  - Gestion explicite des codes d'erreur d'envoi (`$_FILES['file']['error']`) et suppression sécurisée (`POST`) du fichier physique et de l'entrée MySQL.
- **Notions PHP/SQL :** Attribut `enctype="multipart/form-data"`, superglobale `$_FILES`, `move_uploaded_file()`, PDO.

---

## Installation et exécution locale

1. **Cloner le dépôt et basculer sur la branche souhaitée** (dans le dossier `htdocs` de XAMPP ou `www` de Laragon/Wamp) :

```bash
git clone [https://github.com/user105109/PHP_TPS_Messoudi_Zouhair.git](https://github.com/user105109/PHP_TPS_Messoudi_Zouhair.git)
cd PHP_TPS_Messoudi_Zouhair
git checkout tp1   # Remplacer par tp1, tp2, tp3, tp4, tp5 ou tp6
```

2. **Importer la base de données** (requis pour `tp1`, `tp3` et `tp6` ; optionnel pour `tp5` qui dispose aussi de comptes démo intégrés ; `tp2` et `tp4` n'utilisent pas de base de données) :

```bash
mysql -u root < tp01-crud/database.sql
```

> *(Adapter le chemin selon la branche active et vérifier les identifiants dans `config.php` ou `auth.php` si nécessaire).*

3. **Accéder à l'application** via votre serveur local (Apache & MySQL démarrés) :
  * `http://localhost/PHP_TPS_Messoudi_Zouhair/tp01-crud/` *(adapter le nom du dossier selon la branche)*