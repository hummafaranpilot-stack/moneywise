<?php
/**
 * CRM Postback URLs page data.
 *
 * GET → {
 *   offers:  offers whose postback is set up in Link Builder (the page builds their URL),
 *   manual:  postback URLs added by hand (crm-data-api.php store "postback-urls"),
 *   byOffer: { offerId: { last, count7d } }   postbacks that named the offer (offer=) or matched its click,
 *   byHost:  { domain:  { last, count7d } }   postbacks received on each of our domains,
 *   recent:  the 40 newest postbacks as received
 * }
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/postbacks.php';
require_once __DIR__ . '/includes/store.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

$offers = [];
foreach (db_read('offers.json', []) as $o) if (empty($o['deleted'])) $offers[$o['id']] = $o;
$clickOffer = [];
foreach (db_read('clicks-log.json', []) as $c) { if (($c['s2'] ?? '') !== '') $clickOffer[$c['s2']] = $c['offerId'] ?? ''; }

$weekAgo = time() - 7 * 86400;
$byOffer = []; $byHost = []; $recent = [];
$bump = function (&$arr, $k, $ts) use ($weekAgo) {
    if ($k === '' || $k === null) return;
    if (!isset($arr[$k])) $arr[$k] = ['last' => null, 'count7d' => 0, 'total' => 0];
    $arr[$k]['total']++;
    if (!$arr[$k]['last'] || $ts > $arr[$k]['last']) $arr[$k]['last'] = $ts;
    if (strtotime($ts) >= $weekAgo) $arr[$k]['count7d']++;
};
$all = db_read('postbacks.json', []);
foreach ($all as $pb) {
    $p = $pb['params'] ?? [];
    $cid = postback_click_id($p);
    $offerId = (string) ($clickOffer[$cid] ?? '');   // our click first; offer= only as a fallback
    if ($offerId === '' || !isset($offers[$offerId])) $offerId = (string) ($p['offer'] ?? '') ?: $offerId;
    $bump($byOffer, $offerId, $pb['ts']);
    $bump($byHost, $pb['host'] ?? '', $pb['ts']);
}
foreach (array_slice(array_reverse($all), 0, 40) as $pb) {
    $p = $pb['params'] ?? [];
    $cid = postback_click_id($p);
    $offerId = (string) ($clickOffer[$cid] ?? '');   // our click first; offer= only as a fallback
    if ($offerId === '' || !isset($offers[$offerId])) $offerId = (string) ($p['offer'] ?? '') ?: $offerId;
    $recent[] = [
        'ts' => $pb['ts'], 'host' => $pb['host'] ?? '', 'ip' => $pb['ip'] ?? '', 'params' => $p,
        'status' => status_name($p['status'] ?? '') ?? (($p['status'] ?? '') === '' ? null : 'unknown'),
        'clickid' => $cid, 'matched' => isset($clickOffer[$cid]), 'counted' => conversion_counts($pb['ts']),
        'offerId' => $offerId, 'offerName' => $offers[$offerId]['name'] ?? ($offerId ?: ''),
    ];
}

$lb = [];
foreach ($offers as $o) {
    if (empty($o['postback']['clickid'] ?? '') || empty($o['params'])) continue;
    $lb[] = ['id' => $o['id'], 'name' => $o['name'] ?? $o['id'], 'network' => $o['network'] ?? '', 'account' => $o['account'] ?? '',
             'domain' => $o['domain'] ?? '', 'image' => $o['image'] ?? '', 'color' => $o['color'] ?? '#64748b',
             'params' => $o['params'], 'postback' => $o['postback'], 'lbSavedAt' => $o['lbSavedAt'] ?? ($o['updatedAt'] ?? null)];
}
usort($lb, fn($a, $b) => strcasecmp($a['name'], $b['name']));

echo json_encode(['offers' => $lb, 'manual' => store_read('postback-urls'), 'byOffer' => $byOffer, 'byHost' => $byHost, 'recent' => $recent, 'now' => gmdate('c')]);
