<?php
declare(strict_types=1);

require_once __DIR__ . '/validator.php';

$errors = [];
$values = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'phone'     => '',
    'age'       => '',
    'role'      => '',
    'website'   => '',
    'bio'       => '',
    'skills'    => [],
    'terms'     => false,
];
$validatedSummary = null;
$csrfError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) (filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW) ?? '');

    if (!verifyCsrfToken($csrfToken)) {
        $csrfError = 'Jeton de sécurité invalide. Veuillez recharger la page et réessayer.';
    } else {
        $result = validateRegistrationForm();
        $errors = $result['errors'];
        $values = $result['values'];

        if (empty($errors)) {
            $validatedSummary = $result['sanitized'];
            $values = [
                'full_name' => '',
                'username'  => '',
                'email'     => '',
                'phone'     => '',
                'age'       => '',
                'role'      => '',
                'website'   => '',
                'bio'       => '',
                'skills'    => [],
                'terms'     => false,
            ];
        }
    }
}

$csrfToken = getCsrfToken();

function inputStateClass(string $field, array $errors, bool $wasSubmitted): string
{
    if (isset($errors[$field])) {
        return 'border-rose-400 bg-rose-50/40 focus:ring-rose-500 focus:border-rose-500';
    }
    if ($wasSubmitted) {
        return 'border-emerald-400 bg-emerald-50/20 focus:ring-indigo-500 focus:border-indigo-500';
    }
    return 'border-slate-300 bg-white focus:ring-indigo-500 focus:border-indigo-500';
}

