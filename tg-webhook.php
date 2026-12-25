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
if (!is_array($m)) exit;
$chat = $m['chat']['id'];
$text = trim((string) ($m['text'] ?? ''));
$support = '@TopNotchAdsSupport';

// In a group: "/link CODE" (code from CRM → Affiliates → the affiliate → Telegram group) links this group to that
// affiliate. Only a group admin's message counts, the code works once and for 24 hours.
if (in_array($m['chat']['type'] ?? '', ['group', 'supergroup'], true)) {
    if (!preg_match('/^\/link(?:@\w+)?\s+([A-Z0-9]{8})$/i', $text, $mm)) exit;
    $code = strtoupper($mm[1]);
    $member = tg_call('getChatMember', ['chat_id' => $chat, 'user_id' => $m['from']['id'] ?? 0]);
    if (!in_array($member['result']['status'] ?? '', ['creator', 'administrator'], true)) { tg_send($chat, '⛔ Only a group admin can link this group.'); exit; }
    $who = null;
    db_update('affiliates.json', function ($l) use ($code, $chat, $m, &$who) {
        foreach ($l as &$a) {
            if (empty($a['tgGroupCode']) || !hash_equals((string) $a['tgGroupCode'], $code)) continue;
            if (strtotime((string) ($a['tgGroupCodeUntil'] ?? '')) < time()) continue;
            $a['tgGroupId'] = $chat; $a['tgGroupTitle'] = (string) ($m['chat']['title'] ?? ''); $a['tgGroupAt'] = gmdate('c');
            unset($a['tgGroupCode'], $a['tgGroupCodeUntil']);
            $who = $a;
        }
        unset($a);
        return $l;
    });
    if ($who) tg_send($chat, "✅ <b>Group linked</b> to " . tg_h($who['name']) . " (affiliate #" . (int) $who['id'] . ").\n\nTopNotchAds updates for this account will be posted here: approved offers, payout terms and payouts.");
    else tg_send($chat, '⚠️ This code is wrong or expired. Get a new one in the CRM.');
    exit;
}
if (($m['chat']['type'] ?? '') !== 'private') exit;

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
