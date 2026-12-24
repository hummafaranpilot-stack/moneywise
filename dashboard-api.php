<?php
/**
 * CRM Dashboard data, all in New York time.
 *
 * GET ?range=today|yesterday|this_week|last_week|7d|30d   (weeks run Monday to Sunday)
 * Returns KPIs for the range and the same-length period before it, a chart series
 * (hours for a single day, days otherwise), top offers, favourites with caps,
 * latest conversions and clicks, and alerts.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/postbacks.php';
require_once __DIR__ . '/includes/network-hold.php';
require_once __DIR__ . '/includes/bots.php';
require_login_api();
no_cache_headers();

header('Content-Type: application/json');

const DASH_TZ = 'America/New_York';
$tz = new DateTimeZone(DASH_TZ);
// Conversions count only from the Settings date (includes/postbacks.php).
$convFromTs = conv_count_from_ts();
$S = app_settings();
$now = new DateTimeImmutable('now', $tz);
$today = $now->setTime(0, 0);
$monday = $today->modify('-' . ((int) $today->format('N') - 1) . ' days');

$range = $_GET['range'] ?? 'today';
switch ($range) {
    case 'yesterday': $start = $today->modify('-1 day'); $end = $today; break;
    case 'this_week': $start = $monday; $end = $now; break;
    case 'last_week': $start = $monday->modify('-7 days'); $end = $monday; break;
    case '7d':        $start = $today->modify('-6 days'); $end = $now; break;
    case '30d':       $start = $today->modify('-29 days'); $end = $now; break;
    // Any span (public stats API): from/to as YYYY-MM-DD in New York, both days included; no from = since the first record.
    // all = everything since the first click or postback ever recorded.
    case 'custom':
    case 'all':
        $first = null;
        foreach (['clicks-log.json', 'postbacks.json'] as $f) { $l = db_read($f, []); if ($l && !empty($l[0]['ts']) && (!$first || $l[0]['ts'] < $first)) $first = $l[0]['ts']; }
        $firstDay = $first ? (new DateTimeImmutable($first))->setTimezone($tz)->setTime(0, 0) : $today;
        $okD = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v);
        $start = $range === 'custom' && $okD($_GET['from'] ?? '') ? new DateTimeImmutable($_GET['from'] . ' 00:00', $tz) : $firstDay;
        if ($start < $firstDay) $start = $firstDay;
        $end = $range === 'custom' && $okD($_GET['to'] ?? '') ? (new DateTimeImmutable($_GET['to'] . ' 00:00', $tz))->modify('+1 day') : $now;
        if ($end > $now) $end = $now;
        if ($start > $end) $start = $end->setTime(0, 0);
        break;
    default:          $range = 'today'; $start = $today; $end = $now;
}
// Period to compare with: same length right before (this week so far vs last week up to the same moment).
$fullLen = [
    'today' => 86400, 'yesterday' => 86400, 'this_week' => 7 * 86400, 'last_week' => 7 * 86400, '7d' => 7 * 86400, '30d' => 30 * 86400,
][$range] ?? max(86400, $end->getTimestamp() - $start->getTimestamp());
$s0 = $start->getTimestamp(); $e0 = $end->getTimestamp();
$ps = $s0 - $fullLen; $pe = $e0 - $fullLen;
// Calendar ranges keep DST-correct boundaries for the previous period.
if ($range === 'today' || $range === 'yesterday') { $ps = $start->modify('-1 day')->getTimestamp(); $pe = $ps + ($e0 - $s0); }
if ($range === 'this_week' || $range === 'last_week') { $ps = $start->modify('-7 days')->getTimestamp(); $pe = $ps + ($e0 - $s0); }

$byDay = $range !== 'today' && $range !== 'yesterday';
function bucket_key($ts, $byDay, $tz) {
    $d = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    return $byDay ? $d->format('Y-m-d') : $d->format('G');
}

// ---------- data ----------
$offers = array_values(array_filter(db_read('offers.json', []), fn($o) => empty($o['deleted'])));
$offersById = [];
foreach ($offers as $o) $offersById[$o['id']] = $o;
$networks = networks_list();
$clicks = db_read('clicks-log.json', []);
// Bots were redirected but are not valid clicks: they get counted apart (see includes/bots.php).
foreach ($clicks as &$c) { if (!empty($c['valid']) && ($b = click_bot($c))) { $c['valid'] = false; $c['_bot'] = $b; } }
unset($c);
// Source filter: own = our own traffic, aff = TopNotchAds affiliates' traffic (click ids "tna…"), else both.
$src = in_array($_GET['source'] ?? '', ['own', 'aff'], true) ? $_GET['source'] : '';
$srcOk = fn($cid) => $src === '' || ($src === 'aff') === (strpos((string) $cid, 'tna') === 0);
if ($src !== '') $clicks = array_values(array_filter($clicks, fn($c) => ($src === 'aff') === !empty($c['aff'])));
$clickById = [];
foreach ($clicks as $c) { if (($c['s2'] ?? '') !== '') $clickById[$c['s2']] = $c; }

// Conversions: one per transaction id (else click id), latest status wins, dated by the first postback.
$conversions = [];
foreach (db_read('postbacks.json', []) as $i => $pb) {
    $p = $pb['params'] ?? [];
    $status = status_name($p['status'] ?? '');
    $txid = (string) ($p['txid'] ?? '');
    if ($status === null && $txid === '') continue;
    if (postback_event($p) !== null) continue;   // partial events (lead, bundle) are not conversions
    $cid = postback_click_id($p);
    if (!$srcOk($cid)) continue;
    $key = $txid !== '' ? 'tx:' . $txid : ($cid !== '' ? 'click:' . $cid : 'row:' . $i);
    $click = $clickById[$cid] ?? null;
    // The offer comes from our click; the postback's offer= is only a fallback (a network-wide postback
    // fires for every offer of the network with the same URL, so its offer= can name another offer).
    $offerId = (string) ($click['offerId'] ?? '');
    if ($offerId === '' || !isset($offersById[$offerId])) $offerId = (string) ($p['offer'] ?? '') ?: $offerId;
    $conversions[$key] = [
        'ts' => $conversions[$key]['ts'] ?? $pb['ts'],
        'lastTs' => $pb['ts'],
        'status' => $status ?? 'unknown',
        // No payout in the postback (some networks only send the click id): keep an earlier one, else the offer's payout.
        'payout' => is_numeric($p['payout'] ?? null) ? (float) $p['payout'] : ($conversions[$key]['payout'] ?? offer_payout_number($offersById[$offerId] ?? [])),
        'offerId' => $offerId,
        'city' => $click['city'] ?? ($p['city'] ?? ''),
        'region' => $click['region'] ?? ($p['region'] ?? ''),
        'matched' => (bool) $click,
        'clickid' => $cid, 'txid' => $txid,
        'admin' => !empty($conversions[$key]['admin']) || !empty($p['manual']) || !empty($p['edited']),
    ];
}
foreach ($conversions as &$c) $c['review'] = conversion_needs_review($c['ts'], $c['matched'], $c['admin']);
unset($c);
$conversions = array_values($conversions);
// Last postback of any age, for the "no postback" alert; then drop conversions before the count start.
$lastPostbackTs = null;
foreach ($conversions as $c) { if (!$lastPostbackTs || $c['lastTs'] > $lastPostbackTs) $lastPostbackTs = $c['lastTs']; }
$allConversions = $conversions;   // every one, for the Latest conversions list
// Needs review (matched no click, not checked by the admin yet): listed in Latest conversions only, counted nowhere.
$conversions = array_values(array_filter($conversions, fn($c) => strtotime($c['ts']) >= $convFromTs && !$c['review']));

// ---------- totals ----------
function empty_totals() {
    return ['clicks' => 0, 'valid' => 0, 'blocked' => 0, 'bots' => 0, 'conv' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0,
            'approvedUsd' => 0.0, 'pendingUsd' => 0.0];
}
function add_click(&$t, $c) { $t['clicks']++; if (!empty($c['_bot'])) $t['bots']++; elseif (!empty($c['valid'])) $t['valid']++; else $t['blocked']++; }
function add_conv(&$t, $c) {
    $t['conv']++;
    if ($c['status'] === 'approved') { $t['approved']++; $t['approvedUsd'] += $c['payout']; }
    elseif ($c['status'] === 'pending' || $c['status'] === 'hold' || $c['status'] === 'unknown') { $t['pending']++; $t['pendingUsd'] += $c['payout']; }
    elseif ($c['status'] === 'declined') $t['declined']++;
}

$cur = empty_totals(); $prev = empty_totals();
$series = [];
if ($byDay) { for ($d = $start; $d->getTimestamp() < $e0; $d = $d->modify('+1 day')) $series[$d->format('Y-m-d')] = ['valid' => 0, 'invalid' => 0, 'conv' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'approvedUsd' => 0.0]; }
else { for ($h = 0; $h < 24; $h++) $series[(string) $h] = ['valid' => 0, 'invalid' => 0, 'conv' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'approvedUsd' => 0.0]; }

$offerStats = [];
$blockedReasons = [];
$todayTs = $today->getTimestamp(); $mondayTs = $monday->getTimestamp(); $nowTs = $now->getTimestamp();
$threeDaysTs = $nowTs - 3 * 86400;
// An offer's payout as a number ("$150" → 150): the revenue of an approved sale whose postback had no payout.
$offerPayout = function ($id) use (&$offersById) { return preg_match('/\d+(?:\.\d+)?/', (string) ($offersById[$id]['payout'] ?? ''), $m) ? (float) $m[0] : 0.0; };
$weekBalDays = []; // per NY weekday (0 = Monday): approved revenue, total and per offer
$weekBal = []; // per offer: approved revenue this NY week (Balance card)
$fav = []; // per offer: todayValid, todayConv, weekConv, weekUsd, valid3d, conv3d, lastClick, lastConv
$favRow = function ($id) use (&$fav) {
    if (!isset($fav[$id])) $fav[$id] = ['todayValid' => 0, 'todayConv' => 0, 'weekConv' => 0, 'weekUsd' => 0.0, 'todayAppr' => 0, 'weekAppr' => 0, 'weekDays' => [0, 0, 0, 0, 0, 0, 0], 'valid3d' => 0, 'conv3d' => 0, 'lastClick' => null, 'lastConv' => null];
};
$offerRow = function ($id) use (&$offerStats) {
    if (!isset($offerStats[$id])) $offerStats[$id] = empty_totals();
};

foreach ($clicks as $c) {
    $t = strtotime($c['ts'] ?? '');
    if (!$t) continue;
    $id = $c['offerId'] ?? '';
    if ($t >= $s0 && $t < $e0) {
        add_click($cur, $c);
        $offerRow($id); add_click($offerStats[$id], $c);
        $k = bucket_key($t, $byDay, $tz);
        if (isset($series[$k])) $series[$k][!empty($c['valid']) ? 'valid' : 'invalid']++;   // invalid = blocked + bots
        if (empty($c['valid']) && empty($c['_bot'])) { $r = $c['reason'] ?? 'other'; $blockedReasons[$r] = ($blockedReasons[$r] ?? 0) + 1; }
    } elseif ($t >= $ps && $t < $pe) add_click($prev, $c);
    if (!empty($c['valid'])) {
        $favRow($id);
        if ($t >= $todayTs) $fav[$id]['todayValid']++;
        if ($t >= $threeDaysTs) $fav[$id]['valid3d']++;
        if (!$fav[$id]['lastClick'] || $c['ts'] > $fav[$id]['lastClick']) $fav[$id]['lastClick'] = $c['ts'];
    }
}

$latestConv = [];
foreach ($conversions as $c) {
    $t = strtotime($c['ts']);
    if (!$t) continue;
    $id = $c['offerId'];
    if ($t >= $s0 && $t < $e0) {
        add_conv($cur, $c);
        $offerRow($id); add_conv($offerStats[$id], $c);
        $k = bucket_key($t, $byDay, $tz);
        if (isset($series[$k])) {
            $series[$k]['conv']++;
            $st = $c['status'] === 'approved' ? 'approved' : ($c['status'] === 'declined' ? 'declined' : 'pending');
            $series[$k][$st]++;
            if ($c['status'] === 'approved') $series[$k]['approvedUsd'] += $c['payout'];
        }
    } elseif ($t >= $ps && $t < $pe) add_conv($prev, $c);
    $favRow($id);
    // Caps and the threshold count approved conversions only; pending ones are shown but not counted against them.
    $appr = $c['status'] === 'approved';
    if ($t >= $todayTs) { $fav[$id]['todayConv']++; if ($appr) $fav[$id]['todayAppr']++; }
    if ($t >= $mondayTs) {
        $fav[$id]['weekConv']++;
        // Approved conversions per NY day of this week, Monday first.
        if ($appr) {
            $amt = $c['payout'] > 0 ? $c['payout'] : $offerPayout($id);
            $di = (int) (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format('N') - 1;
            $weekBal[$id] = ($weekBal[$id] ?? 0) + $amt;
            $weekBalDays[$di]['total'] = ($weekBalDays[$di]['total'] ?? 0) + $amt;
            $weekBalDays[$di]['offers'][$id] = ($weekBalDays[$di]['offers'][$id] ?? 0) + $amt;
        }
        if ($appr) { $fav[$id]['weekAppr']++; $fav[$id]['weekUsd'] += $c['payout'] > 0 ? $c['payout'] : $offerPayout($id); $fav[$id]['weekDays'][(int) (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format('N') - 1]++; }
    }
    if ($t >= $threeDaysTs) $fav[$id]['conv3d']++;
    if (!$fav[$id]['lastConv'] || $c['ts'] > $fav[$id]['lastConv']) $fav[$id]['lastConv'] = $c['ts'];
}

function rates($t) {
    $t['cr'] = $t['valid'] ? round($t['conv'] / $t['valid'] * 100, 2) : 0;
    $t['epc'] = $t['valid'] ? round($t['approvedUsd'] / $t['valid'], 2) : 0;
    $t['approvedUsd'] = round($t['approvedUsd'], 2);
    $t['pendingUsd'] = round($t['pendingUsd'], 2);
    return $t;
}

$offerInfo = function ($id) use ($offersById) {
    $o = $offersById[$id] ?? null;
    // Section on the Offers page: This Week (starred), Ready (with its launch week) or Active.
    $kind = !$o ? 'active' : (!empty($o['priority']) ? 'week' : (($o['stage'] ?? '') === 'ready' ? 'ready' : 'active'));
    return ['id' => $id, 'exists' => (bool) $o, 'name' => $o['name'] ?? ($id ?: '(unknown)'), 'network' => $o['network'] ?? '', 'account' => $o['account'] ?? '', 'image' => $o['image'] ?? '', 'color' => $o['color'] ?? '#64748b',
        'kind' => $kind, 'readyWeek' => $kind === 'ready' ? (string) ($o['readyWeek'] ?? '') : ''];
};

// ---------- top offers ----------
$top = [];
// Partial events (lead, bundle) in the range per offer, once per click and event.
$offerEvents = []; $seenEv = [];
foreach (db_read('postbacks.json', []) as $pb) {
    $p = $pb['params'] ?? []; $e = postback_event($p); if ($e === null || !$srcOk(postback_click_id($p))) continue;
    $t = strtotime($pb['ts'] ?? ''); if (!$t || $t < $s0 || $t >= $e0) continue;
    $cid = postback_click_id($p); if ($cid !== '' && isset($seenEv[$cid . '|' . $e])) continue; $seenEv[$cid . '|' . $e] = 1;
    $oid = (string) ($clickById[$cid]['offerId'] ?? '') ?: (string) ($p['offer'] ?? '');
    $offerEvents[$oid][$e] = ($offerEvents[$oid][$e] ?? 0) + 1;
}
foreach ($offerStats as $id => $t) $top[] = $offerInfo($id) + rates($t) + ['events' => $offerEvents[$id] ?? new stdClass()];
usort($top, fn($a, $b) => [$b['valid'], $b['conv'], $b['approved']] <=> [$a['valid'], $a['conv'], $a['approved']]);
// All offers with a click or conversion in the range: valid clicks add up to the Clicks tile.

// ---------- favourites ----------
$favs = [];
foreach ($offers as $o) {
    if (empty($o['priority']) || ($o['enabled'] ?? true) === false) continue;
    $f = $fav[$o['id']] ?? ['todayValid' => 0, 'todayConv' => 0, 'weekConv' => 0, 'weekUsd' => 0.0, 'todayAppr' => 0, 'weekAppr' => 0, 'weekDays' => [0, 0, 0, 0, 0, 0, 0], 'valid3d' => 0, 'conv3d' => 0, 'lastClick' => null, 'lastConv' => null];
    $num = fn($v) => ($v === null || $v === '') ? null : (float) $v;
    $favs[] = $offerInfo($o['id']) + [
        'todayValid' => $f['todayValid'], 'todayConv' => $f['todayConv'], 'weekConv' => $f['weekConv'], 'weekUsd' => round($f['weekUsd'], 2),
        'todayAppr' => $f['todayAppr'], 'weekAppr' => $f['weekAppr'], 'weekDays' => $f['weekDays'],
        'account' => $o['account'] ?? '', 'payout' => (string) ($o['payout'] ?? ''),
        'paymentTerms' => ($n = offer_network($o, $networks)) ? (string) ($n['paymentTerms'] ?? '') : '',
        'live' => $f['lastClick'] && strtotime($f['lastClick']) >= time() - 3600,
        'dailyCap' => $num($o['dailyCap'] ?? null), 'cap' => $num($o['cap'] ?? null),
        'threshold' => $num($o['weeklyThreshold'] ?? null), 'thresholdType' => ($o['weeklyThresholdType'] ?? '') === 'balance' ? 'balance' : 'conversions',
        'lastClick' => $f['lastClick'], 'lastConv' => $f['lastConv'],
    ];
}
usort($favs, fn($a, $b) => [$b['todayValid'], $b['weekConv']] <=> [$a['todayValid'], $a['weekConv']]);

// ---------- ready to launch (stage "ready", by their launch week) ----------
$nextMonday = $monday->modify('+7 days')->format('Y-m-d');
$ready = [];
foreach ($offers as $o) {
    if (($o['stage'] ?? '') !== 'ready' || !empty($o['priority']) || ($o['enabled'] ?? true) === false) continue;
    $n = offer_network($o, $networks);
    $ready[] = $offerInfo($o['id']) + [
        'readyWeek' => $o['readyWeek'] ?? '', 'nextWeek' => ($o['readyWeek'] ?? '') === $nextMonday,
        'account' => $o['account'] ?? '', 'payout' => $o['payout'] ?? '', 'domain' => $o['domain'] ?? 'moneywise2026.com',
        'linkSet' => !empty($o['params']) && !empty($o['postback']['clickid'] ?? ''),
        'prelander' => $o['prelander'] ?? '',
        'netState' => $n ? (($n['enabled'] ?? true) === false ? 'paused' : (!empty($n['pendingSince']) ? 'pending' : 'active')) : '',
        'dailyCap' => ($o['dailyCap'] ?? '') === '' ? null : $o['dailyCap'], 'cap' => ($o['cap'] ?? '') === '' ? null : $o['cap'],
    ];
}
usort($ready, fn($a, $b) => [$a['readyWeek'] ?: '9', $a['name']] <=> [$b['readyWeek'] ?: '9', $b['name']]);

// ---------- alerts ----------
$alerts = [];
$days = fn($iso) => $iso ? floor(($nowTs - strtotime($iso)) / 86400) : null;
foreach ($networks as $n) {
    if (($n['enabled'] ?? true) !== false && !empty($n['pendingSince'])) {
        $d = $days($n['pendingSince']);
        if ($d !== null && $d >= $S['alertPendingDays']) $alerts[] = ['level' => $d >= 2 * $S['alertPendingDays'] ? 'bad' : 'warn', 'kind' => 'network', 'text' => ($n['name'] ?? '?') . ' (' . ($n['identity'] ?? '—') . ') is pending for ' . $d . ' days'];
    }
}
foreach ($favs as $f) {
    $o = $offersById[$f['id']];
    if ($f['todayValid'] === 0 && (int) $now->format('G') >= $S['alertNoClickHour']) $alerts[] = ['level' => 'warn', 'kind' => 'offer', 'text' => $f['name'] . ': no clicks today (favourite)'];
    if (($fav[$f['id']]['valid3d'] ?? 0) && $threeDaysTs >= $convFromTs) {
        if (($fav[$f['id']]['valid3d'] ?? 0) >= $S['alertNoConvClicks'] && ($fav[$f['id']]['conv3d'] ?? 0) === 0)
            $alerts[] = ['level' => 'bad', 'kind' => 'postback', 'text' => $f['name'] . ': ' . $fav[$f['id']]['valid3d'] . ' clicks in 3 days, no conversion. Check the postback.'];
    }
    if (empty($o['params']) || empty($o['postback']['clickid'] ?? '')) $alerts[] = ['level' => 'info', 'kind' => 'link', 'text' => $f['name'] . ': link and postback not set up in Link Builder', 'route' => 'link-builder'];
    if ($f['dailyCap'] && $f['todayAppr'] >= 0.8 * $f['dailyCap']) $alerts[] = ['level' => $f['todayAppr'] >= $f['dailyCap'] ? 'bad' : 'warn', 'kind' => 'cap', 'text' => $f['name'] . ': daily cap ' . $f['todayAppr'] . ' / ' . $f['dailyCap'] . ' approved'];
    if ($f['cap'] && $f['weekAppr'] >= 0.8 * $f['cap']) $alerts[] = ['level' => $f['weekAppr'] >= $f['cap'] ? 'bad' : 'warn', 'kind' => 'cap', 'text' => $f['name'] . ': weekly cap ' . $f['weekAppr'] . ' / ' . $f['cap'] . ' approved'];
}
foreach ($offers as $o) {
    if (($o['prelander'] ?? '') === 'needed' && (!empty($o['priority']) || ($o['stage'] ?? '') === 'ready') && ($o['enabled'] ?? true) !== false)
        $alerts[] = ['level' => 'info', 'kind' => 'prelander', 'text' => $o['name'] . ': pre-lander still pending', 'route' => 'prelanders'];
}
if ($lastPostbackTs && $days($lastPostbackTs) >= $S['alertNoPostbackDays']) $alerts[] = ['level' => 'warn', 'kind' => 'postback', 'text' => 'No postback received for ' . $days($lastPostbackTs) . ' days'];
$rank = ['bad' => 0, 'warn' => 1, 'info' => 2];
usort($alerts, fn($a, $b) => $rank[$a['level']] <=> $rank[$b['level']]);

// ---------- latest ----------
// Latest conversions lists every conversion in the range, also ones before the count start (marked).
foreach ($allConversions as $c) {
    $t = strtotime($c['ts']);
    if ($t && $t >= $s0 && $t < $e0) $latestConv[] = $c + ['counted' => $t >= $convFromTs && !$c['review']];
}
usort($latestConv, fn($a, $b) => strcmp($b['ts'], $a['ts']));
$latestConv = array_map(fn($c) => ['ts' => $c['ts'], 'status' => $c['status'], 'payout' => $c['payout'], 'city' => $c['city'], 'region' => $c['region'], 'matched' => $c['matched'], 'counted' => $c['counted'], 'review' => $c['review'], 'clickid' => $c['clickid'] ?? '', 'txid' => $c['txid'] ?? ''] + $offerInfo($c['offerId']), array_slice($latestConv, 0, 50));

$out = [];
foreach ($series as $k => $v) $out[] = ['key' => (string) $k, 'approvedUsd' => round($v['approvedUsd'], 2)] + $v;
arsort($blockedReasons);

echo json_encode([
    'range' => $range,
    'source' => $src,
    'tz' => DASH_TZ,
    'from' => $start->format('c'),
    'to' => $end->format('c'),
    'now' => $now->format('c'),
    'byDay' => $byDay,
    'convFrom' => (new DateTimeImmutable('@' . $convFromTs))->setTimezone($tz)->format('c'),
    'displayName' => $S['displayName'],
    'totals' => rates($cur),
    'prev' => rates($prev),
    'blockedReasons' => $blockedReasons,
    'series' => $out,
    'topOffers' => $top,
    // Partial events (lead, bundle...) in the range: per event across matched offers, and how many matched no click/offer.
    'events' => (function () use ($offerEvents) {
        $t = ['matched' => [], 'unmatched' => 0, 'offers' => []];
        foreach ($offerEvents as $oid => $ev) {
            if ($oid === '') { $t['unmatched'] += array_sum($ev); continue; }
            $t['offers'][] = (string) $oid;
            foreach ($ev as $k => $n) $t['matched'][$k] = ($t['matched'][$k] ?? 0) + $n;
        }
        if (!$t['matched']) $t['matched'] = new stdClass();
        return $t;
    })(),
    'favourites' => $favs,
    'weekBalanceDays' => array_map(fn($i) => ['total' => round($weekBalDays[$i]['total'] ?? 0, 2),
        'offers' => array_map(fn($id, $v) => ['name' => $offerInfo($id)['name'], 'amount' => round($v, 2)], array_keys($weekBalDays[$i]['offers'] ?? []), array_values($weekBalDays[$i]['offers'] ?? []))], range(0, 6)),
    // Balance card: this week's approved revenue per offer (running offers listed even at $0), largest first.
    'weekBalance' => (function () use ($weekBal, $favs, $offerInfo) {
        $ids = array_unique(array_merge(array_keys($weekBal), array_column($favs, 'id')));
        $l = array_map(fn($id) => $offerInfo($id) + ['amount' => round($weekBal[$id] ?? 0, 2)], $ids);
        usort($l, fn($a, $b) => $b['amount'] <=> $a['amount'] ?: strcasecmp($a['name'], $b['name']));
        return $l;
    })(),
    'ready' => $ready,
    'nextMonday' => $nextMonday,
    'alerts' => $alerts,
    'latestConversions' => $latestConv,
]);
