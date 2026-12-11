<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Enforce POST-only deletion (never allow destructive GET links)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verify CSRF token
$csrfToken = $_POST['csrf_token'] ?? null;
if (!verifyCsrfToken($csrfToken)) {
    setFlash('error', 'Invalid CSRF security token. Deletion aborted.');
    header('Location: index.php');
    exit;
}

// Validate product ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid product identifier.');
    header('Location: index.php');
    exit;
}

try {
    $pdo = getPDO();

    // Verify record exists before deleting so we can display its name in feedback
    $checkStmt = $pdo->prepare('SELECT name FROM products WHERE id = :id LIMIT 1');
    $checkStmt->execute([':id' => $id]);
    $product = $checkStmt->fetch();

    if (!$product) {
        setFlash('error', 'Product not found or already deleted.');
        header('Location: index.php');
        exit;
    }

    $deleteStmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $deleteStmt->execute([':id' => $id]);

    setFlash('success', sprintf('Product "%s" (#%d) was permanently deleted.', $product['name'], $id));
} catch (Throwable $e) {
    setFlash('error', 'Database error while deleting record: ' . $e->getMessage());
}

header('Location: index.php');
exit;
