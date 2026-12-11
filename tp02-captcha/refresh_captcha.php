<?php
declare(strict_types=1);

require_once __DIR__ . '/captcha_helper.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Regenerate a brand-new challenge in $_SESSION['captcha']
$newCode = generateCaptchaCode();

// Support AJAX/Fetch requests so the user's typed form inputs stay completely intact
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
$isAjax = (
    str_contains($acceptHeader, 'application/json')
    || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
);

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'  => true,
        'svg' => renderCaptchaSvg($newCode),
    ], JSON_THROW_ON_ERROR);
    exit;
}

// Graceful non-JS fallback: redirect back to index.php
header('Location: index.php');
exit;
