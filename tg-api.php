<?php
/**
 * CRM → Settings → Telegram bot (admin only).
 * GET                              status: set up?, bot username, webhook state, how many affiliates connected
 * POST {action: "save", token}     checks the token with Telegram (getMe), points the bot's webhook at
 *                                  https://topnotchads.com/tg-webhook.php with a secret, saves it in data/tg-bot.json
 * POST {action: "remove"}          stops the bot's webhook and forgets the token
 * The token is never sent back to the browser.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/telegram.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');
function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

$connected = count(array_filter(db_read('affiliates.json', []), fn($a) => !empty($a['tgChatId'])));
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $c = tg_config();
    $hook = !empty($c['token']) ? tg_call('getWebhookInfo') : null;
    echo json_encode(['ready' => tg_ready(), 'username' => $c['username'] ?? '', 'name' => $c['name'] ?? '', 'connected' => $connected,
        'webhook' => $hook && !empty($hook['ok']) ? ['url' => $hook['result']['url'] ?? '', 'pending' => $hook['result']['pending_update_count'] ?? 0, 'lastError' => $hook['result']['last_error_message'] ?? ''] : null]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'GET or POST');
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) fail(415, 'JSON only');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = (string) ($in['action'] ?? '');

if ($action === 'save') {
    $token = trim((string) ($in['token'] ?? ''));
    if (!preg_match('/^\d{5,15}:[A-Za-z0-9_-]{30,60}$/', $token)) fail(400, 'That does not look like a bot token (it looks like 123456789:AA...)');
    $me = tg_call('getMe', [], $token);
    if (empty($me['ok'])) fail(400, 'Telegram did not accept this token: ' . ($me['description'] ?? 'unknown error'));
    $secret = bin2hex(random_bytes(24));
    $hook = tg_call('setWebhook', ['url' => TG_WEBHOOK_URL, 'secret_token' => $secret, 'allowed_updates' => ['message'], 'drop_pending_updates' => true], $token);
    if (empty($hook['ok'])) fail(502, 'Could not connect the bot to topnotchads.com: ' . ($hook['description'] ?? 'unknown error'));
    db_write(TG_FILE, ['token' => $token, 'secret' => $secret, 'username' => $me['result']['username'] ?? '', 'name' => $me['result']['first_name'] ?? '', 'savedAt' => gmdate('c')]);
    echo json_encode(['ok' => true, 'username' => $me['result']['username'] ?? '', 'name' => $me['result']['first_name'] ?? '']);
    exit;
}
if ($action === 'remove') {
    if (tg_ready()) tg_call('deleteWebhook');
    db_write(TG_FILE, []);
    echo json_encode(['ok' => true]);
    exit;
}
fail(400, 'Unknown action');
