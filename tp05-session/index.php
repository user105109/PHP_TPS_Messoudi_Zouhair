<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (isAuthenticated()) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