$wasSubmittedWithErrors = ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP 04 — FORMULAIRE | Validation &amp; Assainissement PHP 8+</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">TP 04 — FORMULAIRE</h1>
                    <p class="text-xs text-slate-500">Contrôle rigoureux côté serveur (<code class="font-mono">preg_match</code>, <code class="font-mono">filter_var</code>, XSS)</p>
                </div>
            </div>
            <span class="text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-1 rounded-full self-start sm:self-auto">
                PHP 8+ Server-Side Validation
            </span>
        </div>
    </header>

    <main class="max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 flex-1 space-y-6">

        <?php if ($csrfError !== null): ?>
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <?= e($csrfError) ?>
            </div>
        <?php endif; ?>

        <?php if ($wasSubmittedWithErrors): ?>
            <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 p-4 flex items-start gap-3 text-amber-900 shadow-2xs">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div class="text-sm">
                    <p class="font-semibold">Formulaire incomplet ou invalide (<?= count($errors) ?> erreur<?= count($errors) > 1 ? 's' : '' ?>)</p>
                    <p class="text-xs text-amber-800 mt-0.5">Corrigez les champs signalés en rouge ci-dessous. Vos valeurs valides déjà saisies ont été conservées.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($validatedSummary !== null): ?>
            <section role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-emerald-950">Inscription validée avec succès !</h2>
                            <p class="text-xs text-emerald-700">Données assainies et échappées via <code class="font-mono">htmlspecialchars()</code> le <?= e($validatedSummary['submitted_at']) ?></p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300 px-3 py-1 rounded-full">
                        Récapitulatif sécurisé
                    </span>
                </div>

                <div class="bg-white rounded-xl border border-emerald-200 p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nom complet</span>
                        <span class="font-medium text-slate-900"><?= e($validatedSummary['full_name']) ?></span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nom d'utilisateur</span>
                        <span class="font-mono font-medium text-indigo-700">@<?= e($validatedSummary['username']) ?></span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Adresse e-mail</span>
                        <span class="font-medium text-slate-900"><?= e($validatedSummary['email']) ?></span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Téléphone</span>
                        <span class="font-medium text-slate-900"><?= e($validatedSummary['phone']) ?></span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Âge &amp; Profil</span>
                        <span class="font-medium text-slate-900"><?= (int) $validatedSummary['age'] ?> ans &bull; <?= e($validatedSummary['role_label']) ?></span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Portfolio / GitHub</span>
                        <span class="font-medium text-slate-900 break-all"><?= e($validatedSummary['website']) ?></span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Compétences sélectionnées</span>
                        <?php if (empty($validatedSummary['skills_labels'])): ?>
                            <span class="text-xs text-slate-500">Aucune compétence sélectionnée</span>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach ($validatedSummary['skills_labels'] as $skillLabel): ?>
                                    <span class="text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-0.5 rounded-full">
                                        <?= e($skillLabel) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Empreinte sécurisée du mot de passe (<code class="lowercase">password_hash</code>)</span>
                        <code class="block text-xs bg-slate-100 text-slate-600 p-2 rounded-lg font-mono break-all"><?= e($validatedSummary['password_hash']) ?></code>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Présentation</span>
                        <p class="text-slate-700 bg-slate-50 p-3 rounded-lg border border-slate-100 whitespace-pre-line"><?= e($validatedSummary['bio']) ?></p>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-base font-semibold text-slate-900">Formulaire d'inscription développeur</h2>
                <p class="text-xs text-slate-500 mt-1">
                    La validation HTML5 navigateur est désactivée (<code class="font-mono bg-slate-100 px-1 rounded">novalidate</code>) afin de démontrer le contrôle strict côté serveur PHP.
                </p>
            </div>

            <form action="index.php" method="POST" class="space-y-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="full_name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nom complet <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="full_name"
                               name="full_name"
                               value="<?= e($values['full_name']) ?>"
                               placeholder="Ex. Zouhair Messoudi"
                               class="w-full rounded-xl border <?= inputStateClass('full_name', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['full_name'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['full_name']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nom d'utilisateur (Pseudo) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="username"
                               name="username"
                               value="<?= e($values['username']) ?>"
                               placeholder="Ex. zouhair_dev"
                               class="w-full rounded-xl border <?= inputStateClass('username', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['username'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['username']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Adresse e-mail <span class="text-rose-500">*</span>
                        </label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= e($values['email']) ?>"
                               placeholder="Ex. contact@exemple.ma"
                               class="w-full rounded-xl border <?= inputStateClass('email', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['email'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['email']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Téléphone <span class="text-slate-400 font-normal">(optionnel)</span>
                        </label>
                        <input type="text"
                               id="phone"
                               name="phone"
                               value="<?= e($values['phone']) ?>"
                               placeholder="Ex. +212 6 12 34 56 78"
                               class="w-full rounded-xl border <?= inputStateClass('phone', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['phone'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['phone']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="age" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Âge (16–120) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               id="age"
                               name="age"
                               value="<?= e($values['age']) ?>"
                               placeholder="18"
                               class="w-full rounded-xl border <?= inputStateClass('age', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['age'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['age']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="role" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Profil <span class="text-rose-500">*</span>
                        </label>
                        <select id="role"
                                name="role"
                                class="w-full rounded-xl border <?= inputStateClass('role', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                            <option value="">-- Choisir un profil --</option>
                            <?php foreach (ALLOWED_ROLES as $roleKey => $roleLabel): ?>
                                <option value="<?= e($roleKey) ?>" <?= $values['role'] === $roleKey ? 'selected' : '' ?>>
                                    <?= e($roleLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['role'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['role']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="website" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Lien GitHub / Web <span class="text-slate-400 font-normal">(optionnel)</span>
                        </label>
                        <input type="url"
                               id="website"
                               name="website"
                               value="<?= e($values['website']) ?>"
                               placeholder="https://github.com/..."
                               class="w-full rounded-xl border <?= inputStateClass('website', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['website'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['website']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Mot de passe robuste <span class="text-rose-500">*</span>
                        </label>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Min. 8 car., Maj, min, chiffre, symbole"
                               class="w-full rounded-xl border <?= inputStateClass('password', $errors, false) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['password'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['password']) ?>
                            </p>
                        <?php else: ?>
                            <p class="mt-1 text-[11px] text-slate-400">Ex. <code class="font-mono">DevPhp@2026</code> (jamais conservé en cas d'erreur)</p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="password_confirm" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Confirmer le mot de passe <span class="text-rose-500">*</span>
                        </label>
                        <input type="password"
                               id="password_confirm"
                               name="password_confirm"
                               placeholder="Répétez le mot de passe"
                               class="w-full rounded-xl border <?= inputStateClass('password_confirm', $errors, false) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2">
                        <?php if (isset($errors['password_confirm'])): ?>
                            <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                                <span>&bull;</span> <?= e($errors['password_confirm']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <span class="block text-xs font-semibold text-slate-700 mb-2">Compétences maîtrisées</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <?php foreach (ALLOWED_SKILLS as $skillKey => $skillLabel): ?>
                            <?php $checked = in_array($skillKey, $values['skills'], true); ?>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 bg-slate-50/60 cursor-pointer text-xs font-medium text-slate-700">
                                <input type="checkbox"
                                       name="skills[]"
                                       value="<?= e($skillKey) ?>"
                                       <?= $checked ? 'checked' : '' ?>
                                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span><?= e($skillLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label for="bio" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Présentation / Objectifs <span class="text-slate-400 font-normal">(max 500 caractères)</span>
                    </label>
                    <textarea id="bio"
                              name="bio"
                              rows="3"
                              placeholder="Décrivez brièvement votre parcours..."
                              class="w-full rounded-xl border <?= inputStateClass('bio', $errors, $wasSubmittedWithErrors) ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2"><?= e($values['bio']) ?></textarea>
                    <?php if (isset($errors['bio'])): ?>
                        <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                            <span>&bull;</span> <?= e($errors['bio']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="pt-1">
                    <label class="inline-flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox"
                               name="terms"
                               value="1"
                               <?= $values['terms'] ? 'checked' : '' ?>
                               class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-xs text-slate-600">
                            J'accepte les conditions d'utilisation et le traitement sécurisé de mes données. <span class="text-rose-500">*</span>
                        </span>
                    </label>
                    <?php if (isset($errors['terms'])): ?>
                        <p class="mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1">
                            <span>&bull;</span> <?= e($errors['terms']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="index.php" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                        Réinitialiser
                    </a>
                    <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-6 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Valider l'inscription
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-400">
            TP 04 — FORMULAIRE &bull; PHP 8+ (<code class="font-mono">preg_match</code>, <code class="font-mono">filter_input</code>, <code class="font-mono">filter_var</code>, <code class="font-mono">htmlspecialchars</code>)
        </div>
    </footer>
</body>
</html>
