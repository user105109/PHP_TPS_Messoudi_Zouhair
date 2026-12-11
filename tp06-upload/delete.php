<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Enforce POST-only deletion
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate CSRF token
$csrfToken = $_POST['csrf_token'] ?? null;
if (!verifyCsrfToken($csrfToken)) {
    setFlash('error', 'Invalid security token. Please refresh the page and try again.');
    header('Location: index.php');
    exit;
}

// Validate file ID
$fileId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$fileId || $fileId <= 0) {
    setFlash('error', 'Invalid file identifier.');
    header('Location: index.php');
    exit;
}

try {
    $pdo = getPDO();

    // Fetch record first so we know which physical file to delete
    $stmt = $pdo->prepare('SELECT id, original_name, stored_name FROM uploaded_files WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $fileId]);
    $file = $stmt->fetch();

    if (!$file) {
        setFlash('error', 'The requested file does not exist or has already been deleted.');
        header('Location: index.php');
        exit;
    }

    // Delete database record first within a transaction
    $pdo->beginTransaction();

    $deleteStmt = $pdo->prepare('DELETE FROM uploaded_files WHERE id = :id');
    $deleteStmt->execute([':id' => $fileId]);

    // Remove physical file safely using basename() to prevent path traversal
    $safeStoredName = basename($file['stored_name']);
    $physicalPath = UPLOAD_DIR . $safeStoredName;

    if (is_file($physicalPath)) {
        if (!unlink($physicalPath)) {
            $pdo->rollBack();
            setFlash('error', 'Could not delete the physical file from disk. Operation aborted.');
            header('Location: index.php');
            exit;
        }
    }

    $pdo->commit();
    setFlash('success', sprintf('File "%s" was permanently deleted.', $file['original_name']));
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', 'Database error while deleting file: ' . $e->getMessage());
}

header('Location: index.php');
exit;
