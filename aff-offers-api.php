<?php
/**
 * CRM → Affiliates (admin only): TopNotchAds offers and who may run them.
 *
 * GET                       every offer with its marketplace settings and how many affiliates run it,
 *                           plus every assignment (with offer name, payouts, affiliate name)
 * POST {action: "visibility", offerId, hidden, title}         show/hide an offer to affiliates, set its public name
 * POST {action: "assign", affId, offerId, margin, capDaily, capWeekly}   approve an offer for an affiliate
 *                           (again for the same pair = update it; a paused one becomes active again)
 * POST {action: "update", id, margin, capDaily, capWeekly}    change an assignment
 * POST {action: "pause" | "resume" | "remove", id}            stop / restart / take an offer away from an affiliate
 * POST {action: "request_approve", id, margin, capDaily, capWeekly}   approve an affiliate's Apply (assigns the offer)
 * POST {action: "request_reject", id}                         turn an Apply down
 *
 * The public link code of an assignment never changes, so the affiliate's links keep working after edits.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/affiliates.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

$offers = aff_offers_by_id();
$networks = networks_list();
$affs = [];
foreach (db_read('affiliates.json', []) as $a) $affs[(int) $a['id']] = $a;

$row = function ($as) use ($offers, $affs) {
    $o = $offers[$as['offerId']] ?? null;
    return $as + [
        'termsLabel' => (!empty($as['terms']) ? aff_terms(['terms' => $as['terms']]) : aff_terms($affs[(int) $as['affId']] ?? []))['label'],
        'offerName' => $o['name'] ?? $as['offerId'], 'offerPayout' => $o ? offer_payout_number($o) : 0,
        'affPayout' => $o ? aff_cpa($o, $as['margin']) : 0, 'offerExists' => (bool) $o,
        'affName' => $affs[(int) $as['affId']]['name'] ?? ('#' . $as['affId']), 'affStatus' => $affs[(int) $as['affId']]['status'] ?? '',
    ];
};

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $meta = aff_offer_meta(); $assign = aff_assignments();
    $count = [];
    foreach ($assign as $as) if (($as['status'] ?? '') === 'active') $count[$as['offerId']] = ($count[$as['offerId']] ?? 0) + 1;
    $list = [];
    foreach ($offers as $id => $o) {
        $list[] = ['id' => $id, 'name' => $o['name'] ?? $id, 'network' => $o['network'] ?? '', 'account' => $o['account'] ?? '',
            'payout' => offer_payout_number($o), 'runs' => aff_offer_runs($o, $networks),
            'trackable' => (bool) array_filter($o['params'] ?? [], fn($r) => in_array($r['val'] ?? '', ['{clickid}', '{fbclid}', '{gclid}', '{ttclid}'], true)),
            'hidden' => empty($meta[$id]['shown']), 'title' => (string) ($meta[$id]['title'] ?? ''), 'affiliates' => $count[$id] ?? 0];
    }
    usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    $reqs = array_map(fn($r) => $r + ['offerName' => $offers[$r['offerId']]['name'] ?? $r['offerId'], 'offerPayout' => isset($offers[$r['offerId']]) ? offer_payout_number($offers[$r['offerId']]) : 0,
        'affName' => $affs[(int) $r['affId']]['name'] ?? ('#' . $r['affId']), 'affTelegram' => $affs[(int) $r['affId']]['telegram'] ?? '',
        'affTerms' => aff_terms($affs[(int) $r['affId']] ?? [])], aff_requests());
    usort($reqs, fn($a, $b) => strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? ''));
    echo json_encode(['offers' => $list, 'assignments' => array_map($row, $assign), 'requests' => $reqs, 'defaultMargin' => AFF_DEFAULT_MARGIN]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'GET or POST');

// JSON only: a page on another site can't send this Content-Type without the browser asking first (CSRF guard).
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) fail(415, 'JSON only');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = (string) ($in['action'] ?? '');
// Caps: empty = no cap, else a whole number ≥ 1 (0 or junk is an error, never silently "no cap").
$capIn = function ($k) use ($in) {
    $v = $in[$k] ?? null;
    if ($v === null || $v === '') return null;
    if (!preg_match('/^\d+$/', (string) $v) || (int) $v < 1) fail(400, 'Caps must be whole numbers of at least 1, or empty');
    return (int) $v;
};
// The offer can be run by an affiliate: exists, running, has a payout, and its link carries a click id.
$canRun = function ($oid) use ($offers, $networks) {
    $o = $offers[$oid] ?? null;
    if (!$o) fail(404, 'Offer not found');
    if (!aff_offer_runs($o, $networks)) fail(409, 'This offer is not running (offer or its network is off)');
    if (offer_payout_number($o) <= 0) fail(409, 'This offer has no payout set in the CRM; set it first');
    $click = false;
    foreach ($o['params'] ?? [] as $r) if (in_array($r['val'] ?? '', ['{clickid}', '{fbclid}', '{gclid}', '{ttclid}'], true)) $click = true;
    if (!$click) fail(409, 'This offer\'s link has no click id parameter (Link Builder), so its sales could not be matched');
};
// Payout terms of this offer for the affiliate: cycle weekly|monthly + net 0–15; not given = the affiliate's own terms.
$termsIn = function ($affId) use ($in, $affs) {
    if (!isset($in['cycle']) || $in['cycle'] === '') { $t = aff_terms($affs[(int) $affId] ?? []); return ['cycle' => $t['cycle'], 'net' => $t['net']]; }
    if (!in_array($in['cycle'], ['weekly', 'monthly'], true)) fail(400, 'Cycle must be weekly or monthly');
    $n = $in['net'] ?? 7;
    if (!is_numeric($n) || (int) $n != $n || $n < 0 || $n > 15) fail(400, 'Net must be 0 to 15 days');
    return ['cycle' => $in['cycle'], 'net' => (int) $n];
};
$margin = function () use ($in) {
    $m = $in['margin'] ?? AFF_DEFAULT_MARGIN;
    if (!is_numeric($m) || $m < 0 || $m > 90) fail(400, 'Margin must be a number from 0 to 90');
    return round((float) $m, 2);
};

if ($action === 'visibility') {
    $oid = (string) ($in['offerId'] ?? '');
    if (!isset($offers[$oid])) fail(404, 'Offer not found');
    $title = mb_substr(trim((string) ($in['title'] ?? '')), 0, 80);
    db_update(AFF_OFFERS_FILE, function ($m) use ($oid, $in, $title) {
        // Listed to affiliates only when turned on (off by default, so internal names never show by accident).
        $m[$oid] = ['shown' => empty($in['hidden']), 'title' => $title];
        if (!$m[$oid]['shown'] && $title === '') unset($m[$oid]);
        return $m;
    }) or fail(500, 'Could not save');
    echo json_encode(['ok' => true]);
    exit;
}

// Approving an affiliate's Apply is an assign of that offer to them; the request is closed after it.
$reqId = null;
if ($action === 'request_approve' || $action === 'request_reject') {
    $reqId = (string) ($in['id'] ?? ''); $req = null;
    foreach (aff_requests() as $r) if (($r['id'] ?? '') === $reqId) $req = $r;
    if (!$req) fail(404, 'Request not found');
    if (($req['status'] ?? '') !== 'pending') fail(409, 'This request was already ' . ($req['status'] ?? 'handled'));
    if ($action === 'request_reject') {
        db_update(AFF_REQUESTS_FILE, function ($l) use ($reqId) { foreach ($l as &$r) if (($r['id'] ?? '') === $reqId) { $r['status'] = 'rejected'; $r['decidedAt'] = gmdate('c'); } unset($r); return $l; }) or fail(500, 'Could not save');
        try {
            require_once __DIR__ . '/includes/telegram.php';
            if (isset($offers[$req['offerId']])) tg_notify_aff((int) $req['affId'], "ℹ️ Your request for <b>" . tg_h(aff_offer_title($offers[$req['offerId']], aff_offer_meta())) . "</b> was not approved this time. Message @TopNotchAdsSupport for details.");
        } catch (Throwable $e) {}
        echo json_encode(['ok' => true]);
        exit;
    }
    $in['affId'] = $req['affId']; $in['offerId'] = $req['offerId'];
    $action = 'assign';
}

if ($action === 'assign') {
    $affId = (int) ($in['affId'] ?? 0); $oid = (string) ($in['offerId'] ?? '');
    if (!isset($affs[$affId])) fail(404, 'Affiliate not found');
    if (($affs[$affId]['status'] ?? '') !== 'approved') fail(409, 'Approve the affiliate first');
    $canRun($oid);
    $m = $margin(); $cd = $capIn('capDaily'); $cw = $capIn('capWeekly'); $tt = $termsIn($affId);
    $saved = null;
    db_update(AFF_ASSIGN_FILE, function ($l) use ($affId, $oid, $m, $cd, $cw, $tt, &$saved) {
        $now = gmdate('c');
        foreach ($l as &$as) if ((int) $as['affId'] === $affId && $as['offerId'] === $oid) {
            $as = array_merge($as, ['margin' => $m, 'capDaily' => $cd, 'capWeekly' => $cw, 'terms' => $tt, 'status' => 'active', 'updatedAt' => $now]);
            $saved = $as; return $l;
        }
        unset($as);
        $saved = ['id' => 'as_' . bin2hex(random_bytes(5)), 'affId' => $affId, 'offerId' => $oid, 'code' => aff_new_code($l),
            'margin' => $m, 'capDaily' => $cd, 'capWeekly' => $cw, 'terms' => $tt, 'status' => 'active', 'createdAt' => $now, 'updatedAt' => $now];
        $l[] = $saved;
        return $l;
    }) or fail(500, 'Could not save');
    // Close the request: this one, or any pending Apply of this affiliate for this offer (assigned from the profile instead).
    db_update(AFF_REQUESTS_FILE, function ($l) use ($reqId, $affId, $oid) {
        foreach ($l as &$r) if (($reqId && ($r['id'] ?? '') === $reqId) || (($r['status'] ?? '') === 'pending' && (int) $r['affId'] === $affId && $r['offerId'] === $oid)) { $r['status'] = 'approved'; $r['decidedAt'] = gmdate('c'); }
        unset($r); return $l;
    });
    // Telegram: tell the affiliate the offer is approved, with their CPA and a link to Link Builder.
    $tgSent = false;
    try {
        require_once __DIR__ . '/includes/telegram.php';
        $o = $offers[$oid];
        $tgSent = tg_notify_aff($affId, "🎯 <b>New offer approved: " . tg_h(aff_offer_title($o, aff_offer_meta())) . "</b>\n\n"
            . "Offer ID: <code>" . tg_h(aff_pub_id($oid)) . "</code>\n"
            . "Your CPA: <b>$" . number_format(aff_cpa($o, $m), 2) . "</b>\n"
            . "Allowed country: 🇺🇸 United States\n"
            . "Payout terms: <b>" . tg_h(aff_terms(['terms' => $tt])['label']) . "</b>\n"
            . "Daily cap: " . ($cd ? $cd . " sales" : 'no cap') . ($cw ? "\nWeekly cap: " . $cw . " sales" : '') . "\n"
            . "Restriction: <b>" . tg_h(AFF_RESTRICTION) . "</b>\n\n"
            . "Visit your Dashboard, build your tracking link and start sending traffic.",
            [['Open Dashboard', 'https://topnotchads.com/panel']]);
    } catch (Throwable $e) {}
    echo json_encode(['ok' => true, 'assignment' => $row($saved), 'telegram' => $tgSent]);
    exit;
}

if (in_array($action, ['update', 'pause', 'resume', 'remove'], true)) {
    $id = (string) ($in['id'] ?? '');
    $m = $action === 'update' ? $margin() : null;
    $cd = $action === 'update' ? $capIn('capDaily') : null; $cw = $action === 'update' ? $capIn('capWeekly') : null;
    $tt = null;
    if ($action === 'update' && isset($in['cycle']) && $in['cycle'] !== '') { $cur0 = null; foreach (aff_assignments() as $x) if (($x['id'] ?? '') === $id) $cur0 = $x; $tt = $termsIn($cur0['affId'] ?? 0); }
    // Resuming needs an approved affiliate and an offer that can still run.
    if ($action === 'resume') {
        $cur = null; foreach (aff_assignments() as $x) if (($x['id'] ?? '') === $id) $cur = $x;
        if (!$cur) fail(404, 'Assignment not found');
        if (($affs[(int) $cur['affId']]['status'] ?? '') !== 'approved') fail(409, 'The affiliate is not approved');
        $canRun($cur['offerId']);
    }
    $saved = null; $found = false;
    db_update(AFF_ASSIGN_FILE, function ($l) use ($id, $action, $m, $cd, $cw, $tt, &$saved, &$found) {
        foreach ($l as $i => $as) {
            if (($as['id'] ?? '') !== $id) continue;
            $found = true;
            if ($action === 'remove') { array_splice($l, $i, 1); return $l; }
            if ($action === 'update') { $as['margin'] = $m; $as['capDaily'] = $cd; $as['capWeekly'] = $cw; if ($tt) $as['terms'] = $tt; }
            if ($action === 'pause') $as['status'] = 'paused';
            if ($action === 'resume') $as['status'] = 'active';
            $as['updatedAt'] = gmdate('c');
            $l[$i] = $saved = $as;
            return $l;
        }
        return $l;
    }) or fail(500, 'Could not save');
    if (!$found) fail(404, 'Assignment not found');
    echo json_encode(['ok' => true] + ($saved ? ['assignment' => $row($saved)] : ['removed' => true]));
    exit;
}

fail(400, 'Unknown action');
