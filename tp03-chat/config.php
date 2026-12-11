<?php
declare(strict_types=1);

/**
 * TP 03 — CHAT
 * Application Configuration, PDO Connection & Helper Functions
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'tp03_chat');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Chat room settings
define('CHAT_MESSAGE_LIMIT', 20);
define('MAX_USERNAME_LENGTH', 30);
define('MAX_MESSAGE_LENGTH', 1000);

/**
 * Returns a shared PDO instance with strict error handling and native prepared statements.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}

/**
 * Generates or retrieves the current session CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token safely.
 */
function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fetches the last N messages using ORDER BY id DESC LIMIT :limit,
 * then reverses them so they appear in chronological order (oldest -> newest).
 */
function fetchRecentMessages(PDO $pdo, int $limit = CHAT_MESSAGE_LIMIT): array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, content, created_at
         FROM messages
         ORDER BY id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll();

    // Reverse to chronological order (oldest at top, newest at bottom)
    return array_reverse($rows);
}

/**
 * Escapes output safely against XSS.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Generates a deterministic Tailwind color badge class for a username.
 */
function getAvatarColor(string $username): string
{
    $palette = [
        'bg-indigo-600',
        'bg-emerald-600',
        'bg-amber-600',
        'bg-rose-600',
        'bg-cyan-600',
        'bg-violet-600',
        'bg-teal-600',
        'bg-fuchsia-600',
    ];
    $index = crc32(mb_strtolower($username)) % count($palette);
    return $palette[abs($index)];
}
