# TP 04 — FORMULAIRE (PHP 8+ Validation & Assainissement)

Application web PHP 8+ mettant en œuvre un formulaire complet d'inscription avec contrôle rigoureux côté serveur, conservation des valeurs valides en cas d'erreur partielle, et affichage d'un récapitulatif sécurisé protégé contre les failles XSS.

## Structure du projet

```text
tp04-formulaire/
├── index.php      # Formulaire HTML5 (novalidate), affichage ciblé des erreurs & récapitulatif sécurisé
├── validator.php  # Logique de validation serveur (filter_input, filter_var, preg_match) & sécurité XSS/CSRF
└── README.md      # Documentation et guide de test
```

## Installation et lancement

1. Placer le dossier `tp04-formulaire/` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** depuis le panneau de contrôle XAMPP (aucune base de données n'est requise pour cet atelier).
3. Ouvrir `http://localhost/tp04-formulaire/` dans votre navigateur.

## Notions techniques mises en œuvre

- **Extraction sécurisée des entrées :** `filter_input(INPUT_POST, ...)` pour récupérer chaque champ proprement.
- **Validation par filtres natifs :** `filter_var($email, FILTER_VALIDATE_EMAIL)`, `filter_var($age, FILTER_VALIDATE_INT)` avec bornes `min_range`/`max_range`, et `filter_var($website, FILTER_VALIDATE_URL)`.
- **Expressions régulières (`preg_match`) :**
  - Nom complet Unicode : `/^[\p{L}\s'-]{3,60}$/u`
  - Pseudo alphanumérique : `/^[a-zA-Z0-9_]{4,20}$/`
  - Robustesse du mot de passe (min. 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial) : `/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).{8,72}$/`
- **Conservation des valeurs valides & protection XSS :** Réinjection sécurisée des saisies valides via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` tout en vidant systématiquement les champs de mot de passe.
