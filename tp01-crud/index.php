<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$formErrors = [];
$oldInput = [
    'name'     => '',
    'category' => '',
    'price'    => '',
    'stock'    => '10',
];
$dbError = null;

// Handle CREATE (INSERT) via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verifyCsrfToken($csrfToken)) {
        setFlash('error', 'Invalid security token. Please refresh and try again.');
        header('Location: index.php');
        exit;
    }

    $oldInput = [
        'name'     => trim((string) ($_POST['name'] ?? '')),
        'category' => trim((string) ($_POST['category'] ?? '')),
        'price'    => trim((string) ($_POST['price'] ?? '')),
        'stock'    => trim((string) ($_POST['stock'] ?? '0')),
    ];

    $validation = validateProductInput($_POST);
    $formErrors = $validation['errors'];

    if (empty($formErrors)) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, category, price, stock)
                 VALUES (:name, :category, :price, :stock)'
            );
            $stmt->execute([
                ':name'     => $validation['data']['name'],
                ':category' => $validation['data']['category'],
                ':price'    => $validation['data']['price'],
                ':stock'    => $validation['data']['stock'],
            ]);

            setFlash('success', sprintf('Product "%s" was added successfully.', $validation['data']['name']));
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $dbError = 'Failed to insert product: ' . $e->getMessage();
        }
    }
}

