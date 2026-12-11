# Travaux Pratiques — Développement Web Dynamique (PHP 8+ & MySQL)

**Auteur :** Messoudi Zouhair  
**Technologies :** PHP 8+, MySQL / MariaDB, PDO, Sessions PHP (`$_SESSION`), HTML5, Tailwind CSS

Ce dépôt regroupe quatre ateliers pratiques réalisés en PHP natif et MySQL, mettant en œuvre la persistance des données, la gestion des sessions, le téléversement sécurisé de fichiers et les bonnes pratiques de sécurité côté serveur (protection XSS via `htmlspecialchars()`, requêtes préparées PDO et jetons CSRF).

---

## Organisation des branches

Chaque atelier est isolé dans sa propre branche dédiée portant son nom :

| Atelier | Dossier | Branche Git | Description |
| :--- | :--- | :--- | :--- |
| **TP 01 — CRUD** | `tp01-crud/` | `tp1` | Gestion complète d'enregistrements (CRUD + recherche & tri)[cite: 1] |
| **TP 02 — CAPTCHA** | `tp02-captcha/` | `tp2` | Système de vérification anti-robot via `$_SESSION`[cite: 1] |
| **TP 03 — CHAT** | `tp03-chat/` | `tp3` | Mini-application de messagerie instantanée[cite: 2] |
| **TP 06 — UPLOAD** | `tp06-upload/` | `tp6` | Téléversement sécurisé et galerie de fichiers[cite: 3] |

> **Note :** La branche `main` contient la documentation générale (`README.md`) ainsi que le fichier `.gitignore`. Pour consulter ou cloner un atelier précis, basculez sur la branche correspondante (ex. `git checkout tp1`).

---

## Présentation des ateliers

### 1. TP 01 — CRUD (`tp01-crud/` — Branche `tp1`)
* **Objectif :** Créer une interface web connectée à une base de données MySQL permettant de gérer des enregistrements via les 4 opérations fondamentales (`INSERT`, `SELECT`, `UPDATE`, `DELETE`)[cite: 1].
* **Fonctionnalités :**
  * Formulaire d'ajout d'un nouvel élément avec validation côté serveur et retour de confirmation[cite: 1, 12].
  * Tableau récapitulatif listant les données avec barre de recherche (`LIKE`) et tri dynamique[cite: 1, 12].
  * Page d'édition pré-remplie (`edit.php`) pour mettre à jour un enregistrement[cite: 1, 12].
  * Bouton de suppression sécurisé (`POST`) avec demande de confirmation préalable[cite: 1, 12].
* **Notions PHP/SQL :** Connexion PDO (`ERRMODE_EXCEPTION`), requêtes préparées (`INSERT`, `SELECT`, `UPDATE`, `DELETE`)[cite: 1, 12].

### 2. TP 02 — CAPTCHA (`tp02-captcha/` — Branche `tp2`)
* **Objectif :** Développer un système de vérification anti-robot dans un formulaire afin de bloquer les soumissions automatisées[cite: 1].
* **Fonctionnalités :**
  * Génération aléatoire d'un code alphanumérique sans caractères ambigus rendu en SVG[cite: 1, 16].
  * Bouton de rafraîchissement (`refresh_captcha.php`) permettant de régénérer un nouveau défi sans perdre les champs déjà saisis[cite: 1, 16].
  * Vérification stricte sensible à la casse avant traitement du formulaire et invalidation immédiate après chaque tentative[cite: 1, 16].
  * Affichage d'un message d'erreur et renouvellement automatique du code en cas d'échec[cite: 1, 16].
* **Notions PHP :** Génération aléatoire (`random_int()`), stockage en `$_SESSION`, comparaison stricte avant traitement[cite: 1, 16].

### 3. TP 03 — CHAT (`tp03-chat/` — Branche `tp3`)
* **Objectif :** Concevoir une mini-application de messagerie instantanée permettant à plusieurs utilisateurs d'échanger en direct[cite: 2].
* **Fonctionnalités :**
  * Choix et mémorisation d'un pseudonyme en session (`$_SESSION`) avant l'envoi de messages, avec option de changement[cite: 2, 8].
  * Zone de saisie et publication instantanée via HTTP `POST` avec horodatage automatique[cite: 2, 8].
  * Affichage chronologique des 20 derniers messages (`ORDER BY id DESC LIMIT 20` inversé en PHP)[cite: 2, 8].
  * Actualisation automatique (polling léger via `fetch_messages.php`) et manuelle du fil de discussion[cite: 2, 8].
* **Notions PHP/SQL :** Méthode HTTP `POST`, persistance MySQL via PDO, horodatage et affichage de l'historique[cite: 2, 8].

### 4. TP 06 — UPLOAD (`tp06-upload/` — Branche `tp6`)
* **Objectif :** Créer une interface permettant aux utilisateurs de téléverser et gérer des fichiers (images et documents) sur le serveur[cite: 3].
* **Fonctionnalités :**
  * Contrôle strict de l'extension, du type MIME réel (`finfo_file`) et de la taille maximale autorisée (5 Mo)[cite: 3, 4].
  * Renommage unique cryptographique (`bin2hex(random_bytes(16))`) pour éviter tout écrasement sur le serveur[cite: 3, 4].
  * Galerie réactive affichant les fichiers importés avec aperçu miniature (images) ou lien de téléchargement (documents)[cite: 3, 4].
  * Gestion explicite des codes d'erreur d'envoi (`$_FILES['file']['error']`) et suppression sécurisée (`POST`) du fichier physique et de l'entrée MySQL[cite: 3, 4].
* **Notions PHP/SQL :** Attribut `enctype="multipart/form-data"`, superglobale `$_FILES`, `move_uploaded_file()`, PDO[cite: 3, 4].

---

## Installation et exécution locale

1. **Cloner le dépôt et basculer sur la branche souhaitée :**
   ```bash
   git clone [https://github.com/user105109/PHP_TPS_Messoudi_Zouhair.git](https://github.com/user105109/PHP_TPS_Messoudi_Zouhair.git)
   cd PHP_TPS_Messoudi_Zouhair
   git checkout tp1   # Remplacer par tp1, tp2, tp3 ou tp6
   Placer le dossier dans le répertoire racine de votre serveur web (ex. C:\xampp\htdocs\).

2. **Importer la base de données** (requis uniquement pour `tp1`, `tp3` et `tp6` — `tp2` utilise uniquement `$_SESSION`) :

```bash
mysql -u root < tp01-crud/database.sql
```

> *(Adapter le chemin selon la branche active et vérifier les identifiants dans `config.php` si nécessaire).*

3. **Accéder à l'application** via votre serveur local (Apache & MySQL démarrés) :
  * `http://localhost/PHP_TPS_Messoudi_Zouhair/tp01-crud/` *(adapter le nom du dossier selon la branche)*