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
$fStatus = (string) ($_GET['status'] ?? '');
$q = strtolower(trim((string) ($_GET['q'] ?? '')));
$page = max(1, (int) ($_GET['page'] ?? 1));
const PAGE_SIZE = 50;

/** Device, OS, browser, in-app browser and phone model from a user agent string. */
function parse_ua($ua) {
    $r = ['device' => 'Unknown', 'os' => 'Unknown', 'browser' => 'Unknown', 'app' => '', 'model' => ''];
    if ($ua === '') return $r;
    $m = [];
    if (preg_match('/bot|crawl|spider|slurp|facebookexternalhit|curl|wget|python|headless|preview/i', $ua)) {
        $r['device'] = 'Bot';
    } elseif (preg_match('/iPad|Tablet|PlayBook|Silk|Kindle/i', $ua) || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)) {
        $r['device'] = 'Tablet';
    } elseif (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone/i', $ua)) {
        $r['device'] = 'Mobile';
    } else {
        $r['device'] = 'Desktop';
    }
    // OS
    if (preg_match('/(?:iPhone|CPU) OS (\d+)[_.](\d+)/', $ua, $m)) $r['os'] = 'iOS ' . $m[1] . '.' . $m[2];
    elseif (preg_match('/Android (\d+(?:\.\d+)?)/', $ua, $m)) $r['os'] = 'Android ' . $m[1];
    elseif (preg_match('/Windows NT (\d+\.\d+)/', $ua, $m)) $r['os'] = ['10.0' => 'Windows 10/11', '6.3' => 'Windows 8.1', '6.2' => 'Windows 8', '6.1' => 'Windows 7'][$m[1]] ?? 'Windows';
    elseif (preg_match('/Mac OS X (\d+)[_.](\d+)/', $ua, $m)) $r['os'] = 'macOS ' . $m[1] . '.' . $m[2];
    elseif (stripos($ua, 'CrOS') !== false) $r['os'] = 'ChromeOS';
    elseif (stripos($ua, 'Linux') !== false) $r['os'] = 'Linux';
    // In-app browsers (ads open inside these)
    if (preg_match('/FBAN|FBAV|FB_IAB|FBIOS/', $ua)) $r['app'] = 'Facebook';
    elseif (stripos($ua, 'Instagram') !== false) $r['app'] = 'Instagram';
    elseif (stripos($ua, 'Messenger') !== false) $r['app'] = 'Messenger';
    elseif (preg_match('/musical_ly|BytedanceWebview|TikTok/i', $ua)) $r['app'] = 'TikTok';
    elseif (stripos($ua, 'Snapchat') !== false) $r['app'] = 'Snapchat';
    elseif (stripos($ua, 'Pinterest') !== false) $r['app'] = 'Pinterest';
    elseif (preg_match('/GSA\//', $ua)) $r['app'] = 'Google app';
    // Browser
    if ($r['app'] !== '') $r['browser'] = $r['app'] . ' in-app';
    elseif (preg_match('/SamsungBrowser\/(\d+)/', $ua, $m)) $r['browser'] = 'Samsung Internet ' . $m[1];
    elseif (preg_match('/EdgA?\/(\d+)|EdgiOS\/(\d+)/', $ua, $m)) $r['browser'] = 'Edge ' . ($m[1] ?: ($m[2] ?? ''));
    elseif (preg_match('/OPR\/(\d+)|OPiOS\/(\d+)/', $ua, $m)) $r['browser'] = 'Opera ' . ($m[1] ?: ($m[2] ?? ''));
    elseif (preg_match('/FxiOS\/(\d+)|Firefox\/(\d+)/', $ua, $m)) $r['browser'] = 'Firefox ' . ($m[1] ?: ($m[2] ?? ''));
    elseif (preg_match('/CriOS\/(\d+)/', $ua, $m)) $r['browser'] = 'Chrome ' . $m[1];
    elseif (preg_match('/; wv\)/', $ua)) $r['browser'] = 'Android WebView';
    elseif (preg_match('/Chrome\/(\d+)/', $ua, $m)) $r['browser'] = 'Chrome ' . $m[1];
    elseif (preg_match('/Version\/(\d+(?:\.\d+)?).*Safari/', $ua, $m)) $r['browser'] = 'Safari ' . $m[1];
    elseif (stripos($ua, 'Safari') !== false) $r['browser'] = 'Safari';
    // Model: Facebook's FBDV, else the Android build model (Chrome's reduced "K" is not a model).
    if (preg_match('/FBDV\/([^;\]]+)/', $ua, $m)) $r['model'] = trim($m[1]);
    elseif (preg_match('/Android [\d.]+; ([^;)]+?)(?: Build\/[^;)]*)?[;)]/', $ua, $m) && trim($m[1]) !== 'K') $r['model'] = trim($m[1]);
    elseif (stripos($ua, 'iPhone') !== false) $r['model'] = 'iPhone';
    elseif (stripos($ua, 'iPad') !== false) $r['model'] = 'iPad';
    return $r;
}

$offers = [];
foreach (db_read('offers.json', []) as $o) if (empty($o['deleted'])) $offers[$o['id']] = $o;
// Per offer: which link parameter carries each macro (set in Link Builder), e.g. {ad_placement} → sub_id1.
$paramFor = function ($offerId, $macro) use ($offers) {
    foreach ($offers[$offerId]['params'] ?? [] as $r) if (($r['val'] ?? '') === $macro) return $r['key'];
    return null;
};
$real = fn($v) => ($v === null || $v === '' || $v[0] === '{') ? null : $v;
$convByClick = conversions_by_click(db_read('postbacks.json', []));

