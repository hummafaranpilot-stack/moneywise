<?php
/**
 * TopNotchAds affiliate panel data (JSON). Only for the logged-in, approved affiliate; every answer is about them alone.
 * Never returns our offer ids, network names, network links or our payouts.
 *
 * GET  ?a=dashboard&range=…        totals, partials, sales, earnings, per offer, series (in the affiliate's time zone)
 * GET  ?a=offers                   marketplace: every shown, running offer (title, CPA, image) + which are approved
 * GET  ?a=links                    approved offers with their tracking link code
 * GET  ?a=clicks&range=…&page=n    their clicks (50 a page)
 * GET  ?a=conversions&range=…&page=n&kind=sale|event
 * GET  ?a=postback                 their postback URLs + the last 50 sends
 * POST ?a=postback_save {url, eventUrl}      POST ?a=postback_test {which: url|eventUrl}
 * GET  ?a=finance                  weekly statements (New York weeks, Net-7, $1,000 minimum), payouts
 * GET  ?a=me                       profile + settings          POST ?a=settings {...}      POST ?a=password {current, new}
 * GET  ?a=img&k=…                  an offer's product image by its public key
 * range: today | yesterday | this_week | last_week | 7d | 30d   POST bodies are JSON with header X-CSRF.
 */
require_once __DIR__ . '/_lib.php';
require_once __DIR__ . '/../includes/affiliates.php';
require_once __DIR__ . '/../includes/bots.php';

const AFF_TRK = 'https://topnotchads.com/trk/';

$me = aff_current();
$a = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
function out($d) { header('Content-Type: application/json'); no_cache_headers(); echo json_encode($d, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function bad($code, $msg) { http_response_code($code); out(['error' => $msg]); }
if (!$me) bad(401, 'Please log in again.');
$myId = (int) $me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aff_csrf_ok()) bad(403, 'Your session expired. Reload the page.');
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) bad(415, 'JSON only');
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
}
$s = fn($k, $n = 200) => mb_substr(trim(is_scalar($in[$k] ?? null) ? (string) $in[$k] : ''), 0, $n);

// ---------- shared ----------
$tz = new DateTimeZone(aff_tz($me['timezone'] ?? ''));
$offers = aff_offers_by_id();
$meta = aff_offer_meta();
$mine = array_values(array_filter(aff_assignments(), fn($x) => (int) $x['affId'] === $myId));
$byAs = []; foreach ($mine as $x) $byAs[$x['id']] = $x;
// Public image key: an HMAC with a server secret (includes/affiliates.php), so our offer ids can't be guessed from it.
$imgKey = fn($oid) => substr(hash_hmac('sha256', 'img|' . $oid, aff_secret()), 0, 20);
// Public offer ID shown to affiliates (e.g. O-7K2QX9): stable, and our own offer id can't be worked out from it.
$pubId = fn($oid) => aff_pub_id($oid);
// An offer's own product image file (saved as "/images/products/<id>.<ext>?v=…"), or '' when it has none / it's elsewhere.
function aff_img_file($o) {
    $img = ltrim(strtok((string) ($o['image'] ?? ''), '?') ?: '', '/');
    return preg_match('#^images/products/[A-Za-z0-9_.-]+\.(png|jpe?g|webp|gif)$#i', $img) && is_file(__DIR__ . '/../' . $img) ? __DIR__ . '/../' . $img : '';
}
$imgUrl = fn($o) => aff_img_file($o) !== '' ? '/aff/api.php?a=img&k=' . $imgKey($o['id']) : '';
$titleOf = fn($oid) => isset($offers[$oid]) ? aff_offer_title($offers[$oid], $meta) : 'Offer';

