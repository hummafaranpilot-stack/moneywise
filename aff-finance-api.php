<?php
/**
 * CRM → Affiliates → Finance (admin only): what every TopNotchAds affiliate earned, was paid and is owed,
 * plus our margin on their traffic.
 *
 * GET                                       every affiliate with a summary (see aff_finance) and their payment details
 * GET ?aff=ID                               one affiliate's weeks and payouts
 * POST {action: "mark_paid", affId, amount, method, ref, note}   records a payout (paid now)
 * POST {action: "delete_payout", id}        removes a payout recorded by mistake
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/affiliates.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');
function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

$affs = [];
foreach (db_read('affiliates.json', []) as $a) $affs[(int) $a['id']] = $a;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ledger = aff_ledger(); $payouts = db_read(AFF_PAYOUTS_FILE, []);
    if (isset($_GET['aff'])) {
        $id = (int) $_GET['aff'];
        if (!isset($affs[$id])) fail(404, 'Affiliate not found');
        echo json_encode(['finance' => aff_finance($id, $ledger, $payouts, aff_terms($affs[$id]))]);
        exit;
    }
    // Our margin = what the network pays us minus the affiliate's payout, approved sales only.
    $margin = []; $netAll = 0.0; $affAll = 0.0;
    foreach ($ledger as $r) {
        if (($r['kind'] ?? '') !== 'sale' || ($r['status'] ?? '') !== 'approved') continue;
        $id = (int) $r['affId'];
        $margin[$id] = ($margin[$id] ?? 0) + (float) $r['offerPayout'] - (float) $r['payout'];
        $netAll += (float) $r['offerPayout']; $affAll += (float) $r['payout'];
    }
    $list = [];
    foreach ($affs as $id => $a) {
        if (!in_array($a['status'] ?? '', ['approved', 'blocked'], true)) continue;
        $f = aff_finance($id, $ledger, $payouts, aff_terms($a));
        unset($f['weeks']);
        $f['payouts'] = array_slice($f['payouts'], 0, 5);
        $list[] = ['id' => $id, 'name' => $a['name'] ?? '', 'email' => $a['email'] ?? '', 'telegram' => $a['telegram'] ?? '', 'status' => $a['status'],
            'payment' => $a['payment'] ?? null, 'margin' => round($margin[$id] ?? 0, 2)] + $f;
    }
    usort($list, fn($x, $y) => [$y['due'], $y['balance']] <=> [$x['due'], $x['balance']]);
    echo json_encode(['affiliates' => $list, 'min' => AFF_MIN_PAYOUT,
        'totals' => ['network' => round($netAll, 2), 'affiliates' => round($affAll, 2), 'margin' => round($netAll - $affAll, 2)]]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'GET or POST');
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) fail(415, 'JSON only');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = (string) ($in['action'] ?? '');

if ($action === 'mark_paid') {
    $id = (int) ($in['affId'] ?? 0);
    if (!isset($affs[$id])) fail(404, 'Affiliate not found');
    $amount = $in['amount'] ?? '';
    if (!is_numeric($amount) || (float) $amount <= 0 || (float) $amount > 10000000) fail(400, 'Amount must be a positive number');
    $method = in_array($in['method'] ?? '', ['wire', 'usdt', 'other'], true) ? $in['method'] : 'other';
    $row = ['id' => 'po_' . bin2hex(random_bytes(5)), 'affId' => $id, 'affName' => (string) ($affs[$id]['name'] ?? ''), 'amount' => round((float) $amount, 2), 'method' => $method,
        'ref' => mb_substr(trim((string) ($in['ref'] ?? '')), 0, 200), 'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 500), 'paidAt' => gmdate('c')];
    db_update(AFF_PAYOUTS_FILE, function ($l) use ($row) { $l[] = $row; return $l; }) or fail(500, 'Could not save');
    $tgSent = false;
    try {
        require_once __DIR__ . '/includes/telegram.php';
        $tgSent = tg_notify_aff($id, "💸 <b>Payout sent: $" . number_format($row['amount'], 2) . "</b>\nMethod: " . strtoupper($row['method']) . ($row['ref'] !== '' ? "\nReference: <code>" . tg_h($row['ref']) . "</code>" : '') . "\n\nThank you for running with TopNotchAds!",
            [['Finance', 'https://topnotchads.com/panel?p=finance']]);
    } catch (Throwable $e) {}
    echo json_encode(['ok' => true, 'payout' => $row, 'telegram' => $tgSent]);
    exit;
}
if ($action === 'delete_payout') {
    $pid = (string) ($in['id'] ?? ''); $found = false;
    db_update(AFF_PAYOUTS_FILE, function ($l) use ($pid, &$found) {
        $n = array_values(array_filter($l, fn($p) => ($p['id'] ?? '') !== $pid)); $found = count($n) !== count($l); return $n;
    }) or fail(500, 'Could not save');
    if (!$found) fail(404, 'Payout not found');
    echo json_encode(['ok' => true]);
    exit;
}
fail(400, 'Unknown action');