$totals = ['total' => 0, 'valid' => 0, 'blocked' => 0, 'prelander' => 0, 'converted' => 0, 'uniqueIps' => 0, 'withDevice' => 0];
$ips = [];
$series = [];
if ($byDay) { for ($d = $start; $d->getTimestamp() < $e0; $d = $d->modify('+1 day')) $series[$d->format('Y-m-d')] = ['valid' => 0, 'blocked' => 0]; }
else { for ($h = 0; $h < 24; $h++) $series[(string) $h] = ['valid' => 0, 'blocked' => 0]; }
$bd = ['device' => [], 'os' => [], 'browser' => [], 'app' => [], 'state' => [], 'offer' => [], 'placement' => [], 'reason' => [], 'isp' => []];
$inc = function ($k, $v) use (&$bd) { if ($v === null || $v === '') return; $bd[$k][$v] = ($bd[$k][$v] ?? 0) + 1; };
$rows = [];

foreach (db_read('clicks-log.json', []) as $c) {
    $t = strtotime($c['ts'] ?? '');
    if (!$t || $t < $s0 || $t >= $e0) continue;
    $id = $c['offerId'] ?? '';
    if ($fOffer !== '' && $id !== $fOffer) continue;
    $valid = !empty($c['valid']);
    $conv = ($c['s2'] ?? '') !== '' ? ($convByClick[$c['s2']] ?? null) : null;
    if ($fStatus === 'valid' && !$valid) continue;
    if ($fStatus === 'blocked' && $valid) continue;
    if ($fStatus === 'prelander' && empty($c['prelander'])) continue;
    if ($fStatus === 'converted' && !$conv) continue;

    $ua = parse_ua((string) ($c['ua'] ?? ''));
    $params = is_array($c['params'] ?? null) ? $c['params'] : [];
    $pk = $paramFor($id, '{ad_placement}');
    $placement = $real($pk ? ($params[$pk] ?? null) : null) ?? $real($params['placement'] ?? null);
    $ck = $paramFor($id, '{campaign_id}');
    $campaign = $real($ck ? ($params[$ck] ?? null) : null) ?? $real($params['campaign_id'] ?? null);

    $totals['total']++;
    $valid ? $totals['valid']++ : $totals['blocked']++;
    if (!empty($c['prelander'])) $totals['prelander']++;
    if ($conv) $totals['converted']++;
    if (!empty($c['ua'])) $totals['withDevice']++;
    if (!empty($c['ip'])) $ips[$c['ip']] = 1;
    $k = (new DateTimeImmutable('@' . $t))->setTimezone($tz)->format($byDay ? 'Y-m-d' : 'G');
    if (isset($series[$k])) $series[$k][$valid ? 'valid' : 'blocked']++;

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
    if (!$valid) $inc('reason', $c['reason'] ?? 'other');
    $inc('isp', $c['isp'] ?? null);

    if ($q !== '') {
        $hay = strtolower(implode(' ', [$c['ip'] ?? '', $c['city'] ?? '', $c['region'] ?? '', $c['zip'] ?? '', $c['s2'] ?? '', $c['isp'] ?? '', $id, $offers[$id]['name'] ?? '', $ua['os'], $ua['browser'], $ua['model'], $placement ?? '']));
        if (strpos($hay, $q) === false) continue;
    }
    $rows[] = $c + ['_ua' => $ua, '_placement' => $placement, '_campaign' => $campaign, '_conv' => $conv];
}
$totals['uniqueIps'] = count($ips);

usort($rows, fn($a, $b) => strcmp($b['ts'], $a['ts']));
$matched = count($rows);
$rows = array_slice($rows, ($page - 1) * PAGE_SIZE, PAGE_SIZE);
$out = array_map(function ($c) use ($offers) {
    $o = $offers[$c['offerId'] ?? ''] ?? null;
    return [
        'ts' => $c['ts'], 'offerId' => $c['offerId'] ?? '', 'offerName' => $o['name'] ?? ($c['offerId'] ?? ''), 'network' => $o['network'] ?? '',
        'image' => $o['image'] ?? '', 'color' => $o['color'] ?? '#64748b',
        'ip' => $c['ip'] ?? '', 'country' => $c['country'] ?? null, 'region' => $c['region'] ?? null, 'city' => $c['city'] ?? null, 'zip' => $c['zip'] ?? null,
        'valid' => !empty($c['valid']), 'reason' => $c['reason'] ?? null, 'prelander' => !empty($c['prelander']), 's2' => $c['s2'] ?? '',
        'device' => $c['_ua']['device'], 'os' => $c['_ua']['os'], 'browser' => $c['_ua']['browser'], 'app' => $c['_ua']['app'], 'model' => $c['_ua']['model'],
        'ua' => $c['ua'] ?? '', 'ref' => $c['ref'] ?? '', 'lang' => $c['lang'] ?? '', 'host' => $c['host'] ?? '', 'params' => $c['params'] ?? null,
        'isp' => $c['isp'] ?? null, 'org' => $c['org'] ?? null, 'mobile' => $c['mobile'] ?? null, 'proxy' => $c['proxy'] ?? null, 'hosting' => $c['hosting'] ?? null,
        'tz' => $c['tz'] ?? null, 'lat' => $c['lat'] ?? null, 'lon' => $c['lon'] ?? null,
        'placement' => $c['_placement'], 'campaign' => $c['_campaign'], 'conversion' => $c['_conv'],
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
