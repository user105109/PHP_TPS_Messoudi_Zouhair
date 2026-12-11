<?php
declare(strict_types=1);

/**
 * TP 02 — CAPTCHA
 * Challenge Generation, SVG Rendering & Session Management Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambiguity-free alphanumeric charset (excludes 0, O, o, 1, l, I)
const CAPTCHA_CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
const CAPTCHA_LENGTH = 6;

/**
 * Generates a cryptographically random 6-character alphanumeric CAPTCHA code
 * and stores it in $_SESSION['captcha'].
 */
function generateCaptchaCode(int $length = CAPTCHA_LENGTH): string
{
    $chars = CAPTCHA_CHARSET;
    $maxIndex = strlen($chars) - 1;
    $code = '';

    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $maxIndex)];
    }

    $_SESSION['captcha'] = $code;
    $_SESSION['captcha_generated_at'] = time();

    return $code;
}

/**
 * Ensures an active CAPTCHA exists in $_SESSION['captcha'].
 */
function ensureCaptchaExists(): string
{
    if (empty($_SESSION['captcha']) || !is_string($_SESSION['captcha'])) {
        return generateCaptchaCode();
    }
    return $_SESSION['captcha'];
}

/**
 * Renders the CAPTCHA code as a noisy, rotated inline SVG graphic
 * (works everywhere without requiring ext-gd while defeating trivial DOM text scraping).
 */
function renderCaptchaSvg(string $code): string
{
    $width = 210;
    $height = 64;
    $palette = ['#1e3a8a', '#065f46', '#7c2d12', '#4c1d95', '#831843', '#0f766e'];

    $svg = [];
    $svg[] = sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" role="img" aria-label="Security CAPTCHA challenge" class="rounded-xl border border-slate-300 bg-slate-100 select-none shadow-2xs">',
        $width,
        $height,
        $width,
        $height
    );

    // Subtle background pattern & gradient
    $svg[] = '<defs>';
    $svg[] = '<linearGradient id="capBg" x1="0%" y1="0%" x2="100%" y2="100%">';
    $svg[] = '<stop offset="0%" stop-color="#f8fafc"/>';
    $svg[] = '<stop offset="100%" stop-color="#e2e8f0"/>';
    $svg[] = '</linearGradient>';
    $svg[] = '</defs>';
    $svg[] = sprintf('<rect width="%d" height="%d" fill="url(#capBg)"/>', $width, $height);

    // Background interference lines
    for ($i = 0; $i < 6; $i++) {
        $x1 = random_int(0, 30);
        $y1 = random_int(4, $height - 4);
        $x2 = random_int($width - 30, $width);
        $y2 = random_int(4, $height - 4);
        $color = $palette[random_int(0, count($palette) - 1)];
        $svg[] = sprintf(
            '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-width="1.3" stroke-opacity="0.28"/>',
            $x1,
            $y1,
            $x2,
            $y2,
            $color
        );
    }

    // Random noise dots
    for ($i = 0; $i < 28; $i++) {
        $cx = random_int(6, $width - 6);
        $cy = random_int(6, $height - 6);
        $r = random_int(1, 2);
        $color = $palette[random_int(0, count($palette) - 1)];
        $svg[] = sprintf(
            '<circle cx="%d" cy="%d" r="%d" fill="%s" fill-opacity="0.32"/>',
            $cx,
            $cy,
            $r,
            $color
        );
    }

    // Render each character with individual rotation, vertical jitter, and color
    $chars = str_split($code);
    $count = count($chars);
    $step = ($width - 36) / max($count, 1);

    foreach ($chars as $idx => $char) {
        $x = (int) round(22 + ($idx * $step) + random_int(-2, 2));
        $y = random_int(38, 46);
        $angle = random_int(-18, 18);
        $color = $palette[random_int(0, count($palette) - 1)];
        $safeChar = htmlspecialchars($char, ENT_QUOTES, 'UTF-8');

        $svg[] = sprintf(
            '<text x="%d" y="%d" fill="%s" font-family="ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace" font-size="27" font-weight="800" transform="rotate(%d %d %d)">%s</text>',
            $x,
            $y,
            $color,
            $angle,
            $x,
            $y - 8,
            $safeChar
        );
    }

    $svg[] = '</svg>';

    return implode('', $svg);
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
 * Validates a submitted CSRF token safely.
 */
function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Escapes HTML output safely against XSS.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
