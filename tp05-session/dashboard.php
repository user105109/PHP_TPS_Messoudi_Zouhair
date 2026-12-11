<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$user = requireAuth();

$flash = getFlash();
$csrfToken = getCsrfToken();
$sessionId = session_id();
$initial = mb_strtoupper(mb_substr($user['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Membre | TP 05 — SESSION</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold shadow-xs">
                    <?= e($initial) ?>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">Espace Membre Privé</h1>
                    <p class="text-xs text-slate-500">Connecté en tant que <strong class="text-slate-700"><?= e($user['full_name']) ?></strong></p>
                </div>
            </div>

            <form action="logout.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="inline-flex items-center gap-2 bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white text-xs sm:text-sm font-medium px-4 py-2 rounded-xl shadow-xs transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Déconnexion
                </button>
            </form>
        </div>
    </header>

    <main class="max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 flex-1 space-y-6">

        <?php if ($flash !== null): ?>
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 flex items-center gap-3 text-emerald-800 text-sm shadow-2xs">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="font-medium"><?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <section class="bg-gradient-to-r from-indigo-600 to-violet-600 rounded-2xl p-6 sm:p-8 text-white shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full mb-3">
                        Session Active &bull; <?= e($user['role']) ?>
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-bold">Bonjour, <?= e($user['full_name']) ?> !</h2>
                    <p class="text-sm text-indigo-100 mt-1">
                        Votre accès à cette page protégée est vérifié côté serveur via la superglobale <code class="bg-white/15 px-1.5 py-0.5 rounded font-mono text-xs">$_SESSION['user']</code>.
                    </p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                    Profil de l'utilisateur connecté
                </h3>

                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-500">Nom complet</dt>
                        <dd class="font-semibold text-slate-900"><?= e($user['full_name']) ?></dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-500">Identifiant (Username)</dt>
                        <dd class="font-mono font-medium text-indigo-700">@<?= e($user['username']) ?></dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-500">Adresse e-mail</dt>
                        <dd class="font-medium text-slate-900"><?= e($user['email']) ?></dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-500">Rôle</dt>
                        <dd>
                            <span class="text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-0.5 rounded-full">
                                <?= e($user['role']) ?>
                            </span>
                        </dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-500">Source d'authentification</dt>
                        <dd class="text-xs font-medium text-slate-700"><?= e($user['auth_source']) ?></dd>
                    </div>
                </dl>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Informations de session PHP
                </h3>

                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-500">Heure de connexion</dt>
                        <dd class="font-medium text-slate-900"><?= e($user['login_time']) ?></dd>
                    </div>
                    <div class="py-2.5 flex flex-col gap-1">
                        <dt class="text-slate-500">Identifiant de session (<code class="font-mono text-xs">session_id()</code>)</dt>
                        <dd class="font-mono text-xs bg-slate-100 text-slate-700 p-2 rounded-lg break-all"><?= e($sessionId) ?></dd>
                    </div>
                    <div class="py-2.5 flex flex-col gap-1">
                        <dt class="text-slate-500">Contenu de <code class="font-mono text-xs">$_SESSION['user']</code></dt>
                        <dd>
                            <pre class="text-[11px] font-mono bg-slate-900 text-emerald-300 p-3 rounded-xl overflow-x-auto"><?= e(json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-12">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-400">
            TP 05 — SESSION &bull; Espace membre sécurisé en PHP 8+
        </div>
    </footer>
</body>
</html>
