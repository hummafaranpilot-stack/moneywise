<?php
/**
 * Telegram → TopNotchAds bot webhook (https://topnotchads.com/tg-webhook.php), set by CRM → Settings → Telegram bot.
 * Only Telegram knows the secret header. Handles /start <link code> from an affiliate's "Connect Telegram" button:
 * saves their chat id so updates reach them. Anything else gets a short help answer.
 */
require_once __DIR__ . '/includes/telegram.php';
header('Content-Type: application/json');

$cfg = tg_config();
$given = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if (empty($cfg['secret']) || !hash_equals($cfg['secret'], $given)) { http_response_code(403); echo '{}'; exit; }

$u = json_decode((string) file_get_contents('php://input'), true);
$m = $u['message'] ?? null;
echo '{}';   // Telegram only needs a 200
if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
if (!is_array($m) || ($m['chat']['type'] ?? '') !== 'private') exit;

$chat = $m['chat']['id'];
$text = trim((string) ($m['text'] ?? ''));
$support = '@TopNotchAdsSupport';

if (preg_match('/^\/start(?:\s+([a-f0-9]{24}))?$/', $text, $mm)) {
    $code = $mm[1] ?? '';
    $who = null;
    // Who is this: the personal link code from "Connect Telegram", else the Telegram username they gave at signup
    // (only one account may have it, and only the owner of that username can press Start from it).
    $tgName = strtolower((string) ($m['from']['username'] ?? ''));
    db_update('affiliates.json', function ($l) use ($code, $chat, $m, $tgName, &$who) {
        $pick = null;
        if ($code !== '') foreach ($l as $i => $a) if (!empty($a['tgLink']) && hash_equals((string) $a['tgLink'], $code)) $pick = $i;
        if ($pick === null && $tgName !== '') {
            $hits = [];
            foreach ($l as $i => $a) if (strtolower(ltrim((string) ($a['telegram'] ?? ''), '@')) === $tgName && in_array($a['status'] ?? '', ['pending', 'approved'], true)) $hits[] = $i;
            if (count($hits) === 1) $pick = $hits[0];
        }
        if ($pick === null) return $l;
        $l[$pick]['tgChatId'] = $chat;
        $l[$pick]['tgUser'] = $tgName !== '' ? '@' . ($m['from']['username'] ?? '') : '';
        $l[$pick]['tgConnectedAt'] = gmdate('c');
        $who = $l[$pick];
        return $l;
    });
    if ($who) {
        $st = $who['status'] ?? '';
        tg_send($chat, "✅ <b>Connected!</b>\nHi " . tg_h(strtok((string) $who['name'], ' ')) . ", you will get your TopNotchAds updates here: account, approved offers, passwords and payouts."
            . ($st === 'pending' ? "\n\nYour account is <b>under review</b>. We will message you here once it is approved." : ''),
            [['Open your panel', 'https://topnotchads.com/panel']]);
    } else {
        tg_send($chat, "👋 Welcome to <b>TopNotchAds</b>, a performance CPA network.\n\nWe could not find an account with your Telegram username. Open your panel → Settings → <b>Connect Telegram</b> (or make sure the Telegram username in your account is this one), then press Start again.\nQuestions? Message " . $support . '.',
            [['Join TopNotchAds', 'https://topnotchads.com/signup'], ['Log in', 'https://topnotchads.com/login']]);
    }
    exit;
}
tg_send($chat, "This bot only sends your TopNotchAds updates. For help, message " . $support . '.');
