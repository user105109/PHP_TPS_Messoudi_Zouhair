<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (isAuthenticated()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Jeton de sécurité invalide. Veuillez recharger la page et réessayer.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } else {
        $user = findUserByIdentifier($identifier);

        if ($user !== null && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id'          => (int) $user['id'],
                'username'    => (string) $user['username'],
                'full_name'   => (string) $user['full_name'],
                'email'       => (string) $user['email'],
                'role'        => (string) $user['role'],
                'auth_source' => (string) ($user['auth_source'] ?? 'MySQL (PDO)'),
                'login_time'  => date('d/m/Y à H:i:s'),
            ];

            setFlash('success', sprintf('Bienvenue, %s ! Votre session est active.', $user['full_name']));
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Identifiant ou mot de passe incorrect.';
    }
}

$flash = getFlash();
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | TP 05 — SESSION</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between antialiased">

    <header class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">TP 05 — SESSION</h1>
                    <p class="text-xs text-slate-500">Authentification PHP (<code class="font-mono">$_SESSION</code> &amp; <code class="font-mono">password_verify</code>)</p>
                </div>
            </div>
            <a href="dashboard.php" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-200 transition-colors">
                Tester l'accès privé &rarr;
            </a>
        </div>
    </header>

    <main class="max-w-md w-full mx-auto px-4 py-10 flex-1 flex flex-col justify-center space-y-5">

        <?php if ($flash !== null): ?>
            <?php $isSuccess = $flash['type'] === 'success'; ?>
            <div role="alert" class="rounded-xl border p-4 text-sm flex items-start gap-3 shadow-2xs <?= $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-300 text-amber-900' ?>">
                <svg class="w-5 h-5 shrink-0 mt-0.5 <?= $isSuccess ? 'text-emerald-600' : 'text-amber-600' ?>" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="font-medium"><?= e($flash['message']) ?></div>
            </div>
        <?php endif; ?>

        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Connexion à l'espace membre</h2>
                <p class="text-xs text-slate-500 mt-1">Entrez votre identifiant (pseudo ou e-mail) et votre mot de passe.</p>
            </div>

            <?php if ($error !== null): ?>
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800 font-medium">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div>
                    <label for="identifier" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Identifiant ou Adresse e-mail
                    </label>
                    <input type="text"
                           id="identifier"
                           name="identifier"
                           value="<?= e($identifier) ?>"
                           placeholder="zouhair ou zouhair@example.ma"
                           required
                           autofocus
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Mot de passe
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="••••••••••"
                           required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-4 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    Se connecter
                </button>
            </form>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs text-slate-600 space-y-1.5">
                <p class="font-semibold text-slate-800">Identifiants de démonstration :</p>
                <div class="flex items-center justify-between font-mono text-[11px] bg-white px-2.5 py-1.5 rounded border border-slate-200">
                    <span>User: <strong>zouhair</strong></span>
                    <span>Pass: <strong>Admin@2026</strong></span>
                </div>
                <div class="flex items-center justify-between font-mono text-[11px] bg-white px-2.5 py-1.5 rounded border border-slate-200">
                    <span>User: <strong>etudiant</strong></span>
                    <span>Pass: <strong>Admin@2026</strong></span>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4">
        <div class="max-w-4xl mx-auto px-4 text-center text-xs text-slate-400">
            TP 05 — SESSION &bull; <code class="font-mono">session_start()</code>, <code class="font-mono">$_SESSION</code>, <code class="font-mono">session_unset()</code>, <code class="font-mono">session_destroy()</code>
        </div>
    </footer>
</body>
</html>
