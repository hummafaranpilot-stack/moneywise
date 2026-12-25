<?php
/**
 * CRM → TopNotchAds → Connectors (admin only): how an affiliate click is passed on to the network, per offer.
 * data/aff-connectors.json  { offerId | "net:<network>|<account>": { rows: [ {key, val} ], updatedAt } }
 *   A network connector covers every offer of that network account; an offer's own connector overrides it.
 *   key = the network's parameter name; val = one of our affiliate macros or a fixed value:
 *   {click_id} our click id for the visit (required: the network's postback brings it back)
 *   {aff_id}   the affiliate's ID          {sub1}…{sub5}  the affiliate's own sub ids          anything else = fixed value
 * Offers without a connector keep using their Link Builder parameters for affiliate clicks.
 *
 * GET                          offers open to affiliates (with their Link Builder rows) + saved connectors
 * POST {action: "save", offerId, rows}     POST {action: "delete", offerId}
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/affiliates.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');
function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

$offers = aff_offers_by_id();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $meta = aff_offer_meta(); $con = aff_connectors(); $list = [];
    foreach ($offers as $id => $o) {
        if (empty($meta[$id]['shown']) && !isset($con[$id])) continue;
        $list[] = ['id' => $id, 'name' => $o['name'] ?? $id, 'title' => aff_offer_title($o, $meta), 'network' => $o['network'] ?? '', 'account' => $o['account'] ?? '',
            'link' => (string) ($o['link'] ?? ''), 'shown' => !empty($meta[$id]['shown']), 'lb' => array_values(array_filter($o['params'] ?? [], fn($r) => ($r['key'] ?? '') !== ''))];
    }
    usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    // Network accounts: every network + account that has at least one offer.
    $nets = [];
    foreach ($offers as $id => $o) {
        $k = aff_net_key($o);
        if (!isset($nets[$k])) $nets[$k] = ['id' => $k, 'network' => $o['network'] ?? '', 'account' => $o['account'] ?? '', 'offers' => 0, 'shown' => 0, 'link' => (string) ($o['link'] ?? '')];
        $nets[$k]['offers']++; if (!empty($meta[$id]['shown'])) $nets[$k]['shown']++;
    }
    $nets = array_values($nets); usort($nets, fn($a, $b) => strcasecmp($a['network'] . $a['account'], $b['network'] . $b['account']));
    echo json_encode(['offers' => $list, 'networks' => $nets, 'connectors' => (object) $con]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'GET or POST');
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) fail(415, 'JSON only');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$oid = (string) ($in['offerId'] ?? '');
$netKeys = []; foreach ($offers as $o) $netKeys[aff_net_key($o)] = 1;
if (!isset($offers[$oid]) && !isset($netKeys[$oid]) && !(($in['action'] ?? '') === 'delete' && isset(aff_connectors()[$oid]))) fail(404, 'Offer or network not found');

if (($in['action'] ?? '') === 'delete') {
    db_update(AFF_CONNECTORS_FILE, function ($m) use ($oid) { unset($m[$oid]); return $m; }) or fail(500, 'Could not save');
    echo json_encode(['ok' => true]); exit;
}
if (($in['action'] ?? '') !== 'save') fail(400, 'Unknown action');
$rows = []; $seen = []; $hasClick = false;
foreach (is_array($in['rows'] ?? null) ? $in['rows'] : [] as $r) {
    $k = trim((string) ($r['key'] ?? '')); $v = trim((string) ($r['val'] ?? ''));
    if ($k === '' && $v === '') continue;
    if (!preg_match('/^[A-Za-z0-9_.\\-\\[\\]]{1,60}$/', $k)) fail(400, 'Parameter names may only have letters, numbers and _ - . [ ] (got "' . $k . '")');
    if (isset($seen[strtolower($k)])) fail(400, 'The parameter "' . $k . '" is there twice');
    if ($v === '' || mb_strlen($v) > 200) fail(400, 'Every parameter needs a value (pick a macro or type a fixed value)');
    $seen[strtolower($k)] = 1;
    if ($v === '{click_id}') $hasClick = true;
    $rows[] = ['key' => $k, 'val' => $v];
}
if (!$rows) fail(400, 'Add at least one parameter');
if (!$hasClick) fail(400, 'One parameter must carry {click_id}: the network sends it back in its postback, and that is how sales are matched to the affiliate');
$row = ['rows' => $rows, 'updatedAt' => gmdate('c')];
db_update(AFF_CONNECTORS_FILE, function ($m) use ($oid, $row) { $m[$oid] = $row; return $m; }) or fail(500, 'Could not save');
echo json_encode(['ok' => true, 'connector' => $row]);
