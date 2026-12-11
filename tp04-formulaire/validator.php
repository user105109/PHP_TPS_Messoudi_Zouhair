<?php
declare(strict_types=1);

/**
 * TP 04 — FORMULAIRE
 * Server-Side Input Sanitization, Regex & Filter Validation Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ALLOWED_ROLES = [
    'student'   => 'Étudiant / Stagiaire',
    'developer' => 'Développeur Web',
    'engineer'  => 'Ingénieur Logiciel',
    'other'     => 'Autre profil',
];

const ALLOWED_SKILLS = [
    'php'        => 'PHP 8+',
    'mysql'      => 'MySQL / PDO',
    'javascript' => 'JavaScript / TypeScript',
    'git'        => 'Git & GitHub',
];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function validateRegistrationForm(): array
{
    $errors = [];

    $rawFullName = (string) (filter_input(INPUT_POST, 'full_name', FILTER_UNSAFE_RAW) ?? '');
    $rawUsername = (string) (filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW) ?? '');
    $rawEmail    = (string) (filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW) ?? '');
    $rawPhone    = (string) (filter_input(INPUT_POST, 'phone', FILTER_UNSAFE_RAW) ?? '');
    $rawAge      = (string) (filter_input(INPUT_POST, 'age', FILTER_UNSAFE_RAW) ?? '');
    $rawRole     = (string) (filter_input(INPUT_POST, 'role', FILTER_UNSAFE_RAW) ?? '');
    $rawWebsite  = (string) (filter_input(INPUT_POST, 'website', FILTER_UNSAFE_RAW) ?? '');
    $rawBio      = (string) (filter_input(INPUT_POST, 'bio', FILTER_UNSAFE_RAW) ?? '');
    $rawPassword = (string) (filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW) ?? '');
    $rawConfirm  = (string) (filter_input(INPUT_POST, 'password_confirm', FILTER_UNSAFE_RAW) ?? '');
    $rawTerms    = filter_input(INPUT_POST, 'terms', FILTER_UNSAFE_RAW);

    $rawSkills = filter_input(INPUT_POST, 'skills', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY);
    if (!is_array($rawSkills)) {
        $rawSkills = [];
    }

    $fullName = trim($rawFullName);
    $username = trim($rawUsername);
    $email    = trim($rawEmail);
    $phone    = trim($rawPhone);
    $ageStr   = trim($rawAge);
    $role     = trim($rawRole);
    $website  = trim($rawWebsite);
    $bio      = trim($rawBio);
    $terms    = ($rawTerms === '1');

    $values = [
        'full_name' => $fullName,
        'username'  => $username,
        'email'     => $email,
        'phone'     => $phone,
        'age'       => $ageStr,
        'role'      => $role,
        'website'   => $website,
        'bio'       => $bio,
        'skills'    => array_values(array_intersect($rawSkills, array_keys(ALLOWED_SKILLS))),
        'terms'     => $terms,
    ];

    if ($fullName === '') {
        $errors['full_name'] = 'Le nom complet est obligatoire.';
    } elseif (!preg_match('/^[\p{L}\s'-]{3,60}$/u', $fullName)) {
        $errors['full_name'] = 'Le nom complet doit contenir entre 3 et 60 lettres (espaces, tirets et apostrophes autorisés).';
    }

    if ($username === '') {
        $errors['username'] = 'Le nom d'utilisateur est obligatoire.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        $errors['username'] = 'Le pseudo doit contenir 4 à 20 caractères alphanumériques ou underscores (_).';
    }

    $sanitizedEmail = filter_var($email, FILTER_SANITIZE_EMAIL);
    if ($email === '') {
        $errors['email'] = 'L'adresse e-mail est obligatoire.';
    } elseif (filter_var($sanitizedEmail, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Veuillez saisir une adresse e-mail valide (ex. nom@domaine.com).';
    }

    if ($phone !== '' && !preg_match('/^\+?[0-9\s\-().]{8,20}$/', $phone)) {
        $errors['phone'] = 'Format de téléphone invalide (ex. +212 6 12 34 56 78).';
    }

    $validatedAge = filter_var($ageStr, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 16, 'max_range' => 120],
    ]);
    if ($ageStr === '') {
        $errors['age'] = 'L'âge est obligatoire.';
    } elseif ($validatedAge === false) {
        $errors['age'] = 'L'âge doit être un nombre entier compris entre 16 et 120 ans.';
    }

    if ($role === '' || !array_key_exists($role, ALLOWED_ROLES)) {
        $errors['role'] = 'Veuillez sélectionner un profil valide.';
    }

    if ($website !== '' && filter_var($website, FILTER_VALIDATE_URL) === false) {
        $errors['website'] = 'L'URL doit être valide et inclure le protocole (ex. https://github.com/profil).';
    }

    if ($rawPassword === '') {
        $errors['password'] = 'Le mot de passe est obligatoire.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).{8,72}$/', $rawPassword)) {
        $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères, dont 1 majuscule, 1 minuscule, 1 chiffre et 1 caractère spécial.';
    }

    if ($rawConfirm === '') {
        $errors['password_confirm'] = 'Veuillez confirmer votre mot de passe.';
    } elseif (!hash_equals($rawPassword, $rawConfirm)) {
        $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (mb_strlen($bio) > 500) {
        $errors['bio'] = 'La présentation ne doit pas dépasser 500 caractères.';
    }

    if (!$terms) {
        $errors['terms'] = 'Vous devez accepter les conditions d'utilisation pour valider l'inscription.';
    }

    $sanitized = [
        'full_name'     => $fullName,
        'username'      => $username,
        'email'         => (string) $sanitizedEmail,
        'phone'         => $phone !== '' ? $phone : 'Non renseigné',
        'age'           => $validatedAge !== false ? (int) $validatedAge : null,
        'role_label'    => ALLOWED_ROLES[$role] ?? '',
        'website'       => $website !== '' ? $website : 'Non renseigné',
        'skills_labels' => array_map(
            static fn(string $key): string => ALLOWED_SKILLS[$key],
            $values['skills']
        ),
        'bio'           => $bio !== '' ? $bio : 'Aucune biographie renseignée.',
        'password_hash' => $rawPassword !== '' ? password_hash($rawPassword, PASSWORD_DEFAULT) : '',
        'submitted_at'  => date('d/m/Y à H:i:s'),
    ];

    return [
        'errors'    => $errors,
        'values'    => $values,
        'sanitized' => $sanitized,
    ];
}
