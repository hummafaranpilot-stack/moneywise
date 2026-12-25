<?php
/**
 * TopNotchAds Telegram bot: updates to affiliates instead of emails (account approved, offer approved,
 * new password, payout sent). The admin pastes the bot token in CRM → Settings; it is kept in data/tg-bot.json
 * (gitignored, web-denied) with the webhook secret.
 *
 * Bots can only message people who pressed Start, so each affiliate connects once: the panel's
 * "Connect Telegram" opens t.me/<bot>?start=<their link code>, tg-webhook.php gets the /start and saves the chat id.
 */
require_once __DIR__ . '/db.php';

const TG_FILE = 'tg-bot.json';
const TG_WEBHOOK_URL = 'https://topnotchads.com/tg-webhook.php';

function tg_config() { $c = db_read(TG_FILE, []); return is_array($c) ? $c : []; }
function tg_ready() { $c = tg_config(); return !empty($c['token']) && !empty($c['username']); }

/** A call to the Bot API. Returns the decoded answer (['ok' => bool, ...]). */
function tg_call($method, $params = [], $token = null) {
    $token = $token ?? (tg_config()['token'] ?? '');
    if ($token === '' || !function_exists('curl_init')) return ['ok' => false, 'description' => 'Bot not set up'];
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/' . $method);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
    $body = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    $j = is_string($body) ? json_decode($body, true) : null;
    return is_array($j) ? $j : ['ok' => false, 'description' => $err ?: 'No answer from Telegram'];
}

/** Escapes text for Telegram's HTML mode. */
function tg_h($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Sends a message (HTML) with optional link buttons [[label, url], ...]. */
function tg_send($chatId, $html, $buttons = []) {
    $p = ['chat_id' => $chatId, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
    if ($buttons) $p['reply_markup'] = ['inline_keyboard' => array_map(fn($b) => [['text' => $b[0], 'url' => $b[1]]], $buttons)];
    return tg_call('sendMessage', $p);
}

/** Sends to one affiliate when they connected Telegram. Never throws; returns true when Telegram took it. */
function tg_notify_aff($affId, $html, $buttons = []) {
    try {
        if (!tg_ready()) return false;
        foreach (db_read('affiliates.json', []) as $a) {
            if ((int) ($a['id'] ?? 0) !== (int) $affId) continue;
            if (empty($a['tgChatId'])) return false;
            return !empty(tg_send($a['tgChatId'], $html, $buttons)['ok']);
        }
    } catch (Throwable $e) {}
    return false;
}

/** The affiliate's personal "connect" link (makes their link code on first use). */
function tg_connect_link($affId) {
    if (!tg_ready()) return null;
    $code = null;
    db_update('affiliates.json', function ($l) use ($affId, &$code) {
        foreach ($l as &$a) if ((int) ($a['id'] ?? 0) === (int) $affId) {
            if (empty($a['tgLink'])) $a['tgLink'] = bin2hex(random_bytes(12));
            $code = $a['tgLink'];
        }
        unset($a);
        return $l;
    });
    return $code ? 'https://t.me/' . tg_config()['username'] . '?start=' . $code : null;
}
