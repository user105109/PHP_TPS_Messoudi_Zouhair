<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Validate record ID from query string (GET) or form payload (POST)
$id = filter_input(
    $_SERVER['REQUEST_METHOD'] === 'POST' ? INPUT_POST : INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    setFlash('error', 'Invalid or missing product ID.');
    header('Location: index.php');
    exit;
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT id, name, category, price, stock, created_at FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        setFlash('error', 'The requested product does not exist.');
        header('Location: index.php');
        exit;
    }
} catch (Throwable $e) {
    setFlash('error', 'Database error: ' . $e->getMessage());
    header('Location: index.php');
    exit;
}

$formErrors = [];
$formData = [
    'name'     => (string) $product['name'],
    'category' => (string) $product['category'],
    'price'    => (string) $product['price'],
    'stock'    => (string) $product['stock'],
];

// Handle UPDATE via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verifyCsrfToken($csrfToken)) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: edit.php?id=' . $id);
        exit;
    }

    $formData = [
        'name'     => trim((string) ($_POST['name'] ?? '')),
        'category' => trim((string) ($_POST['category'] ?? '')),
        'price'    => trim((string) ($_POST['price'] ?? '')),
        'stock'    => trim((string) ($_POST['stock'] ?? '0')),
    ];

    $validation = validateProductInput($_POST);
    $formErrors = $validation['errors'];

    if (empty($formErrors)) {
        try {
            $updateStmt = $pdo->prepare(
                'UPDATE products
                 SET name = :name,
                     category = :category,
                     price = :price,
                     stock = :stock
                 WHERE id = :id'
            );
            $updateStmt->execute([
                ':name'     => $validation['data']['name'],
                ':category' => $validation['data']['category'],
                ':price'    => $validation['data']['price'],
                ':stock'    => $validation['data']['stock'],
                ':id'       => $id,
            ]);

            setFlash('success', sprintf('Product #%d ("%s") has been updated.', $id, $validation['data']['name']));
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            setFlash('error', 'Failed to update product: ' . $e->getMessage());
            header('Location: index.php');
            exit;
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product #<?= (int) $id ?> | TP 01 — CRUD</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <header class="bg-white border-b border-slate-200">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-base font-bold text-slate-900">Edit Product #<?= (int) $id ?></h1>
                    <p class="text-xs text-slate-500">Created on <?= e(date('M d, Y H:i', strtotime($product['created_at']))) ?></p>
                </div>
            </div>

            <a href="index.php" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-2 rounded-lg transition-colors">
                &larr; Back to Dashboard
            </a>
        </div>
    </header>

    <main class="max-w-3xl w-full mx-auto px-4 sm:px-6 py-10 flex-1">
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Update Product Details</h2>
            <p class="text-xs text-slate-500 mb-6">Modify the pre-filled values below and save your changes.</p>

            <form action="edit.php?id=<?= (int) $id ?>" method="POST" class="space-y-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $id ?>">

                <!-- Product Name -->
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Product Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="<?= e($formData['name']) ?>"
                           required
                           class="w-full rounded-xl border <?= isset($formErrors['name']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php if (isset($formErrors['name'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Category -->
                <div>
                    <label for="category" class="block text-xs font-semibold text-slate-700 mb-1.5">Category <span class="text-rose-500">*</span></label>
                    <select id="category"
                            name="category"
                            required
                            class="w-full rounded-xl border <?= isset($formErrors['category']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">-- Select Category --</option>
                        <?php
                            $categories = PRODUCT_CATEGORIES;
                            if ($formData['category'] !== '' && !in_array($formData['category'], $categories, true)) {
                                $categories[] = $formData['category'];
                            }
                        ?>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $formData['category'] === $cat ? 'selected' : '' ?>>
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($formErrors['category'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['category']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Price & Stock -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="price" class="block text-xs font-semibold text-slate-700 mb-1.5">Price (USD) <span class="text-rose-500">*</span></label>
                        <input type="number"
                               id="price"
                               name="price"
                               step="0.01"
                               min="0"
                               value="<?= e($formData['price']) ?>"
                               required
                               class="w-full rounded-xl border <?= isset($formErrors['price']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <?php if (isset($formErrors['price'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['price']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="stock" class="block text-xs font-semibold text-slate-700 mb-1.5">Stock Quantity <span class="text-rose-500">*</span></label>
                        <input type="number"
                               id="stock"
                               name="stock"
                               step="1"
                               min="0"
                               value="<?= e($formData['stock']) ?>"
                               required
                               class="w-full rounded-xl border <?= isset($formErrors['stock']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <?php if (isset($formErrors['stock'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['stock']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="index.php" class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-5 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        Save Changes
                    </button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
