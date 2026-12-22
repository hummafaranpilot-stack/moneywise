<?php
/**
 * Public stats API: every stat of the Dashboard, read-only, protected by its own key (not the CRM password).
 *
 *   GET /public-stats-api.php?key=KEY                         everything for today
 *   GET /public-stats-api.php?key=KEY&range=this_week         today|yesterday|this_week|last_week|7d|30d|all (New York time)
 *   GET /public-stats-api.php?key=KEY&from=2026-11-01&to=2026-11-30   any dates (both included); from alone = up to now
 *   GET /public-stats-api.php?key=KEY&type=summary            summary | offers | networks | all (default)
 *   GET /public-stats-api.php?key=KEY&offer=glycoburn_bb      one offer
 *   GET /public-stats-api.php?key=KEY&network=Bioversity%20Labs   one network
 *   The key can also be sent as a header:  X-API-Key: KEY
 *
 *   GET  /public-stats-api.php?show_key=1   (logged-in admin) shows the key
 *   POST /public-stats-api.php?new_key=1    (logged-in admin) makes a new key; the old one stops working
 *
 * Same numbers as the Dashboard: valid = US, not blocked, not a bot; conversions count from the Settings date;
 * ones that matched no click (needs review) are left out; revenue = approved payout (offer payout when the network sends none).
 */
require_once __DIR__ . '/includes/db.php';
no_cache_headers();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

define('STATS_KEY_FILE', DATA_DIR . '/stats-api-key.txt');
function stats_key($renew = false) {
    $k = !$renew && is_file(STATS_KEY_FILE) ? trim((string) file_get_contents(STATS_KEY_FILE)) : '';
    if ($k === '') { $k = 'mws_' . bin2hex(random_bytes(20)); @file_put_contents(STATS_KEY_FILE, $k, LOCK_EX); }
    return $k;
}

if (!empty($_GET['show_key']) || !empty($_GET['new_key'])) {
    require_once __DIR__ . '/includes/auth.php';
    require_login_api();
    if (!empty($_GET['new_key']) && $_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST only']); exit; }
    echo json_encode(['key' => stats_key(!empty($_GET['new_key']))]);
    exit;
}

$given = (string) ($_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? ''));
if ($given === '' || !hash_equals(stats_key(), $given)) {
    usleep(800000);   // slows down guessing
    http_response_code(401);
    echo json_encode(['error' => 'missing or wrong key']);
    exit;
}

$range = (string) ($_GET['range'] ?? 'today');
$from = (string) ($_GET['from'] ?? ''); $to = (string) ($_GET['to'] ?? '');
$isDay = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v);
if ($from !== '' || $to !== '') {
    // Any dates: from and/or to (YYYY-MM-DD, New York). Only from = up to now; only to = from the first record.
    if (($from !== '' && !$isDay($from)) || ($to !== '' && !$isDay($to))) { http_response_code(400); echo json_encode(['error' => 'from and to must be dates like 2026-12-01']); exit; }
    if ($from !== '' && $to !== '' && $from > $to) { http_response_code(400); echo json_encode(['error' => 'from is after to']); exit; }
    $range = 'custom';
}
if (!in_array($range, ['today', 'yesterday', 'this_week', 'last_week', '7d', '30d', 'all', 'custom'], true)) { http_response_code(400); echo json_encode(['error' => 'range must be today, yesterday, this_week, last_week, 7d, 30d or all; or give from/to dates']); exit; }
$type = (string) ($_GET['type'] ?? 'all');
if (!in_array($type, ['all', 'summary', 'offers', 'networks'], true)) { http_response_code(400); echo json_encode(['error' => 'type must be all, summary, offers or networks']); exit; }
$fOffer = trim((string) ($_GET['offer'] ?? ''));
$fNet = strtolower(trim((string) ($_GET['network'] ?? '')));

// The Dashboard's own numbers, so both always agree.
define('MW_STATS_API', true);
$_GET = ['range' => $range, 'from' => $from, 'to' => $to];
ob_start();
include __DIR__ . '/dashboard-api.php';
$d = json_decode((string) ob_get_clean(), true);
header('Content-Type: application/json');
if (!is_array($d)) { http_response_code(500); echo json_encode(['error' => 'stats could not be built']); exit; }

$num = fn($v) => is_numeric($v) ? $v + 0 : 0;
$block = function ($t) use ($num) {
    $valid = $num($t['valid'] ?? 0);
    return [
        'clicks' => ['total' => $num($t['clicks'] ?? 0), 'valid' => $valid, 'blocked' => $num($t['blocked'] ?? 0), 'bots' => $num($t['bots'] ?? 0)],
        'conversions' => ['total' => $num($t['conv'] ?? 0), 'approved' => $num($t['approved'] ?? 0), 'pending' => $num($t['pending'] ?? 0), 'declined' => $num($t['declined'] ?? 0)],
        'revenue' => ['approved' => round($num($t['approvedUsd'] ?? 0), 2), 'pending' => round($num($t['pendingUsd'] ?? 0), 2), 'currency' => 'USD'],
        'cr' => $valid ? round($num($t['approved'] ?? 0) / $valid * 100, 2) : 0,
        'epc' => $valid ? round($num($t['approvedUsd'] ?? 0) / $valid, 2) : 0,
    ];
};

