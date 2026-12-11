<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$dbError = null;
$files = [];

// Handle file upload POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verifyCsrfToken($csrfToken)) {
        setFlash('error', 'Invalid CSRF security token. Please reload the page and try again.');
        header('Location: index.php');
        exit;
    }

    // 1. Check if $_FILES['file'] is present (can be empty if post_max_size is exceeded)
    if (!isset($_FILES['file'])) {
        setFlash('error', 'Upload failed: No file payload received (the file may exceed server post_max_size).');
        header('Location: index.php');
        exit;
    }

    $uploadedFile = $_FILES['file'];
    $errorCode = (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);

    // 2. Explicit check of PHP $_FILES['file']['error']
    if ($errorCode !== UPLOAD_ERR_OK) {
        setFlash('error', getUploadErrorMessage($errorCode));
        header('Location: index.php');
        exit;
    }

    // Verify genuine HTTP POST upload
    if (!is_uploaded_file($uploadedFile['tmp_name'])) {
        setFlash('error', 'Security check failed: Invalid upload source.');
        header('Location: index.php');
        exit;
    }

    // 3. Server-side file size validation (max 5 MB)
    $fileSize = (int) $uploadedFile['size'];
    if ($fileSize <= 0) {
        setFlash('error', 'The uploaded file is empty (0 bytes).');
        header('Location: index.php');
        exit;
    }

    if ($fileSize > MAX_FILE_SIZE) {
        setFlash('error', sprintf(
            'File size (%s) exceeds the maximum allowed limit of %s.',
            formatBytes($fileSize),
            formatBytes(MAX_FILE_SIZE)
        ));
        header('Location: index.php');
        exit;
    }

    // 4. Extension whitelist validation
    $rawOriginalName = basename((string) $uploadedFile['name']);
    $extension = strtolower(pathinfo($rawOriginalName, PATHINFO_EXTENSION));

    if ($extension === '' || !array_key_exists($extension, ALLOWED_FILE_TYPES)) {
        setFlash('error', 'Invalid file extension. Allowed formats: JPG, PNG, WEBP, PDF, DOCX, TXT.');
        header('Location: index.php');
        exit;
    }

    // 5. Real MIME type inspection using finfo_file()
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($uploadedFile['tmp_name']);

    if ($detectedMime === false || !in_array($detectedMime, ALLOWED_FILE_TYPES[$extension], true)) {
        setFlash('error', sprintf(
            'File content mismatch: Detected MIME type (%s) is not permitted for .%s files.',
            $detectedMime ?: 'unknown',
            $extension
        ));
        header('Location: index.php');
        exit;
    }

    // 6. Auto-create uploads/ directory if missing
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        setFlash('error', 'Server error: Unable to create the uploads directory.');
        header('Location: index.php');
        exit;
    }

    // 7. Generate cryptographically unique filename preserving safe whitelisted extension
    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
    $destinationPath = UPLOAD_DIR . $storedName;

    if (!move_uploaded_file($uploadedFile['tmp_name'], $destinationPath)) {
        setFlash('error', 'Server error: Failed to move the uploaded file to storage.');
        header('Location: index.php');
        exit;
    }

    // 8. Persist file metadata into MySQL via PDO prepared statement
    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare(
            'INSERT INTO uploaded_files (original_name, stored_name, mime_type, file_size)
             VALUES (:original_name, :stored_name, :mime_type, :file_size)'
        );
        $stmt->execute([
            ':original_name' => mb_substr($rawOriginalName, 0, 255),
            ':stored_name'   => $storedName,
            ':mime_type'     => $detectedMime,
            ':file_size'     => $fileSize,
        ]);

        setFlash('success', sprintf('"%s" was uploaded and verified successfully.', $rawOriginalName));
    } catch (Throwable $e) {
        // Clean up orphan physical file if DB insert fails
        if (is_file($destinationPath)) {
            unlink($destinationPath);
        }
        setFlash('error', 'Database error while saving file metadata: ' . $e->getMessage());
    }

    // Post/Redirect/Get pattern to prevent duplicate form resubmission
    header('Location: index.php');
    exit;
}

// Fetch all uploaded files for the gallery
try {
    $pdo = getPDO();
    $stmt = $pdo->query(
        'SELECT id, original_name, stored_name, mime_type, file_size, uploaded_at
         FROM uploaded_files
         ORDER BY uploaded_at DESC, id DESC'
    );
    $files = $stmt->fetchAll();
} catch (Throwable $e) {
    $dbError = 'Database connection failed: ' . $e->getMessage();
}

$flash = getFlash();
$csrfToken = getCsrfToken();

/**
 * Helper to return badge styling & label based on MIME/extension.
 */
