<?php
/**
 * Saved lists for the CRM: settings, domains, fb-pages, ad-accounts, postback-urls (see includes/store.php).
 *
 * GET  ?store=<name>                                  → the list (settings: an object, without the password hash)
 * POST { store, _action: 'create', item }             → adds an item (gets an id)
 * POST { store, _action: 'update', id, item }         → changes the given fields of one item
 * POST { store, _action: 'delete', id }               → removes one item
 * POST { store: 'settings', _action: 'save', item }   → saves settings; a new password needs currentPassword
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/store.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

// Fields each list keeps; anything else sent is ignored.
const STORE_FIELDS = [
    'domains' => ['domain', 'linkPath', 'type', 'identity', 'registrar', 'expires', 'ssl', 'rootText', 'status', 'notes'],
    'fb-pages' => ['name', 'pageId', 'url', 'identity', 'status', 'notes'],
    'ad-accounts' => ['accountId', 'name', 'identity', 'network', 'bm', 'offers', 'pages', 'currency', 'limit', 'payment', 'status', 'notes'],
    'postback-urls' => ['network', 'domain', 'url', 'notes'],
];

function clean_item($store, $in) {
    $out = [];
    foreach (STORE_FIELDS[$store] as $k) {
        if (!array_key_exists($k, $in)) continue;
        $v = $in[$k];
        if (is_array($v)) $out[$k] = array_values(array_filter(array_map(fn($x) => trim((string) $x), $v), fn($x) => $x !== ''));
        else $out[$k] = trim((string) $v);
    }
    if (isset($out['linkPath']) && !in_array($out['linkPath'], ['offerid', 'o_id', 'root'], true)) $out['linkPath'] = '';
    if (isset($out['domain'])) $out['domain'] = strtolower(preg_replace('#^https?://|/.*$#', '', $out['domain']));
    return $out;
}

$method = $_SERVER['REQUEST_METHOD'];
$body = $method === 'POST' ? (json_decode(file_get_contents('php://input'), true) ?: []) : [];
$store = $method === 'POST' ? (string) ($body['store'] ?? '') : (string) ($_GET['store'] ?? '');
if (!in_array($store, STORES, true)) fail(400, 'unknown store');

if ($method === 'GET') {
    $data = store_read($store);
    if ($store === 'settings') { $data['passwordSet'] = $data['passwordHash'] !== ''; unset($data['passwordHash']); }
    if ($store === 'domains') {
        // Usage per domain: offers on it, clicks in 7 days and the last click / postback received on it.
        $week = time() - 7 * 86400; $use = [];
        foreach (db_read('offers.json', []) as $o) {
            if (!empty($o['deleted'])) continue;
            $d = $o['domain'] ?? '' ?: 'moneywise2026.com';
            $use[$d]['offers'][] = ['id' => $o['id'], 'name' => $o['name'] ?? $o['id'], 'enabled' => ($o['enabled'] ?? true) !== false];
        }
        foreach (db_read('clicks-log.json', []) as $c) {
            $h = $c['host'] ?? ''; if ($h === '') continue;
            $h = preg_replace('/^www\./', '', strtolower($h));
            $use[$h]['clicks7d'] = ($use[$h]['clicks7d'] ?? 0) + (strtotime($c['ts']) >= $week ? 1 : 0);
            if (($use[$h]['lastClick'] ?? '') < $c['ts']) $use[$h]['lastClick'] = $c['ts'];
        }
        foreach (db_read('postbacks.json', []) as $pb) {
            $h = $pb['host'] ?? ''; if ($h === '') continue;
            if (($use[$h]['lastPostback'] ?? '') < $pb['ts']) $use[$h]['lastPostback'] = $pb['ts'];
        }
        foreach ($data as &$d) $d['usage'] = ($use[$d['domain']] ?? []) + ['offers' => [], 'clicks7d' => 0, 'lastClick' => null, 'lastPostback' => null];
        unset($d);
    }
    echo json_encode($data);
    exit;
}

$action = (string) ($body['_action'] ?? '');
$item = is_array($body['item'] ?? null) ? $body['item'] : [];

if ($store === 'settings') {
    if ($action !== 'save') fail(400, 'settings only save');
    $s = store_read('settings');
    $str = fn($k) => trim((string) ($item[$k] ?? $s[$k]));
    $int = fn($k, $min, $max) => max($min, min($max, (int) ($item[$k] ?? $s[$k])));
    $s['displayName'] = $str('displayName');
    $s['mediaBuyerId'] = $str('mediaBuyerId');
    $s['defaultDomain'] = strtolower($str('defaultDomain'));
    $d = $str('convCountFrom');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) fail(400, 'Conversions count-from date must be YYYY-MM-DD');
    $s['convCountFrom'] = $d;
    $s['alertPendingDays'] = $int('alertPendingDays', 1, 365);
    $s['alertNoPostbackDays'] = $int('alertNoPostbackDays', 1, 365);
    $s['alertNoConvClicks'] = $int('alertNoConvClicks', 1, 100000);
    $s['alertNoClickHour'] = $int('alertNoClickHour', 0, 23);
    $new = (string) ($item['newPassword'] ?? '');
    if ($new !== '') {
        if (strlen($new) < 6) fail(400, 'New password needs at least 6 characters');
        if (!admin_password_ok((string) ($item['currentPassword'] ?? ''))) fail(400, 'Current password is wrong');
        $s['passwordHash'] = password_hash($new, PASSWORD_DEFAULT);
    }
    store_write('settings', $s);
    $s['passwordSet'] = $s['passwordHash'] !== ''; unset($s['passwordHash']);
    echo json_encode($s);
    exit;
}

$list = store_read($store);
if ($action === 'create') {
    $it = clean_item($store, $item);
    $need = ['domains' => 'domain', 'fb-pages' => 'name', 'ad-accounts' => 'accountId', 'postback-urls' => 'url'][$store];
    if (($it[$need] ?? '') === '') fail(400, $need . ' is required');
    if ($store === 'domains') foreach ($list as $x) if ($x['domain'] === $it['domain']) fail(409, 'This domain is already listed');
    $it = ['id' => substr($store, 0, 2) . '_' . bin2hex(random_bytes(4)), 'createdAt' => gmdate('c')] + $it;
    $list[] = $it;
    store_write($store, $list);
    echo json_encode($it);
    exit;
}
$id = (string) ($body['id'] ?? '');
foreach ($list as $i => $x) {
    if (($x['id'] ?? '') !== $id) continue;
    if ($action === 'delete') { array_splice($list, $i, 1); store_write($store, $list); echo json_encode(['ok' => true]); exit; }
    if ($action === 'update') {
        $list[$i] = array_merge($x, clean_item($store, $item), ['updatedAt' => gmdate('c')]);
        store_write($store, $list);
        echo json_encode($list[$i]);
        exit;
    }
    fail(400, 'unknown action');
}
fail(404, 'not found');
