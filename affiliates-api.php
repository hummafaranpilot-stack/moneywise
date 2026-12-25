<?php
/**
 * CRM → Affiliates (admin only): the TopNotchAds affiliate accounts.
 *
 * GET                                   every affiliate (never the password hash), newest first
 * POST {action, id}                     action = approve | reject | block | unblock | delete
 * POST {action: "reset_password", id}   makes a new random password, returns it once (shown to the admin to send)
 * POST {action: "note", id, note}       admin's private note on the account
 * POST {action: "approve" | "terms", id, cycle: weekly|monthly, net: 0–15}   payout terms (asked when approving)
 * POST {action: "tg_code", id}   a one-time code (24 h) the admin posts as /link CODE in the affiliate's Telegram group
 * POST {action: "tg_unlink", id}  stops updates to that group
 * POST {action: "postback", id, url, eventUrl}   sets the affiliate's postback URLs (checked: http(s), public host)
 * POST {action: "postback_test", id, which: url|eventUrl, partial}   sends a test with sample values
 *
 * Statuses: pending → approved | rejected; approved ↔ blocked. Only pending or rejected accounts can be deleted.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

const AFF_FILE = 'affiliates.json';
function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }
function clean($a) { unset($a['passHash'], $a['tgLink'], $a['tgGroupCode']); return $a; }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $list = array_map('clean', db_read(AFF_FILE, []));
    usort($list, fn($a, $b) => strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? ''));
    echo json_encode(['affiliates' => $list]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'GET or POST');

// JSON only: a page on another site can't send this Content-Type without the browser asking first (CSRF guard).
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) fail(415, 'JSON only');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$id = (int) ($in['id'] ?? 0);
$action = (string) ($in['action'] ?? '');
if (!$id) fail(400, 'Missing affiliate id');
$allowed = [
    'approve' => ['pending', 'rejected'], 'reject' => ['pending'], 'block' => ['approved'], 'unblock' => ['blocked'],
    'delete' => ['pending', 'rejected'], 'reset_password' => null, 'note' => null, 'terms' => null, 'tg_code' => null, 'tg_unlink' => null,
];
// Postback URLs, set by the admin for the affiliate (affiliates only see them in their panel).
if ($action === 'postback' || $action === 'postback_test') {
    require_once __DIR__ . '/includes/aff-postbacks.php';
    $aff = null; foreach (db_read(AFF_FILE, []) as $x) if ((int) ($x['id'] ?? 0) === $id) $aff = $x;
    if (!$aff) fail(404, 'Affiliate not found');
    if ($action === 'postback') {
        $u = trim((string) ($in['url'] ?? '')); $eu = trim((string) ($in['eventUrl'] ?? ''));
        foreach ([$u, $eu] as $x) if ($x !== '' && (!preg_match('#^https?://\S+$#i', $x) || strlen($x) > 1000 || aff_public_target($x) === null))
            fail(400, 'Postback URLs must start with http(s)://, have no spaces and point to a public server (ports 80/443).');
        $res = null;
        db_update(AFF_FILE, function ($l) use ($id, $u, $eu, &$res) { foreach ($l as &$a) if ((int) ($a['id'] ?? 0) === $id) { $a['postback'] = ['url' => $u, 'eventUrl' => $eu, 'setAt' => gmdate('c')]; $res = $a; } unset($a); return $l; }) or fail(500, 'Could not save');
        echo json_encode(['ok' => true, 'affiliate' => clean($res)]);
        exit;
    }
    $which = ($in['which'] ?? '') === 'eventUrl' ? 'eventUrl' : 'url';
    $u = trim((string) ($aff['postback'][$which] ?? ''));
    if ($u === '') fail(400, 'Save a postback URL first.');
    $partial = !empty($in['partial']);
    $vals = ['{click_id}' => 'TEST_CLICK_ID', '{payout}' => '0.00', '{status}' => 'approved', '{event}' => $partial ? 'lead' : 'sale', '{offer_id}' => 'test', '{offer_name}' => 'Test offer', '{txid}' => 'test' . bin2hex(random_bytes(4)), '{currency}' => 'USD'];
    for ($i = 1; $i <= 5; $i++) $vals['{sub' . $i . '}'] = 'test_sub' . $i;
    $r = aff_send_and_log(strtr($u, array_map('rawurlencode', $vals)), $id, 'test:' . $vals['{event}'] . ':approved');
    echo json_encode(['ok' => true, 'result' => $r]);
    exit;
}
if (!array_key_exists($action, $allowed)) fail(400, 'Unknown action');

// Payout terms, set when approving (and changeable later): Weekly or Monthly, Net-0 to Net-15.
$terms = null;
if ($action === 'approve' || $action === 'terms') {
    $cycle = (string) ($in['cycle'] ?? 'weekly'); $net = $in['net'] ?? 7;
    if (!in_array($cycle, ['weekly', 'monthly'], true)) fail(400, 'Cycle must be weekly or monthly');
    if (!is_numeric($net) || (int) $net != $net || $net < 0 || $net > 15) fail(400, 'Net must be a whole number of days from 0 to 15');
    $terms = ['cycle' => $cycle, 'net' => (int) $net];
}
$plain = null; $err = null; $found = false; $result = null;
$ok = db_update(AFF_FILE, function ($list) use ($id, $action, $allowed, $in, $terms, &$plain, &$err, &$found, &$result) {
    foreach ($list as $i => &$a) {
        if ((int) ($a['id'] ?? 0) !== $id) continue;
        $found = true;
        $from = $allowed[$action];
        if ($from !== null && !in_array($a['status'] ?? '', $from, true)) { $err = 'Not possible while the account is ' . ($a['status'] ?? '?'); return $list; }
        $now = gmdate('c');
        switch ($action) {
            case 'approve': $a['status'] = 'approved'; $a['approvedAt'] = $now; $a['terms'] = $terms; break;
            case 'terms': $a['terms'] = $terms; break;
            case 'tg_code':
                $abc = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; $c = ''; for ($k = 0; $k < 8; $k++) $c .= $abc[random_int(0, strlen($abc) - 1)];
                $a['tgGroupCode'] = $c; $a['tgGroupCodeUntil'] = gmdate('c', time() + 86400); $plain = $c; break;
            case 'tg_unlink': unset($a['tgGroupId'], $a['tgGroupTitle'], $a['tgGroupAt']); break;
            case 'reject': $a['status'] = 'rejected'; $a['rejectedAt'] = $now; break;
            case 'block': $a['status'] = 'blocked'; $a['blockedAt'] = $now; break;
            case 'unblock': $a['status'] = 'approved'; unset($a['blockedAt']); break;
            case 'delete': unset($list[$i]); $result = ['deleted' => true]; return array_values($list);
            case 'reset_password':
                // Easy to read out and type: no 0/O, 1/l/I.
                $abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
                $plain = ''; for ($k = 0; $k < 12; $k++) $plain .= $abc[random_int(0, strlen($abc) - 1)];
                $a['passHash'] = password_hash($plain, PASSWORD_DEFAULT);
                $a['passwordResetAt'] = $now; unset($a['resetRequestedAt']);
                break;
            case 'note': $a['adminNote'] = mb_substr(trim((string) ($in['note'] ?? '')), 0, 1000); break;
        }
        $result = clean($a);
        return $list;
    }
    return $list;
});
if (!$ok) fail(500, 'Affiliates file could not be read; nothing was changed');
if (!$found) fail(404, 'Affiliate not found');
if ($err) fail(409, $err);
// Telegram updates for the affiliate (when they connected the bot).
$tgSent = false;
try {
    require_once __DIR__ . '/includes/telegram.php';
    require_once __DIR__ . '/includes/affiliates.php';
    if ($action === 'approve') {
        $t = aff_terms($result);
        $tgSent = tg_notify_aff($id, "✅ <b>Your TopNotchAds account is approved!</b>\n\nPayout terms: <b>" . tg_h($t['label']) . "</b> · $1,000 minimum.\nLog in, pick offers and message @TopNotchAdsSupport to get them approved.",
            [['Log in', 'https://topnotchads.com/login'], ['Browse offers', 'https://topnotchads.com/panel?p=offers']]);
    } elseif ($action === 'reset_password' && $plain !== null) {
        $tgSent = tg_notify_aff($id, "🔑 <b>Your TopNotchAds password was reset.</b>\n\nEmail: " . tg_h($result['email'] ?? '') . "\nNew password: <code>" . tg_h($plain) . "</code>\n\nYou can change it in Settings after you log in.",
            [['Log in', 'https://topnotchads.com/login']], true);
    } elseif ($action === 'terms') {
        $t = aff_terms($result);
        $tgSent = tg_notify_aff($id, "ℹ️ Your payout terms are now <b>" . tg_h($t['label']) . "</b>.", [['Finance', 'https://topnotchads.com/panel?p=finance']]);
    }
} catch (Throwable $e) {}
if ($action === 'tg_code') { echo json_encode(['ok' => true, 'affiliate' => $result, 'code' => $plain, 'bot' => (function () { require_once __DIR__ . '/includes/telegram.php'; return tg_config()['username'] ?? ''; })()]); exit; }
echo json_encode(['ok' => true, 'affiliate' => $result, 'telegram' => $tgSent] + ($plain !== null ? ['password' => $plain] : []));
