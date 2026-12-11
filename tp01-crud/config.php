<?php
declare(strict_types=1);

/**
 * TP 01 — CRUD
 * Application Configuration, PDO Connection & Security Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection settings
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'tp01_crud');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Allowed categories whitelist for clean validation
const PRODUCT_CATEGORIES = [
    'Computers',
    'Monitors',
    'Accessories',
    'Audio',
    'Storage',
    'Networking',
];

/**
 * Returns a shared PDO instance with PDO::ERRMODE_EXCEPTION and native prepared statements.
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
 * Generates or retrieves the session CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates a submitted CSRF token using timing-safe comparison.
 */
function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sets a one-time flash message in $_SESSION.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the one-time flash message.
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Escapes HTML output safely against XSS attacks.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Validates product input fields for Create and Update operations.
 *
 * @return array{errors: array<string, string>, data: array{name: string, category: string, price: float, stock: int}}
 */
function validateProductInput(array $input): array
{
    $errors = [];

    $name = trim((string) ($input['name'] ?? ''));
    $category = trim((string) ($input['category'] ?? ''));
    $rawPrice = trim((string) ($input['price'] ?? ''));
    $rawStock = trim((string) ($input['stock'] ?? '0'));

    if ($name === '') {
        $errors['name'] = 'Product name is required.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors['name'] = 'Product name must be between 2 and 120 characters.';
    }

    if ($category === '') {
        $errors['category'] = 'Please select or enter a category.';
    } elseif (mb_strlen($category) > 60) {
        $errors['category'] = 'Category cannot exceed 60 characters.';
    }

    $price = filter_var($rawPrice, FILTER_VALIDATE_FLOAT);
    if ($rawPrice === '' || $price === false || $price < 0 || $price > 9999999.99) {
        $errors['price'] = 'Please enter a valid non-negative price (e.g., 49.99).';
    }

    $stock = filter_var($rawStock, FILTER_VALIDATE_INT);
    if ($rawStock === '' || $stock === false || $stock < 0 || $stock > 1000000) {
        $errors['stock'] = 'Stock quantity must be a whole number >= 0.';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'name'     => $name,
            'category' => $category,
            'price'    => $price !== false ? round((float) $price, 2) : 0.0,
            'stock'    => $stock !== false ? (int) $stock : 0,
        ],
    ];
}
