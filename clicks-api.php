<?php
/**
 * CRM Clicks page data, all in New York time.
 *
 * GET ?range=today|yesterday|this_week|last_week|7d|30d   (weeks run Monday to Sunday)
 *     &offer=<offerId>  &status=valid|blocked|prelander|converted  &q=<ip, city, state, zip, click id, ISP>
 *     &page=<n>  (50 clicks a page, newest first)
 * Returns totals, a time series, breakdowns (device, OS, browser, app, state, offer, placement,
 * blocked reason, ISP) and the click rows with everything recorded about each click.
 * Device / OS / browser come from the user agent, recorded since the Clicks page was built.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/postbacks.php';
require_once __DIR__ . '/includes/ua.php';
require_once __DIR__ . '/includes/bots.php';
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
// One NY day (?date=YYYY-MM-DD), e.g. the manual conversion picker on the Dashboard.
$day = (string) ($_GET['date'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { $range = 'day'; $start = new DateTimeImmutable($day . ' 00:00', $tz); $end = $start->modify('+1 day'); }
// That NY day and the 30 days before it (?until=YYYY-MM-DD): a conversion can belong to an earlier click.
$until = (string) ($_GET['until'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $until)) { $range = 'day'; $end = (new DateTimeImmutable($until . ' 00:00', $tz))->modify('+1 day'); $start = $end->modify('-31 days'); }
$s0 = $start->getTimestamp(); $e0 = $end->getTimestamp();
$byDay = !in_array($range, ['today', 'yesterday', 'day'], true);

$fOffer = (string) ($_GET['offer'] ?? '');
$fStatus = (string) ($_GET['status'] ?? '');
$fSrc = in_array($_GET['source'] ?? '', ['own', 'aff'], true) ? $_GET['source'] : '';   // own traffic / TopNotchAds affiliates
$affNames = []; foreach (db_read('affiliates.json', []) as $a) $affNames[(int) $a['id']] = $a['name'] ?? '';
$q = strtolower(trim((string) ($_GET['q'] ?? '')));
$page = max(1, (int) ($_GET['page'] ?? 1));
const PAGE_SIZE = 50;

$offers = [];
foreach (db_read('offers.json', []) as $o) if (empty($o['deleted'])) $offers[$o['id']] = $o;
// Per offer: which link parameter carries each macro (set in Link Builder), e.g. {ad_placement} → sub_id1.
$paramFor = function ($offerId, $macro) use ($offers) {
    foreach ($offers[$offerId]['params'] ?? [] as $r) if (($r['val'] ?? '') === $macro) return $r['key'];
    return null;
};
$real = fn($v) => ($v === null || $v === '' || $v[0] === '{') ? null : $v;
$pbAll = db_read('postbacks.json', []);
$convByClick = conversions_by_click($pbAll);          // counted (Settings date onward): totals and the Converted filter
$convShown = conversions_by_click($pbAll, true);      // every conversion postback: shown on the click
$evByClick = events_by_click($pbAll);                 // partial events (lead, bundle) per click

$totals = ['total' => 0, 'valid' => 0, 'blocked' => 0, 'bots' => 0, 'prelander' => 0, 'converted' => 0, 'uniqueIps' => 0, 'withDevice' => 0];
$ips = [];
$series = [];
if ($byDay) { for ($d = $start; $d->getTimestamp() < $e0; $d = $d->modify('+1 day')) $series[$d->format('Y-m-d')] = ['valid' => 0, 'blocked' => 0]; }
else { for ($h = 0; $h < 24; $h++) $series[(string) $h] = ['valid' => 0, 'blocked' => 0]; }
$bd = ['device' => [], 'os' => [], 'browser' => [], 'app' => [], 'state' => [], 'offer' => [], 'placement' => [], 'reason' => [], 'isp' => [], 'bot' => []];
$inc = function ($k, $v) use (&$bd) { if ($v === null || $v === '') return; $bd[$k][$v] = ($bd[$k][$v] ?? 0) + 1; };
$rows = [];

foreach (db_read('clicks-log.json', []) as $c) {
    $t = strtotime($c['ts'] ?? '');
    if (!$t || $t < $s0 || $t >= $e0) continue;
    $id = $c['offerId'] ?? '';
    if ($fOffer !== '' && $id !== $fOffer) continue;
    if ($fSrc !== '' && ($fSrc === 'aff') !== !empty($c['aff'])) continue;
    // A bot passed our checks and was redirected, but is not counted as a valid click.
    $bot = !empty($c['valid']) ? click_bot($c) : null;
    $valid = !empty($c['valid']) && !$bot;
    $conv = ($c['s2'] ?? '') !== '' ? ($convByClick[$c['s2']] ?? null) : null;
    if ($fStatus === 'valid' && !$valid) continue;
    if ($fStatus === 'blocked' && (!empty($c['valid']))) continue;
    if ($fStatus === 'bot' && !$bot) continue;
    if ($fStatus === 'prelander' && empty($c['prelander'])) continue;
    if ($fStatus === 'converted' && !$conv) continue;

    $ua = parse_ua((string) ($c['ua'] ?? ''));
    $params = is_array($c['params'] ?? null) ? $c['params'] : [];
    $pk = $paramFor($id, '{ad_placement}');
    $placement = $real($pk ? ($params[$pk] ?? null) : null) ?? $real($params['placement'] ?? null);
    $ck = $paramFor($id, '{campaign_id}');
    $campaign = $real($ck ? ($params[$ck] ?? null) : null) ?? $real($params['campaign_id'] ?? null);

    $totals['total']++;
    if ($bot) $totals['bots']++; elseif ($valid) $totals['valid']++; else $totals['blocked']++;
    if (!empty($c['prelander'])) $totals['prelander']++;
    if ($conv) $totals['converted']++;
    if (!empty($c['ua'])) $totals['withDevice']++;
    if (!empty($c['ip'])) $ips[$c['ip']] = 1;
    $k = (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format($byDay ? 'Y-m-d' : 'G');
    if (isset($series[$k])) $series[$k][$valid ? 'valid' : 'blocked']++;   // bots go with blocked in the chart tooltip

    if (!empty($c['ua'])) {
        // Families for the charts: "iOS 17", "Android 14", "Windows", "macOS"; browsers without version.
        $os = $ua['os'];
        if (preg_match('/^(iOS|Android) (\d+)/', $os, $m)) $os = $m[1] . ' ' . $m[2];
        elseif (strpos($os, 'Windows') === 0) $os = 'Windows';
        elseif (strpos($os, 'macOS') === 0) $os = 'macOS';
        $inc('device', $ua['device']);
        $inc('os', $os);
        $inc('browser', preg_replace('/ [\d.]+$/', '', $ua['browser']));
        $inc('app', $ua['app'] ?: 'Browser (no app)');
    }
    if ($valid) $inc('state', $c['region'] ?? null);
    $inc('offer', $id);
    $inc('placement', $placement);
    if (!$valid && !$bot) $inc('reason', $c['reason'] ?? 'other');
    if ($bot) $inc('bot', $bot);
    $inc('isp', $c['isp'] ?? null);

    if ($q !== '') {
        $hay = strtolower(implode(' ', [$c['ip'] ?? '', $c['city'] ?? '', $c['region'] ?? '', $c['zip'] ?? '', $c['s2'] ?? '', $c['isp'] ?? '', $id, $offers[$id]['name'] ?? '', $ua['os'], $ua['browser'], $ua['model'], $placement ?? '']));
        if (strpos($hay, $q) === false) continue;
    }
    $cv = ($c['s2'] ?? '') !== '' ? ($convShown[$c['s2']] ?? null) : null;
    if ($cv && !$cv['payout'] && isset($offers[$id])) $cv['payout'] = offer_payout_number($offers[$id]);   // no payout sent: the offer's
    $rows[] = $c + ['_bot' => $bot, '_ua' => $ua, '_placement' => $placement, '_campaign' => $campaign, '_conv' => $cv];
}
$totals['uniqueIps'] = count($ips);

usort($rows, fn($a, $b) => strcmp($b['ts'], $a['ts']));
$matched = count($rows);
$rows = array_slice($rows, ($page - 1) * PAGE_SIZE, PAGE_SIZE);
$out = array_map(function ($c) use ($offers, $affNames) {
    $o = $offers[$c['offerId'] ?? ''] ?? null;
    return [
        'ts' => $c['ts'], 'offerId' => $c['offerId'] ?? '', 'offerName' => $o['name'] ?? ($c['offerId'] ?? ''), 'network' => $o['network'] ?? '', 'account' => $o['account'] ?? '', 'offerDomain' => $o['domain'] ?? '',
        'image' => $o['image'] ?? '', 'color' => $o['color'] ?? '#64748b',
        'ip' => $c['ip'] ?? '', 'country' => $c['country'] ?? null, 'region' => $c['region'] ?? null, 'city' => $c['city'] ?? null, 'zip' => $c['zip'] ?? null,
        'valid' => !empty($c['valid']) && !$c['_bot'], 'bot' => $c['_bot'], 'reason' => $c['reason'] ?? null, 'prelander' => !empty($c['prelander']), 's2' => $c['s2'] ?? '',
        'device' => $c['_ua']['device'], 'os' => $c['_ua']['os'], 'browser' => $c['_ua']['browser'], 'app' => $c['_ua']['app'], 'model' => $c['_ua']['model'],
        'ua' => $c['ua'] ?? '', 'ref' => $c['ref'] ?? '', 'lang' => $c['lang'] ?? '', 'host' => $c['host'] ?? '', 'params' => $c['params'] ?? null,
        'isp' => $c['isp'] ?? null, 'org' => $c['org'] ?? null, 'mobile' => $c['mobile'] ?? null, 'proxy' => $c['proxy'] ?? null, 'hosting' => $c['hosting'] ?? null,
        'tz' => $c['tz'] ?? null, 'lat' => $c['lat'] ?? null, 'lon' => $c['lon'] ?? null,
        'placement' => $c['_placement'], 'campaign' => $c['_campaign'], 'conversion' => $c['_conv'], 'chainFrom' => $c['chainFrom'] ?? null,
        'aff' => !empty($c['aff']) ? ['id' => (int) $c['aff']['id'], 'name' => $affNames[(int) $c['aff']['id']] ?? '', 'clickId' => $c['aff']['clickId'] ?? '', 'subs' => $c['aff']['subs'] ?? null] : null, 'events' => ($c['s2'] ?? '') !== '' ? ($GLOBALS['evByClick'][$c['s2']] ?? null) : null,
    ];
}, $rows);

$top = function ($arr, $n = 8) { arsort($arr); $o = []; foreach (array_slice($arr, 0, $n, true) as $k => $v) $o[] = [(string) $k, $v]; return $o; };
$breakdowns = [];
foreach ($bd as $k => $arr) $breakdowns[$k] = $top($arr, $k === 'offer' ? 10 : 8);
foreach ($breakdowns['offer'] as &$r) { $r[] = $offers[$r[0]]['name'] ?? $r[0]; } unset($r);

$offerList = [];
foreach ($offers as $o) $offerList[] = ['id' => $o['id'], 'name' => $o['name'] ?? $o['id']];
usort($offerList, fn($a, $b) => strcasecmp($a['name'], $b['name']));

$ser = [];
foreach ($series as $k => $v) $ser[] = ['key' => (string) $k] + $v;

echo json_encode([
    'range' => $range, 'from' => $start->format('c'), 'to' => $end->format('c'), 'now' => $now->format('c'), 'byDay' => $byDay,
    'totals' => $totals, 'series' => $ser, 'breakdowns' => $breakdowns,
    'rows' => $out, 'matched' => $matched, 'page' => $page, 'pages' => max(1, (int) ceil($matched / PAGE_SIZE)),
    'offers' => $offerList,
]);