/** [start, end] timestamps of a range in the affiliate's zone, and whether the series is per day. */
function aff_range($r, $tz) {
    $now = new DateTimeImmutable('now', $tz); $t0 = $now->setTime(0, 0);
    $mon = $t0->modify('-' . ((int) $t0->format('N') - 1) . ' days');
    switch ($r) {
        case 'yesterday': return [$t0->modify('-1 day'), $t0, false];
        case 'this_week': return [$mon, $now, true];
        case 'last_week': return [$mon->modify('-7 days'), $mon, true];
        case '7d': return [$t0->modify('-6 days'), $now, true];
        case '30d': return [$t0->modify('-29 days'), $now, true];
        default: return [$t0, $now, false];
    }
}
$range = in_array($_GET['range'] ?? '', ['today', 'yesterday', 'this_week', 'last_week', '7d', '30d', 'custom'], true) ? $_GET['range'] : 'today';
[$rs, $re, $byDay] = aff_range($range, $tz);
// Custom: ?from=YYYY-MM-DD&to=YYYY-MM-DD in the affiliate's zone (up to a year, never past now).
if ($range === 'custom') {
    $ok = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
    $f = $ok($_GET['from'] ?? null) ? new DateTimeImmutable($_GET['from'], $tz) : (new DateTimeImmutable('now', $tz))->setTime(0, 0)->modify('-6 days');
    $t = $ok($_GET['to'] ?? null) ? new DateTimeImmutable($_GET['to'], $tz) : (new DateTimeImmutable('now', $tz))->setTime(0, 0);
    if ($t < $f) [$f, $t] = [$t, $f];
    if ($f < $t->modify('-365 days')) $f = $t->modify('-365 days');
    $rs = $f; $nowT = new DateTimeImmutable('now', $tz); $re = min($t->modify('+1 day'), $nowT); if ($re < $rs) $re = $rs;
    $byDay = $f != $t;
}
$s0 = $rs->getTimestamp(); $e0 = $re->getTimestamp();
// The chart shows the whole period (this week runs to Sunday, today to 11 PM); buckets after now are marked future.
$reD = $re->setTime(0, 0);
$ce = $range === 'this_week' ? $rs->modify('+7 days')->getTimestamp() : ($reD == $re ? $re->getTimestamp() : $reD->modify('+1 day')->getTimestamp());
$chartOut = function ($ser) use ($byDay, $rs, $tz) {
    $now = time(); $o = [];
    foreach ($ser as $k => $v) {
        $st = $byDay ? (new DateTimeImmutable((string) $k, $tz))->getTimestamp() : $rs->modify('+' . (int) $k . ' hours')->getTimestamp();
        $o[] = ['key' => (string) $k, 'future' => $st > $now] + $v;
    }
    return $o;
};

$myClicks = function () use ($myId) {
    $l = [];
    foreach (db_read('clicks-log.json', []) as $c) if ((int) ($c['aff']['id'] ?? 0) === $myId) $l[] = $c;
    return $l;
};
$myLedger = fn() => array_values(array_filter(aff_ledger(), fn($r) => (int) ($r['affId'] ?? 0) === $myId));
$isValid = fn($c) => !empty($c['valid']) && !click_bot($c);

