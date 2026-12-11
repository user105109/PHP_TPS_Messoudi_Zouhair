# TP 05 — SESSION (Authentification & Espace Membre PHP 8+)

Système complet d'authentification sécurisée en PHP 8+ protégeant l'accès à un espace membre privé via les sessions PHP (`session_start()`, `$_SESSION`, `session_unset()`, `session_destroy()`) et le hachage de mots de passe (`password_verify()`).

## Structure du projet

```text
tp05-session/
├── auth.php       # Démarrage de session, garde d'authentification (requireAuth), PDO & comptes démo
├── dashboard.php  # Espace membre privé protégé affichant le profil et l'état de la session
├── database.sql   # Schéma MySQL optionnel (`users`) avec mots de passe hachés BCRYPT
├── index.php      # Point d'entrée redirigeant automatiquement vers dashboard.php ou login.php
├── login.php      # Formulaire de connexion vérifiant l'identifiant et le mot de passe haché
├── logout.php     # Déconnexion nettoyant $_SESSION, le cookie de session et détruisant la session
└── README.md      # Guide d'installation et identifiants de test
```

## Installation et lancement

1. **Placer le dossier** `tp05-session/` dans `C:\xampp\htdocs\`.
2. **Démarrer Apache** (et MySQL si vous souhaitez utiliser la base `tp05_session`).
3. *(Optionnel)* **Importer `database.sql`** dans MySQL (`mysql -u root < tp05-session/database.sql`) et vérifier `auth.php` (`DB_PORT`, `DB_PASS`). Si MySQL n'est pas importé, l'application bascule automatiquement sur les comptes de démonstration intégrés hachés avec `password_hash()`.
4. **Ouvrir** `http://localhost/tp05-session/` dans votre navigateur.

## Identifiants de démonstration

| Identifiant | E-mail | Mot de passe | Rôle |
| :--- | :--- | :--- | :--- |
| `zouhair` | `zouhair@example.ma` | `Admin@2026` | Administrateur |
| `etudiant` | `etudiant@example.ma` | `Admin@2026` | Membre Vérifié |

## Scénarios de test

1. **Protection des pages privées :** Accédez directement à `http://localhost/tp05-session/dashboard.php` sans être connecté &rarr; redirection automatique vers `login.php` avec message d'alerte.
2. **Connexion sécurisée :** Connectez-vous avec `zouhair` / `Admin@2026` &rarr; régénération de l'ID de session (`session_regenerate_id(true)`) et affichage personnalisé du profil dans `dashboard.php`.
3. **Déconnexion complète :** Cliquez sur **Déconnexion** (`logout.php`) &rarr; exécution de `session_unset()`, suppression du cookie de session et `session_destroy()`.