function getDocBadge(string $filename): array
{
    $ext = strtoupper(pathinfo($filename, PATHINFO_EXTENSION));
    return match ($ext) {
        'PDF'  => ['label' => 'PDF',  'bg' => 'bg-red-100 text-red-700 border-red-200'],
        'DOCX' => ['label' => 'DOCX', 'bg' => 'bg-blue-100 text-blue-700 border-blue-200'],
        'TXT'  => ['label' => 'TXT',  'bg' => 'bg-slate-200 text-slate-700 border-slate-300'],
        default => ['label' => $ext ?: 'FILE', 'bg' => 'bg-indigo-100 text-indigo-700 border-indigo-200'],
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP 06 — UPLOAD | Secure File Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">TP 06 — UPLOAD</h1>
                    <p class="text-xs text-slate-500">PHP 8+ &amp; MySQL Secure File Upload &amp; Gallery</p>
                </div>
            </div>
            <div class="text-xs text-slate-500 bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 self-start sm:self-auto">
                Max size: <strong class="text-slate-700">5 MB</strong> &bull; Allowed: <strong class="text-slate-700">JPG, PNG, WEBP, PDF, DOCX, TXT</strong>
            </div>
        </div>
    </header>

    <main class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 space-y-8">

        <!-- Flash Notification -->
        <?php if ($flash !== null): ?>
            <?php $isSuccess = $flash['type'] === 'success'; ?>
            <div role="alert" class="rounded-xl border p-4 flex items-start gap-3 shadow-sm <?= $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
                <?php if ($isSuccess): ?>
                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                <?php else: ?>
                    <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                <?php endif; ?>
                <div class="text-sm font-medium"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        <?php endif; ?>

        <!-- Database Connection Warning -->
        <?php if ($dbError !== null): ?>
            <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900 text-sm">
                <strong class="font-semibold">Database Notice:</strong> <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>.
                Please import <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">database.sql</code> and verify <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">config.php</code>.
            </div>
        <?php endif; ?>

        <!-- Upload Form Card -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Upload a New File</h2>
            <p class="text-sm text-slate-500 mb-6">Files undergo extension whitelisting, real MIME-type inspection (<code class="text-xs bg-slate-100 px-1.5 py-0.5 rounded">finfo_file</code>), and cryptographic renaming.</p>

            <form action="index.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <!-- Client hint (server still enforces MAX_FILE_SIZE strictly) -->
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_FILE_SIZE ?>">

                <label for="file-input" id="dropzone" class="flex flex-col items-center justify-center w-full border-2 border-dashed border-slate-300 hover:border-indigo-500 rounded-xl p-8 cursor-pointer bg-slate-50/70 hover:bg-indigo-50/30 transition-colors">
                    <svg class="w-10 h-10 text-indigo-500 mb-3" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                    <span class="text-sm font-medium text-slate-700">Click to select a file or drag and drop</span>
                    <span class="text-xs text-slate-500 mt-1">JPG, PNG, WEBP, PDF, DOCX, TXT (Max 5 MB)</span>
                    <span id="selected-filename" class="mt-3 text-xs font-semibold text-indigo-600 hidden"></span>
                    <input id="file-input" name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.docx,.txt" class="sr-only" required>
                </label>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-5 py-2.5 rounded-xl shadow-sm transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        Upload File
                    </button>
                </div>
            </form>
        </section>

        <!-- Uploaded Files Gallery -->
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">
                    Uploaded Files
                    <span class="ml-2 text-xs font-medium bg-slate-200 text-slate-700 px-2.5 py-0.5 rounded-full"><?= count($files) ?></span>
                </h2>
            </div>

            <?php if (empty($files)): ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-slate-700">No files uploaded yet</p>
                    <p class="text-xs text-slate-500 mt-1">Use the form above to upload your first image or document.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($files as $file): ?>
                        <?php
                            $safeOriginal = htmlspecialchars($file['original_name'], ENT_QUOTES, 'UTF-8');
                            $safeStored   = rawurlencode($file['stored_name']);
                            $fileUrl      = UPLOAD_WEB_PATH . $safeStored;
                            $isImage      = in_array($file['mime_type'], IMAGE_MIME_TYPES, true);
                            $badge        = getDocBadge($file['original_name']);
                            $formattedDate = date('M d, Y H:i', strtotime($file['uploaded_at']));
                        ?>
                        <article class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition-shadow">
                            <!-- Preview Area -->
                            <div class="h-44 bg-slate-100 border-b border-slate-200 relative flex items-center justify-center overflow-hidden">
                                <?php if ($isImage): ?>
                                    <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="w-full h-full block group">
                                        <img src="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= $safeOriginal ?>"
                                             loading="lazy"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    </a>
                                <?php else: ?>
                                    <div class="flex flex-col items-center justify-center p-4 text-center">
                                        <svg class="w-12 h-12 text-slate-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded border <?= $badge['bg'] ?>">
                                            <?= htmlspecialchars($badge['label'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- File Details -->
                            <div class="p-4 flex-1 flex flex-col justify-between space-y-4">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900 truncate" title="<?= $safeOriginal ?>">
                                        <?= $safeOriginal ?>
                                    </h3>
                                    <div class="mt-1.5 flex items-center justify-between text-xs text-slate-500">
                                        <span><?= htmlspecialchars(formatBytes((int) $file['file_size']), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span><?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="mt-1 text-[11px] font-mono text-slate-400 truncate" title="<?= htmlspecialchars($file['mime_type'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($file['mime_type'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>

                                <!-- Actions -->
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                       download="<?= $safeOriginal ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        <?= $isImage ? 'View / Download' : 'Download' ?>
                                    </a>

                                    <form action="delete.php" method="POST" onsubmit="return confirm('Permanently delete this file from the server and database?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                                        <button type="submit" class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-lg transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-400">
            TP 06 — UPLOAD &bull; Built with Vanilla PHP 8+, PDO &amp; MySQL
        </div>
    </footer>

    <script>
        const fileInput = document.getElementById('file-input');
        const selectedLabel = document.getElementById('selected-filename');
        const dropzone = document.getElementById('dropzone');

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                selectedLabel.textContent = 'Selected: ' + fileInput.files[0].name;
                selectedLabel.classList.remove('hidden');
            } else {
                selectedLabel.classList.add('hidden');
            }
        });

        ['dragover', 'dragenter'].forEach(evt => {
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                dropzone.classList.add('border-indigo-500', 'bg-indigo-50/40');
            });
        });

        ['dragleave', 'drop'].forEach(evt => {
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                dropzone.classList.remove('border-indigo-500', 'bg-indigo-50/40');
            });
        });

        dropzone.addEventListener('drop', e => {
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>