// ---------- dashboard ----------
if ($a === 'dashboard') {
    $tot = ['clicks' => 0, 'bots' => 0, 'valid' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'earned' => 0.0, 'pendingUsd' => 0.0, 'events' => []];
    $per = []; $series = [];
    $key = fn($t) => (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format($byDay ? 'Y-m-d' : 'G');
    if ($byDay) for ($d = $rs; $d->getTimestamp() < $ce; $d = $d->modify('+1 day')) $series[$d->format('Y-m-d')] = ['clicks' => 0, 'valid' => 0, 'invalid' => 0, 'sales' => 0, 'pending' => 0, 'earned' => 0.0];
    else for ($h = 0; $h < 24; $h++) $series[(string) $h] = ['clicks' => 0, 'valid' => 0, 'invalid' => 0, 'sales' => 0, 'pending' => 0, 'earned' => 0.0];
    $offsD = aff_offers_by_id();
    $row = function ($asId) use (&$per, $byAs, $titleOf, $offsD, $imgUrl) {
        $oo = $offsD[$byAs[$asId]['offerId'] ?? ''] ?? null;
        if (!isset($per[$asId])) $per[$asId] = ['title' => isset($byAs[$asId]) ? $titleOf($byAs[$asId]['offerId']) : 'Offer', 'code' => $byAs[$asId]['code'] ?? '', 'image' => $oo ? $imgUrl($oo) : '', 'clicks' => 0, 'valid' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'earned' => 0.0, 'events' => []];
    };
    foreach ($myClicks() as $c) {
        $t = strtotime($c['ts'] ?? ''); if ($t < $s0 || $t >= $e0) continue;
        $as = (string) ($c['aff']['as'] ?? ''); $row($as);
        $tot['clicks']++; $per[$as]['clicks']++; if (click_bot($c)) $tot['bots']++;
        if ($isValid($c)) { $tot['valid']++; $per[$as]['valid']++; }
        if (isset($series[$key($t)])) { $series[$key($t)]['clicks']++; $series[$key($t)][$isValid($c) ? 'valid' : 'invalid']++; }
    }
    foreach ($myLedger() as $r) {
        $t = strtotime($r['ts'] ?? ''); if ($t < $s0 || $t >= $e0) continue;
        $as = (string) $r['as']; $row($as);
        if ($r['kind'] === 'event') { $ev = $r['event'] === 'prospect' ? 'lead' : $r['event']; $tot['events'][$ev] = ($tot['events'][$ev] ?? 0) + 1; $per[$as]['events'][$ev] = ($per[$as]['events'][$ev] ?? 0) + 1; continue; }
        $st = in_array($r['status'], ['approved', 'declined'], true) ? $r['status'] : 'pending';
        $tot[$st]++; $per[$as][$st]++;
        if ($st === 'approved') { $tot['earned'] += $r['payout']; $per[$as]['earned'] += $r['payout']; if (isset($series[$key($t)])) { $series[$key($t)]['sales']++; $series[$key($t)]['earned'] += $r['payout']; } }
        if ($st === 'pending') { $tot['pendingUsd'] += $r['payout']; if (isset($series[$key($t)])) $series[$key($t)]['pending']++; }
    }
    $per = array_values(array_map(fn($p) => $p + ['cr' => $p['valid'] ? round($p['approved'] / $p['valid'] * 100, 2) : 0, 'events' => (object) $p['events']], $per));
    usort($per, fn($x, $y) => [$y['earned'], $y['clicks']] <=> [$x['earned'], $x['clicks']]);
    $tot['cr'] = $tot['valid'] ? round($tot['approved'] / $tot['valid'] * 100, 2) : 0;
    $tot['epc'] = $tot['valid'] ? round($tot['earned'] / $tot['valid'], 2) : 0;
    $tot['events'] = (object) $tot['events']; $tot['earned'] = round($tot['earned'], 2); $tot['pendingUsd'] = round($tot['pendingUsd'], 2);
    out(['range' => $range, 'tz' => $tz->getName(), 'byDay' => $byDay, 'totals' => $tot, 'offers' => $per,
        'series' => $chartOut($series)]);
}

// ---------- offers (marketplace) ----------
if ($a === 'offers') {
    $nets = networks_list(); $list = [];
    $mineBy = []; foreach ($mine as $x) $mineBy[$x['offerId']] = $x;
    $reqBy = []; foreach (aff_requests() as $r) if ((int) $r['affId'] === $myId) $reqBy[$r['offerId']] = $r['status'];   // latest wins
    foreach ($offers as $oid => $o) {
        $as = $mineBy[$oid] ?? null;
        $shown = !empty($as) || !empty($meta[$oid]['shown']);
        if (!$shown || !aff_offer_runs($o, $nets) || offer_payout_number($o) <= 0) continue;
        $list[] = ['title' => aff_offer_title($o, $meta), 'cpa' => aff_cpa($o, $as['margin'] ?? AFF_DEFAULT_MARGIN), 'image' => $imgUrl($o), 'pid' => $pubId($oid),
            'approved' => $as && $as['status'] === 'active', 'paused' => $as && $as['status'] !== 'active', 'code' => $as && $as['status'] === 'active' ? $as['code'] : null,
            'capDaily' => $as['capDaily'] ?? null, 'capWeekly' => $as['capWeekly'] ?? null, 'geo' => 'United States',
            'request' => $as ? null : ($reqBy[$oid] ?? null), 'restriction' => AFF_RESTRICTION,
            'variations' => array_map(fn($v) => ['key' => $v['key'], 'name' => $v['name']], $o['variations'] ?? []),
            'terms' => $as ? aff_terms(!empty($as['terms']) ? ['terms' => $as['terms']] : $me)['label'] : null];
    }
    usort($list, fn($x, $y) => [(int) $y['approved'], $y['cpa']] <=> [(int) $x['approved'], $x['cpa']]);
    out(['offers' => $list, 'telegram' => AFF_TELEGRAM, 'contact' => AFF_CONTACT, 'affId' => $myId]);
}

// ---------- apply for an offer ----------
if ($a === 'apply' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (aff_hits('apply', 3600) >= 30) bad(429, 'Too many requests. Try again later.');
    $k = (string) ($in['pid'] ?? ''); $oid = null;
    foreach ($offers as $id => $o) if (hash_equals($pubId($id), $k)) $oid = $id;
    if (!$oid || (empty($meta[$oid]['shown']))) bad(404, 'This offer is not available.');
    foreach ($mine as $x) if ($x['offerId'] === $oid) bad(409, 'This offer is already yours.');
    aff_hit('apply', 3600);
    $dup = false;
    db_update(AFF_REQUESTS_FILE, function ($l) use ($oid, $myId, &$dup) {
        foreach ($l as $r) if ((int) $r['affId'] === $myId && $r['offerId'] === $oid && $r['status'] === 'pending') { $dup = true; return $l; }
        $l[] = ['id' => 'rq_' . bin2hex(random_bytes(5)), 'affId' => $myId, 'offerId' => $oid, 'status' => 'pending', 'createdAt' => gmdate('c')];
        return $l;
    }) ?: bad(500, 'Could not save. Try again.');
    out(['ok' => true, 'request' => 'pending']);
}

// ---------- link builder ----------
if ($a === 'links') {
    $l = [];
    foreach ($mine as $x) {
        if ($x['status'] !== 'active' || !isset($offers[$x['offerId']])) continue;
        $o = $offers[$x['offerId']];
        $l[] = ['code' => $x['code'], 'title' => $titleOf($x['offerId']), 'cpa' => aff_cpa($o, $x['margin']), 'image' => $imgUrl($o),
            'variations' => (function () use ($x, $o) { $vc = aff_variant_codes($x['id'], $o);
                return array_map(fn($v) => ['key' => $v['key'], 'name' => $v['name'], 'code' => $vc[$v['key']] ?? null], $o['variations'] ?? []); })(),
            'capDaily' => $x['capDaily'], 'capWeekly' => $x['capWeekly'], 'terms' => aff_terms(!empty($x['terms']) ? ['terms' => $x['terms']] : $me)['label'],
            'prelander' => ($o['prelander'] ?? '') === 'live' && is_file(__DIR__ . '/../prelanders/' . basename($o['id']) . '.html')];
    }
    out(['links' => $l, 'base' => AFF_TRK, 'affId' => $myId]);
}

// ---------- clicks ----------
if ($a === 'clicks') {
    require_once __DIR__ . '/../includes/ua.php';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $inRange = [];
    foreach ($myClicks() as $c) { $t = strtotime($c['ts'] ?? ''); if ($t >= $s0 && $t < $e0) $inRange[] = $c; }
    usort($inRange, fn($x, $y) => strtotime($y['ts']) <=> strtotime($x['ts']));
    $n = count($inRange); $pages = max(1, (int) ceil($n / 50)); $page = min($page, $pages);
    // Unique = the first click from this IP for this offer (across all of this affiliate's clicks).
    $firstOf = []; $all = $myClicks(); usort($all, fn($x, $y) => strtotime($x['ts'] ?? '') <=> strtotime($y['ts'] ?? ''));
    foreach ($all as $c) { $uk = ($c['aff']['as'] ?? '') . '|' . ($c['ip'] ?? ''); if (!isset($firstOf[$uk])) $firstOf[$uk] = ($c['ts'] ?? '') . '|' . ($c['s2'] ?? ''); }
    $brand = function ($ua, $p) {
        if (preg_match('/iPhone|iPad|Macintosh|Mac OS X/i', $ua)) return 'Apple';
        foreach (['/SM-|Samsung/i' => 'Samsung', '/Pixel/i' => 'Google', '/moto|Motorola|XT\d{4}/i' => 'Motorola', '/LM-|LG[- ]/i' => 'LG', '/OnePlus|CPH\d|KB2|LE2|NE2/i' => 'OnePlus',
            '/Redmi|Xiaomi|POCO|\bMi /i' => 'Xiaomi', '/HUAWEI|Honor/i' => 'Huawei', '/Nokia/i' => 'Nokia', '/TCL|Alcatel/i' => 'TCL', '/Windows/i' => 'Microsoft', '/CrOS/i' => 'Google'] as $re => $b)
            if (preg_match($re, $ua . ' ' . $p['model'])) return $b;
        return '—';
    };
    $reasonsAll = ['non-us-ip' => 'Not US', 'geo-lookup-failed' => 'Not US', 'aff-cap-daily' => 'Daily cap reached', 'aff-cap-weekly' => 'Weekly cap reached',
        'aff-offer-paused' => 'Offer paused', 'aff-offer-off' => 'Offer off', 'aff-not-approved' => 'Account not active'];
    $sold = []; foreach ($myLedger() as $r) if (($r['kind'] ?? '') === 'sale') $sold[$r['ourId'] ?? ''] = 1;
    $sum = ['valid' => 0, 'blocked' => 0, 'bots' => 0, 'converted' => 0, 'uniqueIps' => 0]; $ips = [];
    foreach ($inRange as $c) {
        if (click_bot($c)) $sum['bots']++; elseif (!empty($c['valid'])) $sum['valid']++; else $sum['blocked']++;
        if (!empty($c['s2']) && isset($sold[$c['s2']])) $sum['converted']++;
        if (!empty($c['ip'])) $ips[$c['ip']] = 1;
    }
    $sum['uniqueIps'] = count($ips);
    // Chart (valid / blocked per hour or per day) and breakdowns for the whole range.
    $key = fn($t) => (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format($byDay ? 'Y-m-d' : 'G');
    $chart = [];
    if ($byDay) for ($d = $rs; $d->getTimestamp() < $ce; $d = $d->modify('+1 day')) $chart[$d->format('Y-m-d')] = ['valid' => 0, 'blocked' => 0];
    else for ($h = 0; $h < 24; $h++) $chart[(string) $h] = ['valid' => 0, 'blocked' => 0];
    $brk = ['device' => [], 'os' => [], 'browser' => [], 'app' => [], 'states' => [], 'offers' => [], 'isp' => [], 'blocked' => [], 'bots' => []];
    $inc = function ($g, $k) use (&$brk) { $k = (string) $k; if ($k === '') return; $brk[$g][$k] = ($brk[$g][$k] ?? 0) + 1; };
    foreach ($inRange as $c) {
        $bt = click_bot($c); $ok = !$bt && !empty($c['valid']); $u = parse_ua((string) ($c['ua'] ?? ''));
        $ck = $key(strtotime($c['ts'] ?? '')); if (isset($chart[$ck])) $chart[$ck][$ok ? 'valid' : 'blocked']++;
        $inc('device', $bt ? 'Bot' : $u['device']); $inc('os', preg_replace('/\s.*$/', '', $u['os'])); $inc('browser', $u['browser']); $inc('app', $u['app'] ?: 'Browser (no app)');
        if ($ok) $inc('states', $c['region'] ?? '');
        $inc('offers', isset($byAs[$c['aff']['as'] ?? '']) ? $titleOf($byAs[$c['aff']['as']]['offerId']) : 'Offer');
        $inc('isp', $c['isp'] ?? ($c['org'] ?? ''));
        if ($bt) $inc('bots', $bt); elseif (!$ok) $inc('blocked', $reasonsAll[(string) ($c['reason'] ?? '')] ?? 'Blocked');
    }
    foreach ($brk as &$g) { arsort($g); $g = array_slice($g, 0, 8, true); } unset($g);
    $sum['chart'] = $chartOut($chart); $sum['byDay'] = $byDay; $sum['brk'] = $brk;
    $reasons = ['non-us-ip' => 'Not US', 'geo-lookup-failed' => 'Not US', 'aff-cap-daily' => 'Daily cap reached', 'aff-cap-weekly' => 'Weekly cap reached',
        'aff-offer-paused' => 'Offer paused', 'aff-offer-off' => 'Offer off', 'aff-not-approved' => 'Account not active'];
    $rows = []; $offs = aff_offers_by_id();
    foreach (array_slice($inRange, ($page - 1) * 50, 50) as $c) {
        $oid = $byAs[$c['aff']['as'] ?? '']['offerId'] ?? '';
        $ua = parse_ua((string) ($c['ua'] ?? ''));
        $bot = click_bot($c);
        $rows[] = ['ts' => $c['ts'], 'offer' => isset($byAs[$c['aff']['as'] ?? '']) ? $titleOf($byAs[$c['aff']['as']]['offerId']) : 'Offer',
            'clickId' => $c['aff']['clickId'] ?? '', 'subs' => (object) ($c['aff']['subs'] ?? []), 'image' => isset($offs[$oid]) ? $imgUrl($offs[$oid]) : '',
            'country' => $c['country'] ?? null, 'region' => $c['region'] ?? null, 'city' => $c['city'] ?? null,
            'device' => $ua['device'], 'os' => $ua['os'], 'browser' => $ua['browser'], 'app' => $ua['app'], 'zip' => $c['zip'] ?? null,
            'det' => ['unique' => ($firstOf[($c['aff']['as'] ?? '') . '|' . ($c['ip'] ?? '')] ?? '') === ($c['ts'] ?? '') . '|' . ($c['s2'] ?? ''),
                'ref' => (string) ($c['ref'] ?? ''), 'ip' => (string) ($c['ip'] ?? ''), 'browser' => $ua['browser'] . ($ua['app'] ? ' (' . $ua['app'] . ')' : ''),
                'brand' => $brand((string) ($c['ua'] ?? ''), $ua), 'os' => $ua['os'], 'model' => $ua['model'], 'platform' => preg_replace('/\s.*$/', '', $ua['os']),
                'lang' => (string) ($c['lang'] ?? ''), 'device' => $ua['device'], 'city' => (string) ($c['city'] ?? ''), 'region' => (string) ($c['region'] ?? ''),
                'country' => (string) ($c['country'] ?? ''), 'isp' => (string) ($c['isp'] ?? ($c['org'] ?? ''))],
            'result' => $bot ? 'Bot' : (!empty($c['valid']) ? 'Valid' : ($reasons[(string) ($c['reason'] ?? '')] ?? 'Blocked'))];
    }
    out(['total' => $n, 'page' => $page, 'pages' => $pages, 'rows' => $rows, 'sum' => $sum]);
}

// ---------- conversions ----------
if ($a === 'conversions') {
    $page = max(1, (int) ($_GET['page'] ?? 1)); $kind = in_array($_GET['kind'] ?? '', ['sale', 'event'], true) ? $_GET['kind'] : '';
    $rows = []; $sum = ['sales' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'partials' => 0, 'earned' => 0.0];
    $key = fn($t) => (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format($byDay ? 'Y-m-d' : 'G'); $chart = [];
    if ($byDay) for ($d = $rs; $d->getTimestamp() < $ce; $d = $d->modify('+1 day')) $chart[$d->format('Y-m-d')] = ['approved' => 0, 'pending' => 0];
    else for ($h = 0; $h < 24; $h++) $chart[(string) $h] = ['approved' => 0, 'pending' => 0];
    require_once __DIR__ . '/../includes/ua.php';
    $clk = []; foreach ($myClicks() as $c) if (!empty($c['s2'])) $clk[$c['s2']] = $c;
    $brk = ['device' => [], 'os' => [], 'browser' => [], 'app' => [], 'states' => [], 'offers' => [], 'isp' => [], 'status' => [], 'partials' => []];
    $inc = function ($g, $k) use (&$brk) { $k = (string) $k; if ($k === '') return; $brk[$g][$k] = ($brk[$g][$k] ?? 0) + 1; };
    $evN = ['lead' => 'Form filled', 'prospect' => 'Form filled', 'bundle' => 'Bundle selected', 'decline' => 'Declined'];
    foreach ($myLedger() as $r) {
        $t = strtotime($r['ts'] ?? ''); if ($t < $s0 || $t >= $e0) continue;
        if (($r['kind'] ?? '') !== 'sale') $inc('partials', $evN[$r['event'] ?? ''] ?? ucfirst((string) ($r['event'] ?? '')));
        else {
            $inc('status', ucfirst((string) ($r['status'] ?? 'pending'))); $inc('offers', $titleOf($r['offerId'] ?? ''));
            $c = $clk[$r['ourId'] ?? ''] ?? null;
            if ($c) { $u = parse_ua((string) ($c['ua'] ?? '')); $inc('device', $u['device']); $inc('os', preg_replace('/\s.*$/', '', $u['os'])); $inc('browser', $u['browser']);
                $inc('app', $u['app'] ?: 'Browser (no app)'); $inc('states', $c['region'] ?? ''); $inc('isp', $c['isp'] ?? ($c['org'] ?? '')); }
        }
        if (($r['kind'] ?? '') === 'sale') { $sum['sales']++; $st = (string) ($r['status'] ?? ''); if (isset($sum[$st])) $sum[$st]++; if ($st === 'approved') $sum['earned'] += (float) ($r['payout'] ?? 0);
            $ck = $key($t); if (isset($chart[$ck]) && $st !== 'declined') $chart[$ck][$st === 'approved' ? 'approved' : 'pending']++; }
        else $sum['partials']++;
        if ($kind !== '' && $r['kind'] !== $kind) continue;
        $rows[] = ['ts' => $r['ts'], 'lastTs' => $r['lastTs'], 'id' => $r['id'], 'kind' => $r['kind'], 'event' => $r['event'], 'status' => $r['status'],
            'payout' => $r['payout'], 'offer' => $titleOf($r['offerId']), 'clickId' => $r['affClickId'], 'subs' => (object) $r['subs']];
    }
    usort($rows, fn($x, $y) => strtotime($y['ts']) <=> strtotime($x['ts']));
    $n = count($rows); $pages = max(1, (int) ceil($n / 50)); $page = min($page, $pages);
    foreach ($brk as &$g) { arsort($g); $g = array_slice($g, 0, 8, true); } unset($g);
    $sum['earned'] = round($sum['earned'], 2); $sum['byDay'] = $byDay; $sum['brk'] = $brk;
    $sum['chart'] = $chartOut($chart);
    out(['total' => $n, 'page' => $page, 'pages' => $pages, 'rows' => array_slice($rows, ($page - 1) * 50, 50), 'sum' => $sum]);
}

// ---------- postback ----------
require_once __DIR__ . '/../includes/aff-postbacks.php';
// A postback URL must be http(s), on a public host (never our server or a private network).
$pbOk = fn($u) => $u === '' || (preg_match('#^https?://[^\s]+$#i', $u) && strlen($u) <= 1000 && aff_public_target($u) !== null);
if ($a === 'postback') {
    $log = array_map(fn($r) => ['ts' => $r['ts'], 'what' => $r['what'], 'url' => $r['url'], 'code' => $r['code'], 'ok' => $r['ok'], 'ms' => $r['ms'], 'error' => !empty($r['error']) ? 'Could not reach your server' : ''],
        array_values(array_filter(db_read('aff-postback-log.json', []), fn($r) => (int) ($r['affId'] ?? 0) === $myId)));
    out(['url' => (string) ($me['postback']['url'] ?? ''), 'eventUrl' => (string) ($me['postback']['eventUrl'] ?? ''), 'log' => array_slice(array_reverse($log), 0, 50)]);
}
// The postback is set by our team (CRM → Affiliates → the affiliate → Postback); affiliates only see it.
if ($a === 'postback_save' || $a === 'postback_test') bad(403, 'Your postback is set up by our team. Send your postback URL in your Telegram group.');

// ---------- finance ----------
if ($a === 'finance') {
    $f = aff_finance($myId, null, null, aff_terms($me));
    $f['payouts'] = array_map(fn($p) => ['paidAt' => $p['paidAt'], 'amount' => $p['amount'], 'method' => $p['method'] ?? '', 'ref' => $p['ref'] ?? ''], $f['payouts']);
    out($f + ['method' => $me['payment']['method'] ?? '']);
}

// ---------- profile / settings ----------
$profile = fn($r) => ['id' => (int) $r['id'], 'name' => $r['name'], 'email' => $r['email'], 'telegram' => $r['telegram'] ?? '', 'company' => $r['company'] ?? '',
    'country' => $r['country'] ?? '', 'timezone' => aff_tz($r['timezone'] ?? ''), 'terms' => aff_terms($r), 'payment' => $r['payment'] ?? ['method' => '', 'details' => (object) []]];
if ($a === 'me') out(['me' => $profile($me), 'zones' => DateTimeZone::listIdentifiers(), 'countries' => AFF_COUNTRIES]);
if ($a === 'settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $s('name', 80); $tg = ltrim($s('telegram', 41), '@'); $country = $s('country', 60);
    if (mb_strlen($name) < 2) bad(400, 'Please enter your name.');
    if (!preg_match('/^[A-Za-z0-9_]{4,40}$/', $tg)) bad(400, 'Please enter a valid Telegram username.');
    if (!in_array($country, AFF_COUNTRIES, true) && $country !== ($me['country'] ?? '')) bad(400, 'Please pick your country from the list.');
    $zone = $s('timezone', 60);
    if (!in_array($zone, DateTimeZone::listIdentifiers(), true)) bad(400, 'Please pick a time zone from the list.');
    $method = in_array($in['payMethod'] ?? '', ['wire', 'usdt'], true) ? $in['payMethod'] : '';
    $det = is_array($in['pay'] ?? null) ? $in['pay'] : [];
    $fields = $method === 'wire' ? ['beneficiary', 'bank', 'account', 'swift', 'bankAddress', 'beneficiaryAddress'] : ($method === 'usdt' ? ['network', 'address'] : []);
    $pay = []; foreach ($fields as $f) $pay[$f] = mb_substr(trim((string) ($det[$f] ?? '')), 0, 160);
    if ($method === 'usdt' && !in_array($pay['network'], ['TRC20', 'ERC20', 'BEP20'], true)) bad(400, 'Pick the USDT network.');
    if ($method === 'usdt' && !preg_match('/^[A-Za-z0-9]{25,64}$/', $pay['address'])) bad(400, 'Please check the USDT address.');
    if ($method === 'wire' && ($pay['beneficiary'] === '' || $pay['bank'] === '' || $pay['account'] === '')) bad(400, 'Please fill beneficiary name, bank and account / IBAN.');
    $company = $s('company', 80);
    $r = aff_update($myId, function ($r) use ($name, $tg, $country, $zone, $method, $pay, $company) {
        $r['name'] = $name; $r['telegram'] = '@' . $tg; $r['country'] = $country; $r['timezone'] = $zone; $r['company'] = $company;
        $r['payment'] = ['method' => $method, 'details' => (object) $pay, 'updatedAt' => gmdate('c')];
        return $r;
    });
    if (!$r) bad(500, 'Could not save. Try again.');
    out(['ok' => true, 'me' => $profile($r)]);
}
if ($a === 'password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cur = (string) ($in['current'] ?? ''); $new = (string) ($in['new'] ?? '');
    if (aff_hits('pwchange', 900) >= 8) bad(429, 'Too many tries. Wait 15 minutes.');
    if (!password_verify($cur, $me['passHash'])) { aff_hit('pwchange', 900); bad(400, 'The current password is wrong.'); }
    if (strlen($new) < 8 || strlen($new) > 200) bad(400, 'The new password must be at least 8 characters.');
    $r = aff_update($myId, function ($r) use ($new) { $r['passHash'] = password_hash($new, PASSWORD_DEFAULT); $r['passwordChangedAt'] = gmdate('c'); return $r; });
    if (!$r) bad(500, 'Could not save. Try again.');
    aff_login_as($r);   // this session stays logged in with the new password; others are logged out
    out(['ok' => true]);
}

// ---------- Telegram updates ----------
if ($a === 'tg') {
    require_once __DIR__ . '/../includes/telegram.php';
    out(['ready' => tg_ready(), 'connected' => !empty($me['tgChatId']), 'user' => (string) ($me['tgUser'] ?? ''), 'link' => empty($me['tgChatId']) ? tg_connect_link($myId) : null,
        'bot' => tg_ready() ? '@' . tg_config()['username'] : '']);
}
if ($a === 'tg_disconnect' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    aff_update($myId, function ($r) { unset($r['tgChatId'], $r['tgUser'], $r['tgConnectedAt'], $r['tgLink']); return $r; }) ?: bad(500, 'Could not save. Try again.');
    out(['ok' => true]);
}

// ---------- offer preview ----------
// Opens the offer's landing page: the destination link is followed on our server to its last page, and that page opens
// without any query string (no network ids, no click ids). Worked out once a day per offer, so the network sees
// at most one click a day for previews, never one per affiliate.
if ($a === 'preview') {
    $k = (string) ($_GET['k'] ?? ''); $nets = networks_list(); $target = null;
    foreach ($offers as $oid => $o) {
        if (!hash_equals($pubId($oid), $k)) continue;
        $mineHas = (bool) array_filter($mine, fn($x) => $x['offerId'] === $oid);
        if (!$mineHas && empty($meta[$oid]['shown'])) break;
        if (!aff_offer_runs($o, $nets)) break;
        $vk = is_string($_GET['v'] ?? null) ? $_GET['v'] : ''; $vlink = null;
        foreach ($o['variations'] ?? [] as $vv) if (($vv['key'] ?? '') === $vk) $vlink = $vv['link'];
        if (!$vlink && !empty($o['variations'][0]['link'])) { $vlink = $o['variations'][0]['link']; $vk = $o['variations'][0]['key']; }   // variations only: the first one
        $ck = $oid . ($vlink ? '|' . $vk : '');
        $cache = db_read('aff-previews.json', []);
        if (!empty($cache[$ck]['url']) && ($cache[$ck]['at'] ?? 0) > time() - 86400) { $target = $cache[$ck]['url']; break; }
        $map = db_read('offers-map.json', []); $url = (string) ($vlink ?: ($map[$oid] ?? ($o['link'] ?? '')));
        if (!preg_match('#^https?://#i', $url) || !function_exists('curl_init')) break;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 10, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1']);
        $body = (string) curl_exec($ch); $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL); curl_close($ch);
        // Pages that move on with a meta refresh or a script still count: follow one of those too.
        if (preg_match('#http-equiv=["\']?refresh["\']?[^>]*url=([^"\'>\s]+)#i', $body, $mm) || preg_match('#(?:window\.)?location(?:\.href)?\s*=\s*["\'](https?://[^"\']+)#i', $body, $mm)) $final = html_entity_decode($mm[1]);
        $p = parse_url($final);
        if (!$p || empty($p['host'])) break;
        $target = ($p['scheme'] ?? 'https') . '://' . $p['host'] . ($p['path'] ?? '/');
        $cache[$ck] = ['url' => $target, 'at' => time()];
        db_write('aff-previews.json', $cache);
        break;
    }
    if (!$target) { header('Content-Type: text/html; charset=utf-8'); echo '<!doctype html><meta charset="utf-8"><title>Preview</title><p style="font:16px sans-serif;padding:40px;text-align:center">The preview for this offer is not available right now.</p>'; exit; }
    header('Referrer-Policy: no-referrer');
    header('Location: ' . $target, true, 302);
    exit;
}

// ---------- product image ----------
if ($a === 'img') {
    $k = (string) ($_GET['k'] ?? '');
    foreach ($offers as $oid => $o) {
        if (!hash_equals($imgKey($oid), $k)) continue;
        $f = aff_img_file($o);
        if ($f === '') break;
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif'][strtolower(pathinfo($f, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        header('Content-Type: ' . $mime); header('Cache-Control: private, max-age=86400'); header('X-Content-Type-Options: nosniff');
        readfile($f); exit;
    }
    http_response_code(404); exit;
}

bad(404, 'Unknown request');
