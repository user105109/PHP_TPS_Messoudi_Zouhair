<?php
declare(strict_types=1);

require_once __DIR__ . '/captcha_helper.php';

// Ensure a CAPTCHA challenge exists in $_SESSION['captcha'] on initial page load
ensureCaptchaExists();

$errors = [];
$oldInput = [
    'name'    => '',
    'email'   => '',
    'subject' => '',
    'message' => '',
];
$submittedSummary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    // Collect and trim user inputs so valid values are preserved on failure
    $oldInput = [
        'name'    => trim((string) ($_POST['name'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'subject' => trim((string) ($_POST['subject'] ?? '')),
        'message' => trim((string) ($_POST['message'] ?? '')),
    ];
    $userCaptcha = trim((string) ($_POST['captcha'] ?? ''));

    // Retrieve the expected CAPTCHA before invalidating it
    $expectedCaptcha = $_SESSION['captcha'] ?? null;

    // Immediately invalidate/regenerate the CAPTCHA on EVERY submission attempt
    // so a single challenge can never be replayed or brute-forced
    generateCaptchaCode();

    // 1. CSRF check
    if (!verifyCsrfToken($csrfToken)) {
        $errors['general'] = 'Invalid security token. Please try submitting the form again.';
    }

    // 2. Strict case-sensitive CAPTCHA verification BEFORE processing form payload
    if ($userCaptcha === '') {
        $errors['captcha'] = 'Please enter the security verification code shown above.';
    } elseif (!is_string($expectedCaptcha) || $userCaptcha !== $expectedCaptcha) {
        $errors['captcha'] = 'Incorrect CAPTCHA code (verification is case-sensitive). A new code has been generated.';
    }

    // 3. Standard server-side form field validation (runs only if CAPTCHA passed, or validate all fields together)
    if (empty($errors['captcha']) && empty($errors['general'])) {
        if ($oldInput['name'] === '' || mb_strlen($oldInput['name']) < 2) {
            $errors['name'] = 'Please enter your full name (at least 2 characters).';
        } elseif (mb_strlen($oldInput['name']) > 100) {
            $errors['name'] = 'Name cannot exceed 100 characters.';
        }

        if ($oldInput['email'] === '' || filter_var($oldInput['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($oldInput['subject'] === '') {
            $errors['subject'] = 'Please enter a subject.';
        } elseif (mb_strlen($oldInput['subject']) > 150) {
            $errors['subject'] = 'Subject cannot exceed 150 characters.';
        }

        if ($oldInput['message'] === '' || mb_strlen($oldInput['message']) < 10) {
            $errors['message'] = 'Please enter a message (at least 10 characters).';
        } elseif (mb_strlen($oldInput['message']) > 2000) {
            $errors['message'] = 'Message cannot exceed 2000 characters.';
        }

        // If both CAPTCHA and form fields are valid, prepare confirmation summary and reset inputs
        if (empty($errors)) {
            $submittedSummary = [
                'name'         => $oldInput['name'],
                'email'        => $oldInput['email'],
                'subject'      => $oldInput['subject'],
                'message'      => $oldInput['message'],
                'verified_at'  => date('M d, Y 	 H:i:s'),
            ];

            $oldInput = [
                'name'    => '',
                'email'   => '',
                'subject' => '',
                'message' => '',
            ];
        }
    }
}

$currentCaptchaCode = ensureCaptchaExists();
$captchaSvg = renderCaptchaSvg($currentCaptchaCode);
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP 02 — CAPTCHA | Anti-Bot Form Verification</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">TP 02 — CAPTCHA</h1>
                    <p class="text-xs text-slate-500">PHP 8+ Session-Based Anti-Bot Verification</p>
                </div>
            </div>
            <span class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-1 rounded-full">
                Case-Sensitive &bull; Single-Use Token
            </span>
        </div>
    </header>

    <main class="max-w-3xl w-full mx-auto px-4 sm:px-6 py-8 flex-1 space-y-6">

        <!-- General Error Banner -->
        <?php if (isset($errors['general'])): ?>
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>

        <!-- CAPTCHA Failure Banner -->
        <?php if (isset($errors['captcha'])): ?>
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 flex items-start gap-3 text-rose-800 shadow-2xs">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-sm">
                    <p class="font-semibold">CAPTCHA Verification Failed</p>
                    <p class="mt-0.5 text-rose-700"><?= e($errors['captcha']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Confirmed Submission Summary Card -->
        <?php if ($submittedSummary !== null): ?>
            <section role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-6 shadow-xs space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-emerald-950">Human Verification Passed — Message Sent!</h2>
                        <p class="text-xs text-emerald-700">Verified on <?= e($submittedSummary['verified_at']) ?> &bull; Previous CAPTCHA token invalidated</p>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-emerald-200/80 p-4 divide-y divide-slate-100 text-sm">
                    <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Full Name</span>
                        <span class="font-medium text-slate-900"><?= e($submittedSummary['name']) ?></span>
                    </div>
                    <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Email Address</span>
                        <span class="font-medium text-slate-900"><?= e($submittedSummary['email']) ?></span>
                    </div>
                    <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Subject</span>
                        <span class="font-medium text-slate-900"><?= e($submittedSummary['subject']) ?></span>
                    </div>
                    <div class="pt-3">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1">Message</span>
                        <p class="text-slate-700 whitespace-pre-line bg-slate-50 rounded-lg p-3 border border-slate-100"><?= e($submittedSummary['message']) ?></p>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- Protected Contact Form -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-base font-semibold text-slate-900">Contact Us</h2>
                <p class="text-xs text-slate-500 mt-1">Complete the form and solve the case-sensitive security challenge below to verify you are human.</p>
            </div>

            <form action="index.php" method="POST" class="space-y-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name <span class="text-rose-500">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="<?= e($oldInput['name']) ?>"
                               placeholder="Jane Doe"
                               required
                               class="w-full rounded-xl border <?= isset($errors['name']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <?php if (isset($errors['name'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($errors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address <span class="text-rose-500">*</span></label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= e($oldInput['email']) ?>"
                               placeholder="jane@example.com"
                               required
                               class="w-full rounded-xl border <?= isset($errors['email']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <?php if (isset($errors['email'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($errors['email']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Subject -->
                <div>
                    <label for="subject" class="block text-xs font-semibold text-slate-700 mb-1.5">Subject <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="subject"
                           name="subject"
                           value="<?= e($oldInput['subject']) ?>"
                           placeholder="Project inquiry"
                           required
                           class="w-full rounded-xl border <?= isset($errors['subject']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php if (isset($errors['subject'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= e($errors['subject']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Message -->
                <div>
                    <label for="message" class="block text-xs font-semibold text-slate-700 mb-1.5">Message <span class="text-rose-500">*</span></label>
                    <textarea id="message"
                              name="message"
                              rows="4"
                              placeholder="Write your message here..."
                              required
                              class="w-full rounded-xl border <?= isset($errors['message']) ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' ?> px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"><?= e($oldInput['message']) ?></textarea>
                    <?php if (isset($errors['message'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= e($errors['message']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- CAPTCHA Anti-Bot Challenge Box -->
                <div class="rounded-2xl border <?= isset($errors['captcha']) ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/80' ?> p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <label for="captcha-input" class="block text-xs font-semibold text-slate-800">
                            Security Verification (Case-Sensitive) <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-slate-500">6 characters (no 0/O or 1/l)</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex items-center gap-2.5">
                            <!-- CAPTCHA SVG Graphic -->
                            <div id="captcha-visual" class="shrink-0">
                                <?= $captchaSvg ?>
                            </div>

                            <!-- Refresh Button (AJAX preserves typed form values; href works even without JS) -->
                            <a href="refresh_captcha.php"
                               id="refresh-captcha-btn"
                               title="Generate a new CAPTCHA code"
                               class="inline-flex flex-col items-center justify-center gap-1 px-3 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 hover:text-indigo-700 text-xs font-medium transition-colors shadow-2xs">
                                <svg id="refresh-captcha-icon" class="w-4 h-4 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <span>Refresh</span>
                            </a>
                        </div>

                        <div class="flex-1">
                            <input type="text"
                                   id="captcha-input"
                                   name="captcha"
                                   maxlength="<?= CAPTCHA_LENGTH ?>"
                                   autocomplete="off"
                                   spellcheck="false"
                                   placeholder="Enter exact 6-char code"
                                   required
                                   class="w-full rounded-xl border <?= isset($errors['captcha']) ? 'border-rose-400 bg-white' : 'border-slate-300 bg-white' ?> px-4 py-3 font-mono text-base tracking-widest focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <?php if (isset($errors['captcha'])): ?>
                        <p class="text-xs font-medium text-rose-600"><?= e($errors['captcha']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-6 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Verify &amp; Submit Form
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-400">
            TP 02 — CAPTCHA &bull; Built with Vanilla PHP 8+ &amp; $_SESSION
        </div>
    </footer>

    <script>
        const refreshBtn = document.getElementById('refresh-captcha-btn');
        const refreshIcon = document.getElementById('refresh-captcha-icon');
        const captchaVisual = document.getElementById('captcha-visual');
        const captchaInput = document.getElementById('captcha-input');

        refreshBtn.addEventListener('click', async (event) => {
            event.preventDefault();
            refreshIcon.classList.add('animate-spin');

            try {
                const response = await fetch('refresh_captcha.php', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    cache: 'no-store'
                });

                if (response.ok) {
                    const data = await response.json();
                    if (data.ok && data.svg) {
                        captchaVisual.innerHTML = data.svg;
                        captchaInput.value = '';
                        captchaInput.focus();
                    }
                }
            } catch (err) {
                // Fallback to full endpoint navigation if fetch fails
                window.location.href = refreshBtn.href;
            } finally {
                setTimeout(() => refreshIcon.classList.remove('animate-spin'), 300);
            }
        });
    </script>
</body>
</html>
