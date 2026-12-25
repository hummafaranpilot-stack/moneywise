<?php
/**
 * CRM → Affiliates (admin only): the TopNotchAds affiliate accounts.
 *
 * GET                                   every affiliate (never the password hash), newest first
 * POST {action, id}                     action = approve | reject | block | unblock | delete
 * POST {action: "reset_password", id}   makes a new random password, returns it once (shown to the admin to send)
 * POST {action: "note", id, note}       admin's private note on the account
 * POST {action: "approve" | "terms", id, cycle: weekly|monthly, net: 0–15}   payout terms (asked when approving)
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
function clean($a) { unset($a['passHash']); return $a; }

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
    'delete' => ['pending', 'rejected'], 'reset_password' => null, 'note' => null, 'terms' => null,
];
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
echo json_encode(['ok' => true, 'affiliate' => $result] + ($plain !== null ? ['password' => $plain] : []));
