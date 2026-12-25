<?php
/**
 * TopNotchAds affiliate tracking link:  https://topnotchads.com/t/<code>?click_id=...&sub1=...&sub5=...
 * (track.topnotchads.com/<code> works too, if that subdomain is ever set up.)
 *
 * <code> is the assignment's public code (data/aff-assignments.json), never our offer id.
 * The affiliate's click_id and sub1–sub5 are kept with the click (so the conversion can be sent back to their
 * postback) but are NOT passed to the network. The network gets the offer's own Link Builder parameters, filled
 * with OUR new click id (macros {clickid} {fbclid} {gclid} {ttclid}) and the affiliate's id as placement/campaign,
 * so the network never sees the affiliate and the affiliate never sees the network.
 *
 * Then the normal redirect (index.php) runs: US-only check, bot handling, pre-lander, click log, redirect.
 * Blocked here (blank page, logged as an invalid click): unknown/paused code, affiliate not approved, offer off,
 * the affiliate's daily or weekly cap reached (approved sales, New York days / Monday weeks).
 */
require_once __DIR__ . '/includes/affiliates.php';

// Only on the affiliate tracking domain (the two brands never link).
if (!preg_match('/^(www\.|track\.)?topnotchads\.com(:\d+)?$/i', (string) ($_SERVER['HTTP_HOST'] ?? ''))) { http_response_code(404); exit; }

// The code comes from the path only (/<code>), never from a ?code= the visitor adds.
$code = preg_match('#^/(?:trk/|t/)?([a-z0-9]{8})/?$#', (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), $cm) ? $cm[1] : '';
$in = $_GET;
$clip = fn($v, $n) => is_string($v) ? mb_substr(mb_scrub($v, 'UTF-8'), 0, $n) : '';

$as = null;
$codeVariant = '';
if (preg_match('/^[a-z0-9]{8}$/', $code)) foreach (aff_assignments() as $x) {
    if (($x['code'] ?? '') === $code) { $as = $x; break; }
    $k = array_search($code, $x['vcodes'] ?? [], true);
    if ($k !== false) { $as = $x; $codeVariant = (string) $k; break; }   // a landing page's own code
}

// What the affiliate sent: their affiliate id in sub1, their click id in sub2 (older links: click_id / clickid), own data in sub3–sub5.
$affClick = $clip($in['click_id'] ?? ($in['clickid'] ?? ($in['sub2'] ?? '')), 200);
$subs = [];
for ($i = 1; $i <= 5; $i++) { $v = $clip($in['sub' . $i] ?? '', 200); if ($v !== '') $subs['sub' . $i] = $v; }

// Our own click id for this visit: the network returns it in its postback and we match it to this click.
$ourId = 'tna' . bin2hex(random_bytes(8));

