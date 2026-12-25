<?php
/**
 * Activity log: every change to the CRM's saved data, written to data/activity-log.json (gitignored).
 *
 * db_write() calls activity_record() for the files below with the old and the new content; this
 * works out what was created, changed or deleted, field by field, so every page and API is covered
 * without logging code in each one. Changes made while a page was only loading (GET), such as plans
 * applied on their date, are marked automatic.
 */

const ACTIVITY_FILE = 'activity-log.json';
const ACTIVITY_MAX = 5000;
// file => [area label, fields that identify an item, fields that name it]
const ACTIVITY_FILES = [
    'offers.json' => ['Offer', ['id'], ['name', 'id']],
    'networks-live.json' => ['Network', ['id', '_ni'], ['name']],   // _ni: name + identity
    'identities.json' => ['Identity', ['name'], ['name']],
    'plans.json' => ['Plan', ['id'], ['name', 'title', 'id']],
    'domains.json' => ['Domain', ['id'], ['domain']],
    'fb-pages.json' => ['FB page', ['id'], ['name']],
    'ad-accounts.json' => ['Ad account', ['id'], ['name', 'accountId']],
    'postback-urls.json' => ['Postback URL', ['id'], ['network', 'url']],
    'settings.json' => ['Settings', [], []],
    'affiliates.json' => ['Affiliate', ['id'], ['name', 'email']],
    'aff-assignments.json' => ['Affiliate offer', ['id'], ['offerId', 'affId']],
    'aff-offers.json' => ['Affiliate offer settings', [], []],
    'aff-connectors.json' => ['Connector', [], []],
    'aff-requests.json' => ['Offer request', ['id'], ['offerId', 'affId']],
    'aff-payouts.json' => ['Affiliate payout', ['id'], ['affName', 'affId']],
];
// Not worth logging: timestamps, card positions, picture data.
const ACTIVITY_SKIP = ['updatedAt', 'createdAt', 'slot', 'lbSavedAt', 'avatar', 'statsResetAt', 'lastLoginAt', 'lastLoginIp', 'resetRequestedAt'];
// Logged as "changed", never with their value.
const ACTIVITY_SECRET = ['passwordHash', 'passHash', 'tgLink', 'tgGroupCode'];

function activity_tracked($file) { return isset(ACTIVITY_FILES[$file]); }

function activity_val($v) {
    if ($v === null || $v === '') return '';
    if (is_bool($v)) return $v ? 'yes' : 'no';
    $s = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_SLASHES);
    return strlen($s) > 400 ? substr($s, 0, 400) . '…' : $s;
}

function activity_key($item, $fields) {
    foreach ($fields as $f) {
        if ($f === '_ni' && !empty($item['name'])) return strtolower($item['name'] . ' | ' . ($item['identity'] ?? ''));
        if (isset($item[$f]) && $item[$f] !== '') return strtolower((string) $item[$f]);
    }
    return null;
}

function activity_name($item, $fields) {
    foreach ($fields as $f) if (!empty($item[$f])) return (string) $item[$f];
    return '';
}

/** Field-by-field changes between two versions of one item. */
function activity_fields($a, $b) {
    $out = [];
    foreach (array_unique(array_merge(array_keys((array) $a), array_keys((array) $b))) as $k) {
        if (in_array($k, ACTIVITY_SKIP, true)) continue;
        $x = $a[$k] ?? null; $y = $b[$k] ?? null;
        if (json_encode($x) === json_encode($y)) continue;
        if (($x === null || $x === '' || $x === []) && ($y === null || $y === '' || $y === [])) continue;
        $out[] = in_array($k, ACTIVITY_SECRET, true)
            ? ['field' => $k, 'from' => $x ? '(set)' : '', 'to' => $y ? '(changed)' : '']
            : ['field' => $k, 'from' => activity_val($x), 'to' => activity_val($y)];
    }
    return $out;
}

function activity_record($file, $old, $new) {
    if (!activity_tracked($file)) return;
    [$area, $keyF, $nameF] = ACTIVITY_FILES[$file];
    $entries = [];
    if ($keyF === []) { // a single object (settings)
        $ch = activity_fields(is_array($old) ? $old : [], is_array($new) ? $new : []);
        if ($ch) $entries[] = ['action' => 'updated', 'target' => $area, 'targetId' => '', 'changes' => $ch];
    } else {
        $index = function ($list) use ($keyF) {
            $m = [];
            foreach ((array) $list as $it) { if (is_array($it) && ($k = activity_key($it, $keyF)) !== null) $m[$k] = $it; }
            return $m;
        };
        $a = $index($old); $b = $index($new);
        foreach ($b as $k => $it) {
            $name = activity_name($it, $nameF);
            if (!isset($a[$k])) { $entries[] = ['action' => 'created', 'target' => $name, 'targetId' => $k, 'changes' => activity_fields([], $it)]; continue; }
            $ch = activity_fields($a[$k], $it);
            if (!$ch) continue;
            // Offers are deleted by flag.
            $action = 'updated';
            foreach ($ch as $c) if ($c['field'] === 'deleted' && $c['to'] === 'yes') $action = 'deleted';
            $entries[] = ['action' => $action, 'target' => $name, 'targetId' => $k, 'changes' => $ch];
        }
        foreach ($a as $k => $it) {
            if (!isset($b[$k])) $entries[] = ['action' => 'deleted', 'target' => activity_name($it, $nameF), 'targetId' => $k, 'changes' => []];
        }
    }
    if (!$entries) return;

    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $device = preg_match('/iPhone|iPad/', $ua) ? 'iPhone/iPad' : (stripos($ua, 'Android') !== false ? 'Android' : (stripos($ua, 'Mac OS') !== false ? 'Mac' : (stripos($ua, 'Windows') !== false ? 'Windows' : ($ua === '' ? 'Server' : 'Other'))));
    $meta = [
        'ts' => gmdate('c'), 'area' => $area,
        'auto' => ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET',
        'by' => strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/aff/') !== false ? 'Affiliate' : 'Admin', 'ip' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''), 'device' => $device,
        'via' => basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')),
    ];
    $path = DATA_DIR . '/' . ACTIVITY_FILE;
    $fh = @fopen($path, 'c+');
    if (!$fh || !flock($fh, LOCK_EX)) { if ($fh) fclose($fh); return; }
    $all = json_decode(stream_get_contents($fh), true) ?: [];
    foreach ($entries as $e) $all[] = $meta + $e;
    if (count($all) > ACTIVITY_MAX) $all = array_slice($all, -ACTIVITY_MAX);
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($all, JSON_UNESCAPED_SLASHES));
    fflush($fh); flock($fh, LOCK_UN); fclose($fh);
}
