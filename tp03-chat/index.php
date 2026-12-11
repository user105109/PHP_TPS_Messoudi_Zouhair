<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$error = null;
$dbError = null;

// Handle HTTP POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $action = $_POST['action'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif ($action === 'set_nickname') {
        $nickname = trim((string) ($_POST['username'] ?? ''));

        if ($nickname === '') {
            $error = 'Please enter a valid non-empty nickname.';
        } elseif (mb_strlen($nickname) > MAX_USERNAME_LENGTH) {
            $error = sprintf('Nickname cannot exceed %d characters.', MAX_USERNAME_LENGTH);
        } else {
            $_SESSION['chat_username'] = $nickname;
            header('Location: index.php');
            exit;
        }
    } elseif ($action === 'change_nickname') {
        unset($_SESSION['chat_username']);
        header('Location: index.php');
        exit;
    } elseif ($action === 'send_message') {
        $currentUser = trim((string) ($_SESSION['chat_username'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));

        if ($currentUser === '') {
            $error = 'Please choose a nickname before sending messages.';
        } elseif ($content === '') {
            $error = 'Message cannot be empty.';
        } elseif (mb_strlen($content) > MAX_MESSAGE_LENGTH) {
            $error = sprintf('Message cannot exceed %d characters.', MAX_MESSAGE_LENGTH);
        } else {
            try {
                $pdo = getPDO();
                $stmt = $pdo->prepare(
                    'INSERT INTO messages (username, content) VALUES (:username, :content)'
                );
                $stmt->execute([
                    ':username' => $currentUser,
                    ':content'  => $content,
                ]);

                // Post/Redirect/Get to prevent duplicate submission on reload
                header('Location: index.php');
                exit;
            } catch (Throwable $e) {
                $error = 'Database error while sending message: ' . $e->getMessage();
            }
        }
    }
}

$currentUsername = $_SESSION['chat_username'] ?? null;
$messages = [];

try {
    $pdo = getPDO();
    $messages = fetchRecentMessages($pdo, CHAT_MESSAGE_LIMIT);
} catch (Throwable $e) {
    $dbError = 'Database connection failed: ' . $e->getMessage();
}

