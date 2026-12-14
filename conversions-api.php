<?php
/**
 * CRM Conversions page data, all in New York time.
 *
 * GET ?range=today|yesterday|this_week|last_week|7d|30d   (weeks run Monday to Sunday)
 *     &offer=<offerId>  &network=<name>  &status=approved|pending|declined|hold|unknown
 *     &q=<txid, click id, city, state, offer>  &page=<n>  (50 a page, newest first)
 *
 * One conversion per transaction id (else click id): dated by its first postback, latest status wins,
 * with every postback kept as its status history. Only conversions counted from the Settings date
 * (includes/postbacks.php) are included. Each one is matched to our click by click id, for
 * location, device and the link's parameters.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/postbacks.php';
require_once __DIR__ . '/includes/ua.php';
require_login_api();
no_cache_headers();

header('Content-Type: application/json');

$tz = new DateTimeZone('America/New_York');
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
    default:          $range = 'today'; $start = $today; $end = $now;
}
$s0 = $start->getTimestamp(); $e0 = $end->getTimestamp();
$byDay = $range !== 'today' && $range !== 'yesterday';

$fOffer = (string) ($_GET['offer'] ?? '');
$fNet = strtolower(trim((string) ($_GET['network'] ?? '')));
$fStatus = (string) ($_GET['status'] ?? '');
$q = strtolower(trim((string) ($_GET['q'] ?? '')));
$fClick = (string) ($_GET['click'] ?? '');   // one click's conversion, whatever its date
$page = max(1, (int) ($_GET['page'] ?? 1));
const PAGE_SIZE = 50;

$offers = [];
foreach (db_read('offers.json', []) as $o) if (empty($o['deleted'])) $offers[$o['id']] = $o;
$paramFor = function ($offerId, $macro) use ($offers) {
    foreach ($offers[$offerId]['params'] ?? [] as $r) if (($r['val'] ?? '') === $macro) return $r['key'];
    return null;
};
$real = fn($v) => ($v === null || $v === '' || !is_string($v) || $v[0] === '{') ? null : $v;
$clickById = [];
foreach (db_read('clicks-log.json', []) as $c) { if (($c['s2'] ?? '') !== '') $clickById[$c['s2']] = $c; }

// Collapse postbacks into conversions, keeping every postback as history.
$conv = [];
foreach (db_read('postbacks.json', []) as $i => $pb) {
    $p = $pb['params'] ?? [];
    $status = status_name($p['status'] ?? '');
    $txid = (string) ($p['txid'] ?? '');
    if ($status === null && $txid === '') continue; // manual test hits
    if (postback_event($p) !== null) continue;      // partial events (lead, bundle) are not conversions
    $cid = postback_click_id($p);
    $key = $txid !== '' ? 'tx:' . $txid : ($cid !== '' ? 'click:' . $cid : 'row:' . $i);
    if (!isset($conv[$key])) $conv[$key] = ['firstTs' => $pb['ts'], 'history' => [], 'params' => []];
    $conv[$key]['history'][] = ['ts' => $pb['ts'], 'status' => $status ?? 'unknown', 'raw' => (string) ($p['status'] ?? ''), 'payout' => $p['payout'] ?? null, 'ip' => $pb['ip'] ?? '', 'admin' => !empty($p['manual']) || !empty($p['edited'])];
    $conv[$key]['params'] = $p + $conv[$key]['params']; // latest values win, earlier extras kept
    $conv[$key]['lastTs'] = $pb['ts'];
    $conv[$key]['status'] = $status ?? 'unknown';
    $conv[$key]['payout'] = is_numeric($p['payout'] ?? null) ? (float) $p['payout'] : ($conv[$key]['payout'] ?? 0.0);
    $conv[$key]['txid'] = $txid;
    $conv[$key]['clickid'] = $cid;
}

$totals = ['conv' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'hold' => 0, 'unknown' => 0,
           'approvedUsd' => 0.0, 'pendingUsd' => 0.0, 'declinedUsd' => 0.0, 'matched' => 0, 'payoutSum' => 0.0, 'ttcSum' => 0, 'ttcN' => 0];
$series = [];
if ($byDay) { for ($d = $start; $d->getTimestamp() < $e0; $d = $d->modify('+1 day')) $series[$d->format('Y-m-d')] = ['conv' => 0, 'approved' => 0, 'approvedUsd' => 0.0, 'pendingUsd' => 0.0]; }
else { for ($h = 0; $h < 24; $h++) $series[(string) $h] = ['conv' => 0, 'approved' => 0, 'approvedUsd' => 0.0, 'pendingUsd' => 0.0]; }
$bd = ['status' => [], 'offer' => [], 'network' => [], 'state' => [], 'device' => [], 'placement' => [], 'ttc' => [], 'goal' => []];
$bdUsd = ['offer' => [], 'network' => []];
$inc = function ($k, $v, $usd = null) use (&$bd, &$bdUsd) {
    if ($v === null || $v === '') return;
    $bd[$k][$v] = ($bd[$k][$v] ?? 0) + 1;
    if ($usd !== null && isset($bdUsd[$k])) $bdUsd[$k][$v] = ($bdUsd[$k][$v] ?? 0) + $usd;
};
$ttcBucket = function ($sec) {
    if ($sec === null) return null;
    if ($sec < 300) return 'Under 5 min';
    if ($sec < 1800) return '5–30 min';
    if ($sec < 7200) return '30 min – 2 h';
    if ($sec < 86400) return '2 – 24 h';
    return 'Over 1 day';
};
$rows = [];

foreach ($conv as $c) {
    // Every conversion is listed; only ones from the Settings date onward count in the totals, chart and breakdowns.
    $counted = conversion_counts($c['firstTs']);
    $byAdmin = (bool) array_filter($c['history'], fn($h) => !empty($h['admin']));
    $t = strtotime($c['firstTs']);
    if (!$t) continue;
    if ($fClick !== '') { if ($c['clickid'] !== $fClick) continue; }
    elseif ($t < $s0 || $t >= $e0) continue;
    $p = $c['params'];
    $click = $c['clickid'] !== '' ? ($clickById[$c['clickid']] ?? null) : null;
    // Matched no click and not checked by the admin yet: listed as Needs review, counted nowhere.
    $review = conversion_needs_review($c['firstTs'], (bool) $click, $byAdmin);
    if ($review) $counted = false;
    // The offer comes from our click; the postback's offer= is only a fallback (a network-wide postback
    // fires for every offer of the network with the same URL, so its offer= can name another offer).
    $offerId = (string) ($click['offerId'] ?? '');
    if ($offerId === '' || !isset($offers[$offerId])) $offerId = (string) ($p['offer'] ?? '') ?: $offerId;
    $o = $offers[$offerId] ?? null;
    // The network sent no payout (only the click id): the offer's payout is the revenue of the sale.
    if (!$c['payout'] && $o && !array_filter($c['history'], fn($h) => is_numeric($h['payout'] ?? null))) $c['payout'] = offer_payout_number($o);
    $network = $o['network'] ?? '';
    if ($fOffer !== '' && $offerId !== $fOffer) continue;
    if ($fNet !== '' && strtolower($network) !== $fNet) continue;
    if ($fStatus !== '' && $c['status'] !== $fStatus) continue;

    $ua = parse_ua((string) ($click['ua'] ?? ''));
    $cp = is_array($click['params'] ?? null) ? $click['params'] : [];
    $pk = $paramFor($offerId, '{ad_placement}');
    $placement = $real($p['placement'] ?? null) ?? $real($pk ? ($cp[$pk] ?? null) : null) ?? $real($p['sub1'] ?? null);
    $ck = $paramFor($offerId, '{campaign_id}');
    $campaign = $real($p['campaign'] ?? null) ?? $real($ck ? ($cp[$ck] ?? null) : null);
    $ttc = $click ? max(0, $t - strtotime($click['ts'])) : null;
    $region = $click['region'] ?? ($p['region'] ?? null);
    $city = $click['city'] ?? ($p['city'] ?? null);

    if ($counted) {
        $totals['conv']++;
        $totals[$c['status']] = ($totals[$c['status']] ?? 0) + 1;
        if ($c['status'] === 'approved') $totals['approvedUsd'] += $c['payout'];
        elseif ($c['status'] === 'declined') $totals['declinedUsd'] += $c['payout'];
        else $totals['pendingUsd'] += $c['payout'];
        $totals['payoutSum'] += $c['payout'];
        if ($click) { $totals['matched']++; $totals['ttcSum'] += $ttc; $totals['ttcN']++; }
        $k = (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format($byDay ? 'Y-m-d' : 'G');
        if (isset($series[$k])) {
            $series[$k]['conv']++;
            if ($c['status'] === 'approved') { $series[$k]['approved']++; $series[$k]['approvedUsd'] += $c['payout']; }
            elseif ($c['status'] !== 'declined') $series[$k]['pendingUsd'] += $c['payout'];
        }
        $usd = $c['status'] === 'declined' ? 0 : $c['payout'];
        $inc('status', $c['status']);
        $inc('offer', $offerId ?: '(unknown)', $usd);
        $inc('network', $network ?: '(none)', $usd);
        $inc('state', $region);
        if (!empty($click['ua'])) $inc('device', $ua['device'] . ($ua['app'] ? ' · ' . $ua['app'] : ''));
        $inc('placement', $placement);
        $inc('ttc', $ttcBucket($ttc));
        $inc('goal', $real($p['goal'] ?? null));
    }

    $row = [
        'ts' => $c['firstTs'], 'lastTs' => $c['lastTs'], 'status' => $c['status'], 'payout' => round($c['payout'], 2),
        'currency' => $real($p['currency'] ?? null), 'goal' => $real($p['goal'] ?? null),
        'txid' => $c['txid'], 'clickid' => $c['clickid'], 'offerId' => $offerId, 'offerName' => $o['name'] ?? ($p['offer_name'] ?? ($offerId ?: '(unknown)')),
        'network' => $network, 'image' => $o['image'] ?? '', 'color' => $o['color'] ?? '#64748b',
        'city' => $city, 'region' => $region, 'zip' => $click['zip'] ?? null, 'placement' => $placement, 'campaign' => $campaign, 'ttc' => $ttc,
        'history' => $c['history'], 'params' => $p, 'matched' => (bool) $click, 'counted' => $counted, 'review' => $review,
        'click' => $click ? [
            'ts' => $click['ts'], 'ip' => $click['ip'] ?? '', 'isp' => $click['isp'] ?? null, 'proxy' => $click['proxy'] ?? null, 'hosting' => $click['hosting'] ?? null,
            'country' => $click['country'] ?? null, 'prelander' => !empty($click['prelander']), 'host' => $click['host'] ?? '', 'ref' => $click['ref'] ?? '',
            'params' => $click['params'] ?? null, 'ua' => $click['ua'] ?? '', 'lang' => $click['lang'] ?? '', 'tz' => $click['tz'] ?? null,
        ] + $ua : null,
    ];
    if ($q !== '') {
        $hay = strtolower(implode(' ', [$row['txid'], $row['clickid'], $row['offerName'], $offerId, $network, $city ?? '', $region ?? '', $placement ?? '', $click['ip'] ?? '']));
        if (strpos($hay, $q) === false) continue;
    }
    $rows[] = $row;
}

usort($rows, fn($a, $b) => strcmp($b['ts'], $a['ts']));
$matchedRows = count($rows);
$rows = array_slice($rows, ($page - 1) * PAGE_SIZE, PAGE_SIZE);

$top = function ($arr, $n = 8, $usd = null) {
    if ($usd !== null) { uksort($arr, fn($a, $b) => [($usd[$b] ?? 0), $arr[$b]] <=> [($usd[$a] ?? 0), $arr[$a]]); } else arsort($arr);
    $o = [];
    foreach (array_slice($arr, 0, $n, true) as $k => $v) $o[] = [(string) $k, $v, $usd !== null ? round($usd[$k] ?? 0, 2) : null];
    return $o;
};
$breakdowns = [];
foreach ($bd as $k => $arr) $breakdowns[$k] = $top($arr, 8);
foreach ($breakdowns['offer'] as &$r) { $r[] = $offers[$r[0]]['name'] ?? $r[0]; } unset($r);

$t = $totals;
$totals = [
    'conv' => $t['conv'], 'approved' => $t['approved'], 'pending' => $t['pending'] + $t['hold'] + $t['unknown'], 'declined' => $t['declined'],
    'approvedUsd' => round($t['approvedUsd'], 2), 'pendingUsd' => round($t['pendingUsd'], 2), 'declinedUsd' => round($t['declinedUsd'], 2),
    'matched' => $t['matched'], 'avgPayout' => $t['conv'] ? round($t['payoutSum'] / $t['conv'], 2) : 0,
    'avgTtc' => $t['ttcN'] ? (int) round($t['ttcSum'] / $t['ttcN']) : null,
    'approvalRate' => ($t['approved'] + $t['declined']) ? round($t['approved'] / ($t['approved'] + $t['declined']) * 100, 1) : null,
];

$offerList = []; $netList = [];
foreach ($offers as $o) { $offerList[] = ['id' => $o['id'], 'name' => $o['name'] ?? $o['id'], 'payout' => (string) ($o['payout'] ?? '')]; if (!empty($o['network'])) $netList[strtolower($o['network'])] = $o['network']; }
usort($offerList, fn($a, $b) => strcasecmp($a['name'], $b['name']));
natcasesort($netList);

$ser = [];
foreach ($series as $k => $v) $ser[] = ['key' => (string) $k, 'conv' => $v['conv'], 'approved' => $v['approved'], 'approvedUsd' => round($v['approvedUsd'], 2), 'pendingUsd' => round($v['pendingUsd'], 2)];

echo json_encode([
    'range' => $range, 'from' => $start->format('c'), 'to' => $end->format('c'), 'now' => $now->format('c'), 'byDay' => $byDay,
    'countFrom' => (new DateTimeImmutable('@' . conv_count_from_ts()))->setTimezone($tz)->format('c'),
    'totals' => $totals, 'series' => $ser, 'breakdowns' => $breakdowns,
    'rows' => $rows, 'matchedRows' => $matchedRows, 'page' => $page, 'pages' => max(1, (int) ceil($matchedRows / PAGE_SIZE)),
    'offers' => $offerList, 'networks' => array_values($netList),
]);
