<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$currentUsername = $_SESSION['chat_username'] ?? '';

try {
    $pdo = getPDO();
    $messages = fetchRecentMessages($pdo, CHAT_MESSAGE_LIMIT);

    $formatted = array_map(static function (array $msg) use ($currentUsername): array {
        $isOwn = ($currentUsername !== '' && mb_strtolower($msg['username']) === mb_strtolower($currentUsername));
        $initial = mb_strtoupper(mb_substr($msg['username'], 0, 1));

        return [
            'id'           => (int) $msg['id'],
            'username'     => $msg['username'],
            'content'      => $msg['content'],
            'created_at'   => date('H:i:s', strtotime($msg['created_at'])),
            'full_date'    => date('M d, Y H:i:s', strtotime($msg['created_at'])),
            'is_own'       => $isOwn,
            'initial'      => $initial,
            'avatar_color' => getAvatarColor($msg['username']),
        ];
    }, $messages);

    $latestId = !empty($formatted) ? end($formatted)['id'] : 0;

    echo json_encode([
        'ok'        => true,
        'latest_id' => $latestId,
        'count'     => count($formatted),
        'messages'  => $formatted,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => 'Unable to load messages: ' . $e->getMessage(),
    ], JSON_THROW_ON_ERROR);
}
