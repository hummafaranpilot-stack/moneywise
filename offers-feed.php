<?php
/**
 * Read-only offers feed for outside tools (e.g. the local MuneebTool), protected by a key.
 *
 *   GET /offers-feed.php?key=KEY                     every offer, with its CRM category
 *   GET /offers-feed.php?key=KEY&category=favourites only one category (favourites|ready|active|hidden)
 *   GET /offers-feed.php?key=KEY&id=OFFER_ID         one offer
 *   GET /offers-feed.php?show_key=1                  (logged-in admin only) shows the key
 *
 * Categories match the CRM Offers tab:
 *   favourites  starred, running this week
 *   ready       ready to launch (readyWeek = the Monday it launches)
 *   active      every other offer of an Active or Pending network
 *   hidden      disabled offers, or offers whose network is Paused (not shown in the CRM)
 *
 * The key is created on first use and stored in data/api-key.txt (gitignored, web-denied).
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/store.php';
no_cache_headers();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

define('KEY_FILE', DATA_DIR . '/api-key.txt');
function api_key() {
    $k = is_file(KEY_FILE) ? trim((string) file_get_contents(KEY_FILE)) : '';
    if ($k === '') { $k = bin2hex(random_bytes(20)); @file_put_contents(KEY_FILE, $k); }
    return $k;
}

if (!empty($_GET['show_key'])) {
    require_once __DIR__ . '/includes/auth.php';
    require_login_api();
    echo json_encode(['key' => api_key()]);
    exit;
}

if (!hash_equals(api_key(), (string) ($_GET['key'] ?? ''))) {
    http_response_code(401);
    echo json_encode(['error' => 'missing or wrong key']);
    exit;
}

$lc = fn($v) => strtolower(trim((string) $v));
$netFile = file_exists(DATA_DIR . '/networks-live.json') ? 'networks-live.json' : 'networks.json';
$nets = array_values(array_filter(db_read($netFile, []), fn($n) => empty($n['deleted'])));
$netState = fn($n) => ($n['enabled'] ?? true) === false ? 'paused' : (!empty($n['pendingSince']) ? 'pending' : 'active');
$netOf = function ($o) use ($nets, $lc) {
    $same = array_values(array_filter($nets, fn($n) => $lc($n['name'] ?? '') === $lc($o['network'] ?? '')));
    foreach ($same as $n) if ($lc($n['identity'] ?? '') === $lc($o['account'] ?? '')) return $n;
    return count($same) === 1 ? $same[0] : null;
};

$host = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'moneywise2026.com');
$out = [];
foreach (db_read('offers.json', []) as $o) {
    if (!empty($o['deleted'])) continue;
    $n = $netOf($o);
    $ns = $n ? $netState($n) : null;
    if (($o['enabled'] ?? true) === false || $ns === 'paused') $cat = 'hidden';
    elseif (!empty($o['priority'])) $cat = 'favourites';
    elseif (($o['stage'] ?? '') === 'ready') $cat = 'ready';
    else $cat = 'active';

    $domain = $o['domain'] ?? 'moneywise2026.com';
    $id = $o['id'];
    if ($domain === 'direct') { $traffic = $o['link'] ?? ''; $pre = $direct = null; }
    else {
        $traffic = 'https://' . $domain . offer_path_prefix($domain) . $id;
        $pre = !empty($o['prelander']) ? $traffic . '?prelander=1' : null;
        $direct = !empty($o['prelander']) ? $traffic . '?prelander=0' : null;
    }
    $img = (string) ($o['image'] ?? '');
    $out[] = [
        'id'                => $id,
        'name'              => $o['name'] ?? '',
        'category'          => $cat,
        'readyWeek'         => $cat === 'ready' ? ($o['readyWeek'] ?? '') : '',
        'enabled'           => ($o['enabled'] ?? true) !== false,
        'network'           => $o['network'] ?? '',
        'identity'          => $o['account'] ?? '',
        'networkState'      => $ns,
        'networkColor'      => $n['color'] ?? null,
        'domain'            => $domain,
        'trafficLink'       => $traffic,
        'trafficLinkPrelander' => $pre,
        'trafficLinkDirect' => $direct,
        'destinationLink'   => $o['link'] ?? '',
        'payout'            => $o['payout'] ?? '',
        'conversionRate'    => $o['conversionRate'] ?? '',
        'dailyCap'          => $o['dailyCap'] ?? null,
        'weeklyCap'         => $o['cap'] ?? null,
        'weeklyThreshold'   => $o['weeklyThreshold'] ?? null,
        'weeklyThresholdType' => $o['weeklyThresholdType'] ?? 'conversions',
        'prelander'         => ($o['prelander'] ?? '') === 'live' ? 'live' : (($o['prelander'] ?? '') === 'needed' ? 'pending' : null),
        'image'             => $img !== '' ? ($img[0] === '/' ? $host . $img : $img) : null,
        'createdAt'         => $o['createdAt'] ?? null,
        'updatedAt'         => $o['updatedAt'] ?? null,
    ];
}

if (!empty($_GET['id'])) {
    $one = array_values(array_filter($out, fn($x) => $x['id'] === $_GET['id']));
    if (!$one) { http_response_code(404); echo json_encode(['error' => 'offer not found']); exit; }
    echo json_encode($one[0], JSON_UNESCAPED_SLASHES);
    exit;
}
$cat = $_GET['category'] ?? '';
if ($cat !== '') $out = array_values(array_filter($out, fn($x) => $x['category'] === $cat));
$order = ['favourites' => 0, 'ready' => 1, 'active' => 2, 'hidden' => 3];
usort($out, fn($a, $b) => ($order[$a['category']] <=> $order[$b['category']]) ?: strcasecmp($a['name'], $b['name']));
echo json_encode(['generatedAt' => gmdate('c'), 'count' => count($out), 'offers' => $out], JSON_UNESCAPED_SLASHES);
