<?php
declare(strict_types=1);

/**
 * TP 05 — SESSION
 * Authentication Helpers, Session Guard, PDO Connection & Demo Fallback
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// MySQL configuration (used when database.sql is imported; falls back cleanly to built-in demo users if DB is absent)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'tp05_session');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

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

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function tryGetPDO(): ?PDO
{
    static $attempted = false;
    static $pdo = null;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (Throwable) {
        $pdo = null;
    }

    return $pdo;
}

function findUserByIdentifier(string $identifier): ?array
{
    $pdo = tryGetPDO();

    if ($pdo !== null) {
        $stmt = $pdo->prepare(
            'SELECT id, username, full_name, email, role, password_hash
             FROM users
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $stmt->execute([
            ':username' => $identifier,
            ':email'    => $identifier,
        ]);
        $user = $stmt->fetch();
        if ($user !== false) {
            $user['auth_source'] = 'MySQL (PDO)';
            return $user;
        }
    }

    static $demoUsers = null;
    if ($demoUsers === null) {
        $defaultHash = password_hash('Admin@2026', PASSWORD_BCRYPT);
        $demoUsers = [
            [
                'id'            => 1,
                'username'      => 'zouhair',
                'full_name'     => 'Messoudi Zouhair',
                'email'         => 'zouhair@example.ma',
                'role'          => 'Administrateur',
                'password_hash' => $defaultHash,
                'auth_source'   => 'Comptes Démo PHP (Session)',
            ],
            [
                'id'            => 2,
                'username'      => 'etudiant',
                'full_name'     => 'Étudiant ENSA Safi',
                'email'         => 'etudiant@example.ma',
                'role'          => 'Membre Vérifié',
                'password_hash' => $defaultHash,
                'auth_source'   => 'Comptes Démo PHP (Session)',
            ],
        ];
    }

    $needle = mb_strtolower($identifier);
    foreach ($demoUsers as $demoUser) {
        if (mb_strtolower($demoUser['username']) === $needle || mb_strtolower($demoUser['email']) === $needle) {
            return $demoUser;
        }
    }

    return null;
}

function isAuthenticated(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function requireAuth(): array
{
    if (!isAuthenticated()) {
        setFlash('error', 'Accès refusé : veuillez vous connecter pour accéder à l'espace membre.');
        header('Location: login.php');
        exit;
    }

    return $_SESSION['user'];
}