$offers = [];
foreach ($d['topOffers'] ?? [] as $o) {
    if (empty($o['exists'])) continue;
    if ($fOffer !== '' && $o['id'] !== $fOffer) continue;
    if ($fNet !== '' && strtolower($o['network'] ?? '') !== $fNet) continue;
    $offers[] = ['id' => $o['id'], 'name' => $o['name'], 'network' => $o['network'] ?? '', 'identity' => $o['account'] ?? '',
        'section' => ['week' => 'this_week', 'ready' => 'ready', 'active' => 'active'][$o['kind'] ?? 'active'] ?? 'active']
        + $block($o) + ['partials' => (object) ($o['events'] ?? [])];
}

// Networks: offers added up per network + identity.
$nets = [];
foreach ($offers as $o) {
    $k = strtolower($o['network'] . '|' . $o['identity']);
    if (!isset($nets[$k])) $nets[$k] = ['network' => $o['network'] ?: '(none)', 'identity' => $o['identity'], 'offers' => 0, 'clicks' => ['total' => 0, 'valid' => 0, 'blocked' => 0, 'bots' => 0],
        'conversions' => ['total' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0], 'revenue' => ['approved' => 0.0, 'pending' => 0.0, 'currency' => 'USD'], 'partials' => []];
    $n = &$nets[$k]; $n['offers']++;
    foreach (['clicks', 'conversions'] as $g) foreach ($n[$g] as $f => $_) $n[$g][$f] += $o[$g][$f];
    $n['revenue']['approved'] = round($n['revenue']['approved'] + $o['revenue']['approved'], 2);
    $n['revenue']['pending'] = round($n['revenue']['pending'] + $o['revenue']['pending'], 2);
    foreach ((array) $o['partials'] as $e => $c) $n['partials'][$e] = ($n['partials'][$e] ?? 0) + $c;
    unset($n);
}
$nets = array_values(array_map(function ($n) {
    $v = $n['clicks']['valid'];
    $n['cr'] = $v ? round($n['conversions']['approved'] / $v * 100, 2) : 0;
    $n['epc'] = $v ? round($n['revenue']['approved'] / $v, 2) : 0;
    $n['partials'] = (object) $n['partials'];
    return $n;
}, $nets));
usort($nets, fn($a, $b) => $b['revenue']['approved'] <=> $a['revenue']['approved'] ?: $b['clicks']['valid'] <=> $a['clicks']['valid']);

$filtered = $fOffer !== '' || $fNet !== '';
$out = [
    'range' => $range, 'timezone' => 'America/New_York', 'from' => $d['from'] ?? null, 'to' => $d['to'] ?? null, 'generatedAt' => $d['now'] ?? null,
];
if ($type === 'all' || $type === 'summary') {
    // With an offer or network filter, the summary is that selection's total.
    if ($filtered) {
        $sum = ['clicks' => 0, 'valid' => 0, 'blocked' => 0, 'bots' => 0, 'conv' => 0, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'approvedUsd' => 0, 'pendingUsd' => 0];
        foreach ($offers as $o) {
            foreach (['total' => 'clicks', 'valid' => 'valid', 'blocked' => 'blocked', 'bots' => 'bots'] as $a => $b) $sum[$b] += $o['clicks'][$a];
            foreach (['total' => 'conv', 'approved' => 'approved', 'pending' => 'pending', 'declined' => 'declined'] as $a => $b) $sum[$b] += $o['conversions'][$a];
            $sum['approvedUsd'] += $o['revenue']['approved']; $sum['pendingUsd'] += $o['revenue']['pending'];
        }
        $out['summary'] = $block($sum);
    } else {
        $out['summary'] = $block($d['totals'] ?? []);
        $out['previousPeriod'] = $block($d['prev'] ?? []);
        $out['partials'] = (object) (($d['events']['matched'] ?? []) ?: []);
    }
}
if ($type === 'all' || $type === 'offers') $out['offers'] = $offers;
if ($type === 'all' || $type === 'networks') $out['networks'] = $nets;
if ($type === 'all' && !$filtered) $out['series'] = array_map(fn($s) => ['key' => $s['key'], 'validClicks' => $s['valid'] ?? 0, 'invalidClicks' => $s['invalid'] ?? 0,
    'approved' => $s['approved'] ?? 0, 'pending' => $s['pending'] ?? 0, 'declined' => $s['declined'] ?? 0, 'revenue' => round($s['approvedUsd'] ?? 0, 2)], $d['series'] ?? []);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