$block = function ($reason, $offerId = '') use ($as, $code, $affClick, $subs, $ourId) {
    $rec = ['ts' => gmdate('c'), 'offerId' => $offerId, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'country' => null, 'region' => null, 'city' => null, 'zip' => null,
        'valid' => false, 'redirected' => false, 'reason' => $reason, 's2' => $ourId,
        'aff' => ['id' => (int) ($as['affId'] ?? 0), 'as' => $as['id'] ?? '', 'code' => $code, 'clickId' => $affClick, 'subs' => (object) $subs],
        'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'ref' => substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 300), 'host' => substr((string) ($_SERVER['HTTP_HOST'] ?? ''), 0, 100)];
    if ($as) db_update('clicks-log.json', function ($l) use ($rec) { $l[] = $rec; return $l; });
    http_response_code($as ? 200 : 404);
    header('Content-Type: text/html');
    no_cache_headers();
    echo '<!doctype html><html><head><meta charset="utf-8"><title></title></head><body></body></html>';
    exit;
};

if (!$as) $block('aff-unknown-code');
if (($as['status'] ?? '') !== 'active') $block('aff-offer-paused', $as['offerId']);
$aff = null;
foreach (db_read('affiliates.json', []) as $a) if ((int) $a['id'] === (int) $as['affId']) { $aff = $a; break; }
if (!$aff || ($aff['status'] ?? '') !== 'approved') $block('aff-not-approved', $as['offerId']);
$offers = aff_offers_by_id();
$offer = $offers[$as['offerId']] ?? null;
if (!$offer || !aff_offer_runs($offer, networks_list())) $block('aff-offer-off', $as['offerId']);

// Caps: this affiliate's approved sales of this offer today / this week (New York).
if (!empty($as['capDaily']) || !empty($as['capWeekly'])) {
    $tz = new DateTimeZone('America/New_York');
    $day0 = (new DateTimeImmutable('today', $tz))->getTimestamp();
    $now = new DateTimeImmutable('now', $tz);
    $week0 = $now->setTime(0, 0)->modify('-' . ((int) $now->format('N') - 1) . ' days')->getTimestamp();
    $d = 0; $w = 0;
    foreach (aff_ledger() as $c) {
        if (($c['as'] ?? '') !== $as['id'] || ($c['kind'] ?? '') !== 'sale' || ($c['status'] ?? '') !== 'approved') continue;
        $t = strtotime($c['ts'] ?? '');
        if ($t >= $week0) $w++;
        if ($t >= $day0) $d++;
    }
    if (!empty($as['capDaily']) && $d >= $as['capDaily']) $block('aff-cap-daily', $as['offerId']);
    if (!empty($as['capWeekly']) && $w >= $as['capWeekly']) $block('aff-cap-weekly', $as['offerId']);
}

// The network's parameters from the offer's Link Builder rows, filled for this visit.
$fill = [
    '{clickid}' => $ourId, '{fbclid}' => $ourId, '{gclid}' => $ourId, '{ttclid}' => $ourId,
    '{ad_placement}' => 'a' . $aff['id'], '{campaign_id}' => 'a' . $aff['id'],
];
$net = [];
// A connector (CRM → Connectors) decides the network's parameters for affiliate clicks; else the Link Builder rows.
$conn = aff_connector_for($offer);   // the offer's own connector, else its network account's
if ($conn) {
    foreach ($conn['rows'] ?? [] as $r) {
        $k = (string) ($r['key'] ?? ''); $m = (string) ($r['val'] ?? ''); if ($k === '') continue;
        if ($m === '{click_id}') $net[$k] = $ourId;
        elseif ($m === '{aff_id}') $net[$k] = (string) $aff['id'];
        elseif (preg_match('/^\{sub([1-5])\}$/', $m, $sm)) { $sv = (string) ($subs['sub' . $sm[1]] ?? ''); if ($sv !== '') $net[$k] = $sv; }
        else $net[$k] = $m;
    }
}
foreach ($conn ? [] : ($offer['params'] ?? []) as $r) {
    $k = (string) ($r['key'] ?? ''); $m = (string) ($r['val'] ?? '');
    if ($k === '') continue;
    if (isset($fill[$m])) $net[$k] = $fill[$m];
    elseif ($m !== '' && $m[0] !== '{') $net[$k] = $m;   // a fixed value set in Link Builder goes as it is; other macros stay empty
}

// Hand over to the normal redirect with only these parameters (never the affiliate's own).
$_GET = ['offer' => $offer['id']] + $net;
if (($in['prelander'] ?? '') === '1') $_GET['prelander'] = '1';
if ($codeVariant !== '') $_GET['variant'] = $codeVariant;
elseif (is_string($in['variant'] ?? null) && preg_match('/^[a-z0-9-]{1,24}$/', $in['variant'])) $_GET['variant'] = $in['variant'];
$GLOBALS['AFF_CLICK'] = ['id' => (int) $aff['id'], 'as' => $as['id'], 'code' => $code, 'clickId' => $affClick, 'subs' => (object) $subs, 'ourId' => $ourId];
no_cache_headers();   // every visit gets its own click id: never a cached page
require __DIR__ . '/index.php';