// Handle READ (SELECT) with Search & Whitelisted Column Sorting
$search = trim((string) ($_GET['search'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'newest');

// Strict whitelist mapping for ORDER BY to prevent SQL injection
$sortOptions = [
    'newest'     => ['label' => 'Newest First',        'sql' => 'created_at DESC, id DESC'],
    'oldest'     => ['label' => 'Oldest First',        'sql' => 'created_at ASC, id ASC'],
    'name_asc'   => ['label' => 'Name (A → Z)',        'sql' => 'name ASC'],
    'name_desc'  => ['label' => 'Name (Z → A)',        'sql' => 'name DESC'],
    'price_asc'  => ['label' => 'Price (Low → High)',  'sql' => 'price ASC'],
    'price_desc' => ['label' => 'Price (High → Low)',  'sql' => 'price DESC'],
];

if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'newest';
}

$products = [];
$totalInventoryValue = 0.0;
$totalUnits = 0;

try {
    $pdo = getPDO();
    $orderBySql = $sortOptions[$sort]['sql'];

    if ($search !== '') {
        // Escape SQL LIKE wildcards so user input is matched literally
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $likeParam = '%' . $escapedSearch . '%';

        $stmt = $pdo->prepare(
            "SELECT id, name, category, price, stock, created_at
             FROM products
             WHERE name LIKE :search_name OR category LIKE :search_cat
             ORDER BY {$orderBySql}"
        );
        $stmt->execute([
            ':search_name' => $likeParam,
            ':search_cat'  => $likeParam,
        ]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT id, name, category, price, stock, created_at
             FROM products
             ORDER BY {$orderBySql}"
        );
        $stmt->execute();
    }

    $products = $stmt->fetchAll();

    foreach ($products as $item) {
        $totalUnits += (int) $item['stock'];
        $totalInventoryValue += ((float) $item['price']) * ((int) $item['stock']);
    }
} catch (Throwable $e) {
    $dbError = 'Database connection error: ' . $e->getMessage();
}

$flash = getFlash();
$csrfToken = getCsrfToken();

/**
 * Returns badge styling per category.
 */
function getCategoryBadgeClass(string $category): string
{
    return match ($category) {
        'Computers'   => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'Monitors'    => 'bg-sky-50 text-sky-700 border-sky-200',
        'Accessories' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'Audio'       => 'bg-purple-50 text-purple-700 border-purple-200',
        'Storage'     => 'bg-amber-50 text-amber-700 border-amber-200',
        'Networking'  => 'bg-teal-50 text-teal-700 border-teal-200',
        default       => 'bg-slate-100 text-slate-700 border-slate-200',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP 01 — CRUD | Product Inventory Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- Top Dashboard Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">TP 01 — CRUD</h1>
                    <p class="text-xs text-slate-500">PHP 8+ &amp; MySQL Product Catalog (PDO Prepared Statements)</p>
                </div>
            </div>

            <!-- Quick KPI Pills -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-lg">
                    Records: <strong class="text-slate-900"><?= count($products) ?></strong>
                </div>
                <div class="bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-lg">
                    Total Units: <strong class="text-slate-900"><?= number_format($totalUnits) ?></strong>
                </div>
                <div class="bg-indigo-50 border border-indigo-200 text-indigo-800 px-3 py-1.5 rounded-lg">
                    Catalog Value: <strong>$<?= number_format($totalInventoryValue, 2) ?></strong>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 space-y-6">

        <!-- Flash Notification Banner -->
        <?php if ($flash !== null): ?>
            <?php $isSuccess = $flash['type'] === 'success'; ?>
            <div role="alert" class="rounded-xl border p-4 flex items-start gap-3 shadow-xs <?= $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
                <?php if ($isSuccess): ?>
                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                <?php else: ?>
                    <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                <?php endif; ?>
                <div class="text-sm font-medium"><?= e($flash['message']) ?></div>
            </div>
        <?php endif; ?>

        <!-- Database Connection Error Banner -->
        <?php if ($dbError !== null): ?>
            <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                <strong>Database Notice:</strong> <?= e($dbError) ?>. Please import <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">database.sql</code> and verify <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">config.php</code>.
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left Column: CREATE (INSERT) Form -->
            <section class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                    <h2 class="text-base font-semibold text-slate-900">Add New Product</h2>
                </div>
                <p class="text-xs text-slate-500 mb-5">All fields are validated server-side and inserted via PDO prepared statements.</p>

                <form action="index.php" method="POST" class="space-y-4" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <!-- Product Name -->
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Product Name <span class="text-rose-500">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="<?= e($oldInput['name']) ?>"
                               placeholder="e.g., Apple Studio Display"
                               required
                               class="w-full rounded-xl border <?= isset($formErrors['name']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <?php if (isset($formErrors['name'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Category -->
                    <div>
                        <label for="category" class="block text-xs font-semibold text-slate-700 mb-1">Category <span class="text-rose-500">*</span></label>
                        <select id="category"
                                name="category"
                                required
                                class="w-full rounded-xl border <?= isset($formErrors['category']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Select Category --</option>
                            <?php foreach (PRODUCT_CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $oldInput['category'] === $cat ? 'selected' : '' ?>>
                                    <?= e($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($formErrors['category'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['category']) ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Price & Stock Grid -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="price" class="block text-xs font-semibold text-slate-700 mb-1">Price (USD) <span class="text-rose-500">*</span></label>
                            <input type="number"
                                   id="price"
                                   name="price"
                                   step="0.01"
                                   min="0"
                                   value="<?= e($oldInput['price']) ?>"
                                   placeholder="199.99"
                                   required
                                   class="w-full rounded-xl border <?= isset($formErrors['price']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <?php if (isset($formErrors['price'])): ?>
                                <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['price']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="stock" class="block text-xs font-semibold text-slate-700 mb-1">Stock Qty <span class="text-rose-500">*</span></label>
                            <input type="number"
                                   id="stock"
                                   name="stock"
                                   step="1"
                                   min="0"
                                   value="<?= e($oldInput['stock']) ?>"
                                   required
                                   class="w-full rounded-xl border <?= isset($formErrors['stock']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <?php if (isset($formErrors['stock'])): ?>
                                <p class="mt-1 text-xs text-rose-600"><?= e($formErrors['stock']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-4 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        Create Product
                    </button>
                </form>
            </section>

            <!-- Right Column: READ (SELECT) Table with Search & Sorting -->
            <section class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <!-- Search & Sort Toolbar -->
                <div class="p-5 border-b border-slate-200 bg-slate-50/70">
                    <form action="index.php" method="GET" class="flex flex-col sm:flex-row gap-3">
                        <div class="flex-1 relative">
                            <label for="search" class="sr-only">Search by name or category</label>
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                                </svg>
                            </div>
                            <input type="text"
                                   id="search"
                                   name="search"
                                   value="<?= e($search) ?>"
                                   placeholder="Search by product name or category..."
                                   class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div class="sm:w-52">
                            <label for="sort" class="sr-only">Sort records</label>
                            <select id="sort"
                                    name="sort"
                                    onchange="this.form.submit()"
                                    class="w-full py-2 px-3 rounded-xl border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <?php foreach ($sortOptions as $key => $opt): ?>
                                    <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>>
                                        Sort: <?= e($opt['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="inline-flex items-center justify-center bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium px-4 py-2 rounded-xl transition-colors cursor-pointer">
                                Filter
                            </button>
                            <?php if ($search !== '' || $sort !== 'newest'): ?>
                                <a href="index.php" class="inline-flex items-center justify-center bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 text-sm font-medium px-3 py-2 rounded-xl transition-colors">
                                    Reset
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Summary Table -->
                <?php if (empty($products)): ?>
                    <div class="p-12 text-center">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                        <p class="text-sm font-semibold text-slate-700">No products found</p>
                        <p class="text-xs text-slate-500 mt-1">
                            <?= $search !== '' ? 'No records match your search query. Try resetting filters.' : 'Use the form on the left to add your first product.' ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-3.5 px-4">ID</th>
                                    <th class="py-3.5 px-4">Product</th>
                                    <th class="py-3.5 px-4">Category</th>
                                    <th class="py-3.5 px-4 text-right">Price</th>
                                    <th class="py-3.5 px-4 text-right">Stock</th>
                                    <th class="py-3.5 px-4">Created</th>
                                    <th class="py-3.5 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php foreach ($products as $product): ?>
                                    <?php
                                        $id = (int) $product['id'];
                                        $badgeClass = getCategoryBadgeClass($product['category']);
                                        $createdFormatted = date('M d, Y', strtotime($product['created_at']));
                                    ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-3.5 px-4 font-mono text-xs text-slate-400">#<?= $id ?></td>
                                        <td class="py-3.5 px-4 font-semibold text-slate-900">
                                            <?= e($product['name']) ?>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $badgeClass ?>">
                                                <?= e($product['category']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-mono font-medium text-slate-800">
                                            $<?= number_format((float) $product['price'], 2) ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium <?= (int) $product['stock'] > 0 ? 'bg-slate-100 text-slate-700' : 'bg-rose-100 text-rose-700' ?>">
                                                <?= (int) $product['stock'] ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">
                                            <?= e($createdFormatted) ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <!-- UPDATE Link to pre-filled edit.php -->
                                                <a href="edit.php?id=<?= $id ?>"
                                                   class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1.5 rounded-lg transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Edit
                                                </a>

                                                <!-- DELETE Form via HTTP POST with confirmation prompt -->
                                                <form action="delete.php" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to permanently delete this product?');">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= $id ?>">
                                                    <button type="submit" class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-400">
            TP 01 — CRUD &bull; Built with Vanilla PHP 8+, PDO &amp; MySQL
        </div>
    </footer>
</body>
</html>