$csrfToken = getCsrfToken();
$latestId = !empty($messages) ? (int) end($messages)['id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP 03 — CHAT | Live Instant Messaging</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 h-screen flex flex-col overflow-hidden antialiased">

    <!-- Top Navigation Bar -->
    <header class="bg-white border-b border-slate-200 shrink-0 shadow-xs z-10">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">TP 03 — CHAT</h1>
                        <span id="live-indicator" class="inline-flex items-center gap-1.5 text-[11px] font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live (2.5s)
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Showing last <?= CHAT_MESSAGE_LIMIT ?> messages in chronological order</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <!-- Manual Refresh Button -->
                <button type="button" id="manual-refresh-btn" title="Refresh messages now" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 hover:text-indigo-600 bg-slate-100 hover:bg-indigo-50 border border-slate-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer">
                    <svg id="refresh-icon" class="w-3.5 h-3.5 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span class="hidden sm:inline">Refresh</span>
                </button>

                <!-- Active Nickname Badge & Switch Option -->
                <?php if ($currentUsername !== null): ?>
                    <form action="index.php" method="POST" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="change_nickname">
                        <button type="submit" title="Click to change nickname" class="inline-flex items-center gap-1.5 text-xs font-medium bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                            <span><?= e($currentUsername) ?></span>
                            <span class="text-indigo-400 text-[11px] ml-0.5">(Change)</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Chat Container -->
    <main class="max-w-4xl w-full mx-auto flex-1 flex flex-col overflow-hidden px-2 sm:px-4 py-3">

        <!-- Alerts -->
        <?php if ($dbError !== null): ?>
            <div role="alert" class="mb-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs sm:text-sm text-amber-900 shrink-0">
                <strong>Database Notice:</strong> <?= e($dbError) ?>. Import <code class="bg-amber-100 px-1 py-0.5 rounded font-mono">database.sql</code> and check <code class="bg-amber-100 px-1 py-0.5 rounded font-mono">config.php</code>.
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div role="alert" class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800 shrink-0">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Chat Room Card -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm flex-1 flex flex-col overflow-hidden">

            <!-- Scrollable Message Feed -->
            <div id="chat-feed" data-latest-id="<?= $latestId ?>" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 bg-slate-50/60">
                <?php if (empty($messages)): ?>
                    <div id="empty-state" class="h-full flex flex-col items-center justify-center text-center py-12 text-slate-400">
                        <svg class="w-12 h-12 mb-3 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/>
                        </svg>
                        <p class="text-sm font-medium text-slate-600">No messages yet</p>
                        <p class="text-xs mt-1">Be the first to start the conversation!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <?php
                            $isOwn = ($currentUsername !== null && mb_strtolower($msg['username']) === mb_strtolower($currentUsername));
                            $initial = mb_strtoupper(mb_substr($msg['username'], 0, 1));
                            $avatarColor = getAvatarColor($msg['username']);
                            $timeLabel = date('H:i:s', strtotime($msg['created_at']));
                            $fullDate = date('M d, Y H:i:s', strtotime($msg['created_at']));
                        ?>
                        <div class="flex items-end gap-2.5 <?= $isOwn ? 'flex-row-reverse' : '' ?>" data-message-id="<?= (int) $msg['id'] ?>">
                            <!-- Avatar -->
                            <div class="w-8 h-8 rounded-full <?= e($avatarColor) ?> text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs" title="<?= e($msg['username']) ?>">
                                <?= e($initial) ?>
                            </div>

                            <!-- Bubble -->
                            <div class="max-w-[78%] sm:max-w-[70%] flex flex-col <?= $isOwn ? 'items-end' : 'items-start' ?>">
                                <div class="flex items-center gap-2 mb-1 px-1">
                                    <span class="text-xs font-semibold <?= $isOwn ? 'text-indigo-700' : 'text-slate-700' ?>">
                                        <?= e($msg['username']) ?><?= $isOwn ? ' (You)' : '' ?>
                                    </span>
                                    <time class="text-[11px] text-slate-400" title="<?= e($fullDate) ?>">
                                        <?= e($timeLabel) ?>
                                    </time>
                                </div>
                                <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed break-words shadow-xs <?= $isOwn
                                    ? 'bg-indigo-600 text-white rounded-br-sm'
                                    : 'bg-white text-slate-800 border border-slate-200 rounded-bl-sm' ?>">
                                    <?= nl2br(e($msg['content'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Bottom Input Bar (Nickname Selection OR Message Composer) -->
            <div class="border-t border-slate-200 bg-white p-3 sm:p-4 shrink-0">
                <?php if ($currentUsername === null): ?>
                    <!-- Step 1: Choose & Save Nickname in $_SESSION -->
                    <form action="index.php" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="set_nickname">

                        <div class="flex-1 relative">
                            <label for="username-input" class="sr-only">Choose your nickname</label>
                            <input type="text"
                                   id="username-input"
                                   name="username"
                                   maxlength="<?= MAX_USERNAME_LENGTH ?>"
                                   placeholder="Choose a nickname to join the chat..."
                                   required
                                   autofocus
                                   class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <button type="submit" class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-5 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                            <span>Join Chat</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Step 2: Instant Message Input Form (HTTP POST) -->
                    <form action="index.php" method="POST" id="message-form" class="flex items-center gap-2.5">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="send_message">

                        <label for="message-input" class="sr-only">Type your message</label>
                        <input type="text"
                               id="message-input"
                               name="content"
                               maxlength="<?= MAX_MESSAGE_LENGTH ?>"
                               placeholder="Write a message as <?= e($currentUsername) ?>..."
                               autocomplete="off"
                               required
                               autofocus
                               class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">

                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm px-5 py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                            <span>Send</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        const chatFeed = document.getElementById('chat-feed');
        const refreshBtn = document.getElementById('manual-refresh-btn');
        const refreshIcon = document.getElementById('refresh-icon');
        let currentLatestId = parseInt(chatFeed.dataset.latestId || '0', 10);
        let isFetching = false;

        function scrollToBottom(smooth = false) {
            chatFeed.scrollTo({
                top: chatFeed.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto'
            });
        }

        // Scroll to latest message immediately on initial page load
        scrollToBottom(false);

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        function formatMessageHtml(msg) {
            const safeUser = escapeHtml(msg.username);
            const safeInitial = escapeHtml(msg.initial);
            const safeTime = escapeHtml(msg.created_at);
            const safeFullDate = escapeHtml(msg.full_date);
            const safeContent = escapeHtml(msg.content).replace(/?
/g, '<br>');
            const safeColor = escapeHtml(msg.avatar_color);

            const rowClass = msg.is_own ? 'flex-row-reverse' : '';
            const colClass = msg.is_own ? 'items-end' : 'items-start';
            const nameClass = msg.is_own ? 'text-indigo-700' : 'text-slate-700';
            const youLabel = msg.is_own ? ' (You)' : '';
            const bubbleClass = msg.is_own
                ? 'bg-indigo-600 text-white rounded-br-sm'
                : 'bg-white text-slate-800 border border-slate-200 rounded-bl-sm';

            return `
                <div class="flex items-end gap-2.5 ${rowClass}" data-message-id="${msg.id}">
                    <div class="w-8 h-8 rounded-full ${safeColor} text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs" title="${safeUser}">
                        ${safeInitial}
                    </div>
                    <div class="max-w-[78%] sm:max-w-[70%] flex flex-col ${colClass}">
                        <div class="flex items-center gap-2 mb-1 px-1">
                            <span class="text-xs font-semibold ${nameClass}">${safeUser}${youLabel}</span>
                            <time class="text-[11px] text-slate-400" title="${safeFullDate}">${safeTime}</time>
                        </div>
                        <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed break-words shadow-xs ${bubbleClass}">
                            ${safeContent}
                        </div>
                    </div>
                </div>
            `;
        }

        async function refreshMessages(forceRender = false) {
            if (isFetching) return;
            isFetching = true;

            if (forceRender) {
                refreshIcon.classList.add('animate-spin');
            }

            try {
                const response = await fetch('fetch_messages.php', {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!response.ok) return;

                const data = await response.json();
                if (!data.ok) return;

                // Only update DOM if new messages arrived or manual refresh was clicked
                if (forceRender || data.latest_id !== currentLatestId) {
                    const wasNearBottom = (chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight) < 80;

                    if (data.messages.length === 0) {
                        chatFeed.innerHTML = `
                            <div id="empty-state" class="h-full flex flex-col items-center justify-center text-center py-12 text-slate-400">
                                <p class="text-sm font-medium text-slate-600">No messages yet</p>
                                <p class="text-xs mt-1">Be the first to start the conversation!</p>
                            </div>
                        `;
                    } else {
                        chatFeed.innerHTML = data.messages.map(formatMessageHtml).join('');
                    }

                    currentLatestId = data.latest_id;
                    chatFeed.dataset.latestId = String(currentLatestId);

                    if (wasNearBottom || forceRender) {
                        scrollToBottom(true);
                    }
                }
            } catch (err) {
                console.error('Auto-refresh error:', err);
            } finally {
                isFetching = false;
                setTimeout(() => refreshIcon.classList.remove('animate-spin'), 300);
            }
        }

        // Manual refresh button click
        refreshBtn.addEventListener('click', () => refreshMessages(true));

        // Poll lightweight JSON endpoint every 2.5 seconds without touching the input field
        setInterval(() => refreshMessages(false), 2500);
    </script>
</body>
</html>
